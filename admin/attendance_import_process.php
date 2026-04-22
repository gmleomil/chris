<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function cleanLine($s){ return trim(str_replace(["\r","\0"], ['',''], (string)$s)); }

function isEligibleEmployee($conn, $emp_code){
  $ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
  $in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";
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
      DATE(r.punch_time),
      '08:30:00',
      '17:00:00',
      MIN(r.punch_time),
      MAX(r.punch_time),
      NOW()
    FROM tbl_attendance_raw r
    WHERE r.emp_code = ?
      AND r.is_voided = 0
      AND DATE(r.punch_time) = ?
    GROUP BY r.emp_code, DATE(r.punch_time)
    ON DUPLICATE KEY UPDATE
      time_in = VALUES(time_in),
      time_out = VALUES(time_out),
      computed_at = NOW()
  ";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: attendance_import.php");
  exit;
}

$device_id = (int)($_POST['device_id'] ?? 0);
$dryRun = isset($_POST['dry_run']);

if ($device_id <= 0) {
  $_SESSION['error'] = "Please select device.";
  header("Location: attendance_import.php");
  exit;
}

if (!isset($_FILES['att_file']) || $_FILES['att_file']['error'] !== UPLOAD_ERR_OK) {
  $_SESSION['error'] = "Upload failed.";
  header("Location: attendance_import.php");
  exit;
}

$tmp = $_FILES['att_file']['tmp_name'];
$content = file_get_contents($tmp);

$lines = preg_split("/\R/", $content);
if(count($lines) <= 1){
  $_SESSION['error'] = "File empty.";
  header("Location: attendance_import.php");
  exit;
}

// remove header
array_shift($lines);

$sql = "INSERT IGNORE INTO tbl_attendance_raw
          (device_id, emp_code, punch_time, verify_mode, punch_type, work_code, source, payload)
        VALUES
          (?, ?, ?, ?, ?, ?, 'IMPORT', ?)";
$stmt = $conn->prepare($sql);

$parsed = 0;
$inserted = 0;
$errors = 0;
$affected = [];

foreach($lines as $line){

  $line = cleanLine($line);
  if($line === '') continue;

  $parsed++;

  $parts = str_getcsv($line, ",");

  $pin = trim($parts[0] ?? '');
  $rawDate = trim($parts[1] ?? '');
  $verify = $parts[2] ?? null;
  $status = $parts[3] ?? null;
  $workcode = $parts[5] ?? null;

  if($pin === '' || $rawDate === ''){
    $errors++;
    continue;
  }

  $dtObj = date_create($rawDate);
  if(!$dtObj){
    $errors++;
    continue;
  }

  $punch_time = $dtObj->format('Y-m-d H:i:s');

  $payload = json_encode(['raw_line'=>$line], JSON_UNESCAPED_SLASHES);

  if(!$dryRun){
    $stmt->bind_param("issssss",
      $device_id,
      $pin,
      $punch_time,
      $verify,
      $status,
      $workcode,
      $payload
    );

    if($stmt->execute() && $stmt->affected_rows === 1){
      $inserted++;
      $att_date = substr($punch_time,0,10);
      $affected[$pin.'|'.$att_date] = ['emp'=>$pin,'date'=>$att_date];
    }
  }
}

$stmt->close();

// compute
$computed = 0;
if(!$dryRun){
  foreach($affected as $it){
    $emp = $it['emp'];
    $date = $it['date'];

    if(!isEligibleEmployee($conn,$emp)) continue;

    seedDailyRow($conn,$emp,$date);
    upsertDailyFromRawDay($conn,$emp,$date);
    $computed++;
  }
}

if($dryRun){
  $_SESSION['success'] = "DRY RUN OK. Parsed={$parsed}, AffectedDays=".count($affected).", Errors={$errors}.";
}else{
  $_SESSION['success'] = "Import OK. Parsed={$parsed}, InsertedNew={$inserted}, ComputedDays={$computed}, Errors={$errors}.";
}

header("Location: attendance_import.php");
exit;