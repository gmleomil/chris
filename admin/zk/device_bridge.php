<?php
// hris/admin/zk/device_bridge.php
// Receives logs from a Windows SDK bridge (zkemkeeper) and inserts like device_push.php

require_once __DIR__ . '/../includes/zk_conn.php'; // must provide $conn (mysqli)
header("Content-Type: application/json; charset=utf-8");
date_default_timezone_set('Asia/Manila');

// ------------------------
// SECURITY
// ------------------------
// Allow only the Windows PC running the bridge (add its IP)
$ALLOWED_IPS = [
  '10.0.1.75',   // example: bridge PC
  '127.0.0.1',   // if bridge runs on same server
];
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($clientIp, $ALLOWED_IPS, true)) {
  http_response_code(403);
  echo json_encode(['status'=>false,'message'=>'FORBIDDEN']);
  exit;
}

// Shared token (set a real value!)
$SHARED_TOKEN = 'CHANGE_ME_SECRET_TOKEN';
$token = $_GET['token'] ?? ($_SERVER['HTTP_X_TOKEN'] ?? '');
if ($SHARED_TOKEN !== '' && !hash_equals($SHARED_TOKEN, (string)$token)) {
  http_response_code(403);
  echo json_encode(['status'=>false,'message'=>'BAD TOKEN']);
  exit;
}

// ------------------------
// Helpers (same logic as device_push.php)
// ------------------------
function toDateTime($s){
  $s = trim((string)$s);
  if ($s === '') return null;
  $dt = date_create($s);
  return $dt ? $dt->format('Y-m-d H:i:s') : null;
}

function isEligibleEmployee($conn, $emp_code){
  $ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
  $in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";
  $emp_code = (string)$emp_code;
  $stmt = $conn->prepare("SELECT 1 FROM tbl_employee WHERE emp_code=? AND is_active='Active' AND emp_status IN ($in) LIMIT 1");
  $stmt->bind_param("s", $emp_code);
  $stmt->execute();
  $ok = $stmt->get_result()->num_rows > 0;
  $stmt->close();
  return $ok;
}

function seedDailyRow($conn, $emp_code, $att_date){
  $sql = "INSERT IGNORE INTO tbl_attendance_daily
            (emp_code, att_date, sched_in, sched_out, status, late_minutes, undertime_minutes, overtime_minutes, work_minutes, leave_days, present_days)
          VALUES
            (?, ?, '08:30:00','17:00:00','ABSENT',0,0,0,0,0.00,0.00)";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

function upsertDailyFromRawDay($conn, $emp_code, $att_date){
  $sql = "
    INSERT INTO tbl_attendance_daily (emp_code, att_date, sched_in, sched_out, time_in, time_out, computed_at)
    SELECT
      r.emp_code,
      DATE(r.punch_time) AS att_date,
      '08:30:00' AS sched_in,
      '17:00:00' AS sched_out,
      MIN(r.punch_time) AS time_in,
      MAX(r.punch_time) AS time_out,
      NOW() AS computed_at
    FROM tbl_attendance_raw r
    WHERE r.emp_code = ?
      AND r.is_voided = 0
      AND DATE(r.punch_time) = ?
    GROUP BY r.emp_code, DATE(r.punch_time)
    ON DUPLICATE KEY UPDATE
      time_in = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_in, VALUES(time_in)),
      time_out = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_out, VALUES(time_out)),
      computed_at = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.computed_at, VALUES(computed_at))
  ";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

function runStatusEngineDay($conn, $emp_code, $att_date){
  // NOTE: This is copied from your device_push.php exactly (keep it identical).
  seedDailyRow($conn, $emp_code, $att_date);

  $ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
  $in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

  $sql = "
    UPDATE tbl_attendance_daily d
    JOIN tbl_employee e
      ON e.emp_code=d.emp_code
     AND e.is_active='Active'
     AND e.emp_status IN ($in)

    LEFT JOIN tbl_attendance_holiday h
      ON h.hol_date=d.att_date AND h.is_active=1

    LEFT JOIN tbl_attendance_osd o
      ON o.emp_code=d.emp_code
     AND o.status='APPROVED'
     AND d.att_date BETWEEN o.date_from AND o.date_to

    LEFT JOIN tbl_attendance_restday r
      ON r.emp_code=d.emp_code
     AND r.dow = (CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
     AND d.att_date >= r.effective_from
     AND (r.effective_to IS NULL OR d.att_date <= r.effective_to)

    LEFT JOIN tbl_leave_request lr
      ON lr.emp_code=d.emp_code
     AND lr.status='APPROVED'
     AND d.att_date BETWEEN lr.date_from AND lr.date_to
     AND lr.leave_id = (
        SELECT MIN(lr2.leave_id)
        FROM tbl_leave_request lr2
        WHERE lr2.emp_code=d.emp_code
          AND lr2.status='APPROVED'
          AND d.att_date BETWEEN lr2.date_from AND lr2.date_to
     )

    LEFT JOIN tbl_leave_types lt
      ON lt.leave_type_id = lr.leave_type_id

    SET
      d.sched_in  = IF(d.is_locked=1, d.sched_in, '08:30:00'),
      d.sched_out = IF(d.is_locked=1, d.sched_out, '17:00:00'),

      d.status_source = IF(d.is_locked=1, d.status_source,
        CASE
          WHEN h.hol_id IS NOT NULL THEN 'HOLIDAY'
          WHEN o.osd_id IS NOT NULL THEN 'OSD'
          WHEN lr.leave_id IS NOT NULL THEN 'LEAVE'
          WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'RESTDAY'
          ELSE 'ATTENDANCE'
        END
      ),

      d.remarks = IF(d.is_locked=1, d.remarks,
        CASE
          WHEN h.hol_id IS NOT NULL THEN CONCAT('HOLIDAY: ', h.hol_name)
          WHEN o.osd_id IS NOT NULL THEN CONCAT('OSD: ', IFNULL(o.osd_type,'OFFICIAL'))
          WHEN lr.leave_id IS NOT NULL THEN CONCAT('LEAVE: ', IFNULL(lt.leave_name,''))
          WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'REST DAY'
          ELSE d.remarks
        END
      ),

      d.leave_days = IF(d.is_locked=1, d.leave_days,
        CASE
          WHEN lr.leave_id IS NULL THEN 0.00
          ELSE ROUND(
            GREATEST(0,
              TIMESTAMPDIFF(
                MINUTE,
                CONCAT(d.att_date,' ',
                  GREATEST('08:30:00', TIME(CASE WHEN d.att_date=lr.date_from AND lr.time_from IS NOT NULL THEN lr.time_from ELSE '08:30:00' END))
                ),
                CONCAT(d.att_date,' ',
                  LEAST('17:00:00', TIME(CASE WHEN d.att_date=lr.date_to AND lr.time_to IS NOT NULL THEN lr.time_to ELSE '17:00:00' END))
                )
              )
            ) / 510
          ,2)
        END
      ),

      d.late_minutes = IF(d.is_locked=1, d.late_minutes,
        CASE
          WHEN h.hol_id IS NOT NULL OR o.osd_id IS NOT NULL OR lr.leave_id IS NOT NULL OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
          WHEN d.time_in IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_in), d.time_in))
        END
      ),

      d.undertime_minutes = IF(d.is_locked=1, d.undertime_minutes,
        CASE
          WHEN h.hol_id IS NOT NULL OR o.osd_id IS NOT NULL OR lr.leave_id IS NOT NULL OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
          WHEN d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_out, CONCAT(d.att_date,' ',d.sched_out)))
        END
      ),

      d.overtime_minutes = IF(d.is_locked=1, d.overtime_minutes,
        CASE
          WHEN h.hol_id IS NOT NULL OR o.osd_id IS NOT NULL OR lr.leave_id IS NOT NULL OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
          WHEN d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_out), d.time_out))
        END
      ),

      d.work_minutes = IF(d.is_locked=1, d.work_minutes,
        CASE
          WHEN h.hol_id IS NOT NULL OR o.osd_id IS NOT NULL OR lr.leave_id IS NOT NULL OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0
          WHEN d.time_in IS NULL OR d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_in, d.time_out))
        END
      ),

      d.present_days = IF(d.is_locked=1, d.present_days,
        CASE
          WHEN h.hol_id IS NOT NULL THEN 0.00
          WHEN o.osd_id IS NOT NULL THEN 1.00
          WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 0.00
          WHEN lr.leave_id IS NOT NULL THEN CASE WHEN d.time_in IS NULL THEN 0.00 ELSE ROUND(1.00 - d.leave_days,2) END
          ELSE CASE WHEN d.time_in IS NULL THEN 0.00 ELSE 1.00 END
        END
      ),

      d.status = IF(d.is_locked=1, d.status,
        CASE
          WHEN h.hol_id IS NOT NULL THEN 'HOLIDAY'
          WHEN o.osd_id IS NOT NULL THEN 'OSD'
          WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'RESTDAY'
          WHEN lr.leave_id IS NOT NULL AND d.leave_days >= 1.00 THEN 'LEAVE'
          WHEN d.time_in IS NULL THEN 'ABSENT'
          WHEN d.late_minutes > 0 THEN 'LATE'
          WHEN d.undertime_minutes > 0 THEN 'UNDERTIME'
          ELSE 'PRESENT'
        END
      ),

      d.computed_at = IF(d.is_locked=1, d.computed_at, NOW())

    WHERE d.emp_code = ?
      AND d.att_date = ?
      AND d.is_locked = 0
  ";

  $st = $conn->prepare($sql);
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

// ------------------------
// INPUT JSON from bridge
// ------------------------
$body = file_get_contents("php://input");
$body = $body === false ? '' : $body;

@file_put_contents(__DIR__ . '/zk_bridge_log.txt',
  date('Y-m-d H:i:s')." IP={$clientIp} LEN=".strlen($body).PHP_EOL,
  FILE_APPEND
);

$data = json_decode($body, true);
if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(['status'=>false,'message'=>'Invalid JSON']);
  exit;
}

$device_id = (int)($data['device_id'] ?? 0);
$logs = $data['logs'] ?? null;

if ($device_id <= 0 || !is_array($logs)) {
  http_response_code(400);
  echo json_encode(['status'=>false,'message'=>'Missing device_id/logs']);
  exit;
}

// Insert statement (same structure, different source)
$sql = "INSERT IGNORE INTO tbl_attendance_raw
          (device_id, emp_code, punch_time, verify_mode, punch_type, work_code, source, payload)
        VALUES
          (?, ?, ?, ?, ?, ?, 'BRIDGE', ?)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['status'=>false,'message'=>'DB PREPARE ERROR']);
  exit;
}

$inserted = 0;
$affected = [];

foreach ($logs as $lg) {
  $pin = trim((string)($lg['emp_code'] ?? ''));
  $dt  = toDateTime($lg['punch_time'] ?? '');
  if ($pin === '' || $dt === null) continue;

  $verify_mode = isset($lg['verify_mode']) ? (string)$lg['verify_mode'] : null;
  $punch_type  = isset($lg['punch_type'])  ? (string)$lg['punch_type']  : null;
  $work_code   = isset($lg['work_code'])   ? (string)$lg['work_code']   : null;

  $payload = json_encode([
    'bridge' => true,
    'raw' => $lg,
    'ip' => $clientIp,
  ], JSON_UNESCAPED_SLASHES);

  $stmt->bind_param("issssss", $device_id, $pin, $dt, $verify_mode, $punch_type, $work_code, $payload);

  if ($stmt->execute() && $stmt->affected_rows === 1) {
    $inserted++;
    $att_date = substr($dt, 0, 10);
    $key = $pin . '|' . $att_date;
    $affected[$key] = ['emp'=>$pin, 'date'=>$att_date];
  }
}
$stmt->close();

// Auto compute same as device_push.php
if (!empty($affected)) {
  $conn->begin_transaction();
  try {
    foreach ($affected as $it) {
      $emp_code = $it['emp'];
      $att_date = $it['date'];

      if (!isEligibleEmployee($conn, $emp_code)) continue;

      seedDailyRow($conn, $emp_code, $att_date);
      upsertDailyFromRawDay($conn, $emp_code, $att_date);
      runStatusEngineDay($conn, $emp_code, $att_date);
    }
    $conn->commit();
  } catch (Throwable $e) {
    $conn->rollback();
    @file_put_contents(__DIR__ . '/zk_bridge_error.txt', date('Y-m-d H:i:s')." ERROR ".$e->getMessage().PHP_EOL, FILE_APPEND);
  }
}

echo json_encode(['status'=>true,'message'=>'OK', 'inserted'=>$inserted, 'received'=>count($logs)]);