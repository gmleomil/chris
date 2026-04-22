<?php
// attendance_run_pipeline.php
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function respond(bool $ok, string $msg, array $extra=[]): void {
  echo json_encode(array_merge(['status'=>$ok,'message'=>$msg], $extra));
  exit;
}

ob_start();
session_start();

if (!isset($_SESSION['admin']) || trim((string)$_SESSION['admin']) === '') {
  ob_end_clean();
  respond(false, 'Not logged in. Please refresh and login again.');
}

require_once __DIR__ . '/includes/conn.php';

$from = $_POST['from'] ?? '';
$to   = $_POST['to'] ?? '';

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)){
  respond(false, "Invalid date range.");
}
if(strtotime($to) < strtotime($from)){
  $tmp=$from; $from=$to; $to=$tmp;
}

$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

try{
  $conn->begin_transaction();

  // =====================================================
  // STEP 1: COMPUTE DAILY FROM RAW
  // =====================================================
  $sqlCompute = "
    INSERT INTO tbl_attendance_daily
      (emp_code, att_date, sched_in, sched_out, time_in, time_out, computed_at)
    SELECT
      r.emp_code,
      DATE(r.punch_time),
      '08:30:00',
      '17:00:00',
      MIN(r.punch_time),
      MAX(r.punch_time),
      NOW()
    FROM tbl_attendance_raw r
    JOIN tbl_employee e
      ON e.emp_code = r.emp_code
     AND e.is_active='Active'
     AND e.emp_status IN ($in)
    WHERE r.is_voided = 0
      AND r.punch_time BETWEEN CONCAT(?, ' 00:00:00')
                           AND CONCAT(?, ' 23:59:59')
    GROUP BY r.emp_code, DATE(r.punch_time)
    ON DUPLICATE KEY UPDATE
      time_in = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_in, VALUES(time_in)),
      time_out = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_out, VALUES(time_out)),
      computed_at = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.computed_at, VALUES(computed_at))
  ";

  $st = $conn->prepare($sqlCompute);
  if(!$st) throw new Exception($conn->error);
  $st->bind_param("ss", $from, $to);
  $st->execute();
  $computeAffected = $st->affected_rows;
  $st->close();

  // =====================================================
  // STEP 2: ENSURE DAILY ROWS EXIST
  // =====================================================
  $sqlSeed = "
    INSERT IGNORE INTO tbl_attendance_daily
      (emp_code, att_date, sched_in, sched_out, status, late_minutes, undertime_minutes, overtime_minutes, work_minutes, leave_days, present_days)
    SELECT
      e.emp_code,
      c.cal_date,
      '08:30:00',
      '17:00:00',
      'ABSENT',
      0,0,0,0,
      0.00,
      0.00
    FROM tbl_calendar_date c
    JOIN tbl_employee e
      ON e.is_active='Active'
     AND e.emp_status IN ($in)
    WHERE c.cal_date BETWEEN ? AND ?
  ";

  $st2 = $conn->prepare($sqlSeed);
  if(!$st2) throw new Exception($conn->error);
  $st2->bind_param("ss", $from, $to);
  $st2->execute();
  $st2->close();

  // =====================================================
  // STEP 3: CALCULATE STATUS + MINUTES
  // =====================================================
  $sqlCalc = "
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

    SET
      d.late_minutes =
        CASE
          WHEN h.hol_id IS NOT NULL
            OR o.osd_id IS NOT NULL
            OR lr.leave_id IS NOT NULL
            OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL)
          THEN 0
          WHEN d.time_in IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_in), d.time_in))
        END,

      d.undertime_minutes =
        CASE
          WHEN h.hol_id IS NOT NULL
            OR o.osd_id IS NOT NULL
            OR lr.leave_id IS NOT NULL
            OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL)
          THEN 0
          WHEN d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_out, CONCAT(d.att_date,' ',d.sched_out)))
        END,

      d.overtime_minutes =
        CASE
          WHEN h.hol_id IS NOT NULL
            OR o.osd_id IS NOT NULL
            OR lr.leave_id IS NOT NULL
            OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL)
          THEN 0
          WHEN d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_out), d.time_out))
        END,

      d.work_minutes =
        CASE
          WHEN h.hol_id IS NOT NULL
            OR o.osd_id IS NOT NULL
            OR lr.leave_id IS NOT NULL
            OR (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL)
          THEN 0
          WHEN d.time_in IS NULL OR d.time_out IS NULL THEN 0
          ELSE GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_in, d.time_out))
        END,

      d.status =
        CASE
          WHEN h.hol_id IS NOT NULL THEN 'HOLIDAY'
          WHEN o.osd_id IS NOT NULL THEN 'OSD'
          WHEN (DAYOFWEEK(d.att_date)=1 OR r.rest_id IS NOT NULL) THEN 'RESTDAY'
          WHEN lr.leave_id IS NOT NULL THEN 'LEAVE'
          WHEN d.time_in IS NULL THEN 'ABSENT'
          WHEN d.late_minutes > 0 THEN 'LATE'
          WHEN d.undertime_minutes > 0 THEN 'UNDERTIME'
          ELSE 'PRESENT'
        END,

      d.computed_at = NOW()

    WHERE d.att_date BETWEEN ? AND ?
      AND d.is_locked=0
  ";

  $st3 = $conn->prepare($sqlCalc);
  if(!$st3) throw new Exception($conn->error);
  $st3->bind_param("ss", $from, $to);
  $st3->execute();
  $engineAffected = $st3->affected_rows;
  $st3->close();

  $conn->commit();

  respond(true, "Attendance pipeline completed successfully.", [
    'compute_affected'=>$computeAffected,
    'engine_affected'=>$engineAffected
  ]);

}catch(Exception $ex){
  $conn->rollback();
  respond(false, "Pipeline failed: ".$ex->getMessage());
}
