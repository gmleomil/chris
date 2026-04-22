<?php
// hris/admin/zk/device_push.php

require_once __DIR__ . '/../includes/zk_conn.php'; // must provide $conn (mysqli)
header("Content-Type: text/plain; charset=utf-8");
date_default_timezone_set('Asia/Manila');

// ------------------------
// BASIC SECURITY
// ------------------------
$ALLOWED_IPS = ['10.0.1.203', '10.0.1.75'];
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($clientIp, $ALLOWED_IPS, true)) {
  http_response_code(403);
  echo "FORBIDDEN";
  exit;
}

$SHARED_TOKEN = ''; // optional
if ($SHARED_TOKEN !== '') {
  $token = $_GET['token'] ?? '';
  if (!hash_equals($SHARED_TOKEN, (string)$token)) {
    http_response_code(403);
    echo "BAD TOKEN";
    exit;
  }
}

// ------------------------
// Helpers
// ------------------------
function cleanLine($s){ return trim(str_replace(["\r","\0"], ['',''], $s)); }
function toDateTime($s){
  $s = trim($s);
  if ($s === '') return null;
  $dt = date_create($s);
  return $dt ? $dt->format('Y-m-d H:i:s') : null;
}
function getDeviceIdByIp($conn, $ip){
  $stmt = $conn->prepare("SELECT device_id FROM tbl_bio_device WHERE ip_address=? AND is_active=1 LIMIT 1");
  $stmt->bind_param("s", $ip);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  return $res ? (int)$res['device_id'] : null;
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

// --- ensure daily row exists for emp+date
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

// --- upsert daily time_in/time_out from raw for a single emp_code + date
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

// --- run status engine for a single emp_code + date
function runStatusEngineDay($conn, $emp_code, $att_date){
  // Seed row (safe)
  seedDailyRow($conn, $emp_code, $att_date);

  // Compute holiday/restday/osd/leave joins and update mins/status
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
// Identify request
// ------------------------
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = strtolower($path ?? '');
$sn = $_GET['SN'] ?? $_GET['sn'] ?? null;
$table = $_GET['table'] ?? $_GET['TABLE'] ?? null;

// Get raw body
$body = file_get_contents("php://input");
$body = $body === false ? '' : $body;

// Log debug
$logFile = __DIR__ . '/zk_push_log.txt';
@file_put_contents($logFile, date('Y-m-d H:i:s')." IP={$clientIp} PATH={$path} QS=".json_encode($_GET)." LEN=".strlen($body).PHP_EOL, FILE_APPEND);

// ------------------------
// getrequest
// ------------------------
if (strpos($path, 'getrequest') !== false) {
  echo "OK";
  exit;
}

// ------------------------
// cdata attendance logs
// ------------------------
if (strpos($path, 'cdata') !== false) {
  $device_id = getDeviceIdByIp($conn, $clientIp);

  $lines = preg_split("/\n/", (string)$body);
  $inserted = 0;

  // store affected days for auto compute
  $affected = []; // key "emp|date" => ['emp'=>..., 'date'=>...]

  $sql = "INSERT IGNORE INTO tbl_attendance_raw
            (device_id, emp_code, punch_time, verify_mode, punch_type, work_code, source, payload)
          VALUES
            (?, ?, ?, ?, ?, ?, 'PUSH', ?)";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    http_response_code(500);
    echo "DB PREPARE ERROR";
    exit;
  }

  foreach ($lines as $line) {
    $line = cleanLine($line);
    if ($line === '') continue;

    $parts = explode("\t", $line);
    $pin = trim($parts[0] ?? '');
    $dt  = $parts[1] ?? '';
    $ver = $parts[2] ?? null;
    $sta = $parts[3] ?? null;
    $wc  = $parts[4] ?? null;

    $punch_time = toDateTime($dt);
    if ($pin === '' || $punch_time === null) continue;

    $verify_mode = $ver !== null ? (string)$ver : null;
    $punch_type  = $sta !== null ? (string)$sta : null;
    $work_code   = $wc  !== null ? (string)$wc  : null;

    $payload = json_encode([
      'SN' => $sn,
      'table' => $table,
      'raw_line' => $line,
      'ip' => $clientIp
    ], JSON_UNESCAPED_SLASHES);

    $dev = $device_id; // can be null
    $stmt->bind_param("issssss", $dev, $pin, $punch_time, $verify_mode, $punch_type, $work_code, $payload);

    if ($stmt->execute()) {
      if ($stmt->affected_rows === 1) {
        $inserted++;
        $att_date = substr($punch_time, 0, 10); // YYYY-MM-DD
        $key = $pin . '|' . $att_date;
        $affected[$key] = ['emp'=>$pin, 'date'=>$att_date];
      }
    }
  }
  $stmt->close();

  // ✅ AUTO: recompute only affected emp+dates
  // Wrap in transaction for consistency
  if (!empty($affected)) {
    $conn->begin_transaction();
    try {
      foreach ($affected as $it) {
        $emp_code = $it['emp'];
        $att_date = $it['date'];

        // only for eligible employees
        if (!isEligibleEmployee($conn, $emp_code)) continue;

        seedDailyRow($conn, $emp_code, $att_date);
        upsertDailyFromRawDay($conn, $emp_code, $att_date);
        runStatusEngineDay($conn, $emp_code, $att_date);
      }
      $conn->commit();
    } catch (Throwable $e) {
      $conn->rollback();
      // log error but still reply OK to device to avoid device stop pushing
      @file_put_contents(__DIR__ . '/zk_push_error.txt', date('Y-m-d H:i:s')." ERROR ".$e->getMessage().PHP_EOL, FILE_APPEND);
    }
  }

  echo "OK:{$inserted}";
  exit;
}

echo "OK";