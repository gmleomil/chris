<?php
include 'includes/session.php';
include 'includes/request_audit_log.php';

date_default_timezone_set('Asia/Manila');

function back($msg, $type='error'){
  $_SESSION[$type] = $msg;
  header('Location: employee_osd.php');
  exit();
}

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = 'Please login first.';
  header('Location: emp_login.php');
  exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  back('Invalid request.');
}

$emp_id = (int)$_SESSION['emp_id'];

$date_from = trim($_POST['date_from'] ?? '');
$date_to   = trim($_POST['date_to'] ?? '');
$osd_type  = trim($_POST['osd_type'] ?? 'OFFICIAL');
$location  = trim($_POST['location'] ?? '');
$remarks   = trim($_POST['remarks'] ?? '');
$employee_remarks = trim($_POST['employee_remarks'] ?? '');

// basic validation
if($date_from === '' || $date_to === ''){
  back('Please fill Date From and Date To.');
}

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)){
  back('Invalid date format.');
}

if(strtotime($date_to) < strtotime($date_from)){
  back('Date To must be greater than or equal to Date From.');
}

if($osd_type === ''){
  $osd_type = 'OFFICIAL';
}

if(strlen($osd_type) > 50){
  back('OSD type is too long.');
}
if(strlen($location) > 150){
  back('Location is too long.');
}
if(strlen($remarks) > 255){
  back('Remarks is too long.');
}

// load employee
$stmt = $conn->prepare("
  SELECT emp_id, emp_code, emp_first_name, emp_last_name
  FROM tbl_employee
  WHERE emp_id = ? AND is_active = 'Active'
  LIMIT 1
");
if(!$stmt){
  back('Server error: failed to load employee.');
}
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$emp){
  back('Employee not found or not active.');
}

$emp_code = trim((string)($emp['emp_code'] ?? ''));
$emp_name = trim(($emp['emp_first_name'] ?? '').' '.($emp['emp_last_name'] ?? ''));

if($emp_code === ''){
  back('Employee code not found.');
}

// prevent duplicate pending request with same range
$stmtDup = $conn->prepare("
  SELECT osd_id
  FROM tbl_attendance_osd
  WHERE emp_code = ?
    AND date_from = ?
    AND date_to = ?
    AND status = 'PENDING'
  LIMIT 1
");
if($stmtDup){
  $stmtDup->bind_param("sss", $emp_code, $date_from, $date_to);
  $stmtDup->execute();
  $dup = $stmtDup->get_result()->fetch_assoc();
  $stmtDup->close();
  if($dup){
    back('You already have a pending OSD request for the selected date range.');
  }
}

// detect optional columns
function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$hasRequestedByEmpId = hasColumn($conn, 'tbl_attendance_osd', 'requested_by_emp_id');
$hasEmployeeRemarks  = hasColumn($conn, 'tbl_attendance_osd', 'employee_remarks');

// build insert based on available columns
if($hasRequestedByEmpId && $hasEmployeeRemarks){
  $sql = "
    INSERT INTO tbl_attendance_osd
      (emp_code, requested_by_emp_id, date_from, date_to, osd_type, location, remarks, employee_remarks, status, encoded_by, approved_by, approved_at)
    VALUES
      (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NULL, NULL, NULL)
  ";
  $stmt = $conn->prepare($sql);
  if(!$stmt){
    back('Server error: failed to prepare OSD request.');
  }
  $stmt->bind_param(
    "sissssss",
    $emp_code,
    $emp_id,
    $date_from,
    $date_to,
    $osd_type,
    $location,
    $remarks,
    $employee_remarks
  );
} elseif($hasRequestedByEmpId){
  $sql = "
    INSERT INTO tbl_attendance_osd
      (emp_code, requested_by_emp_id, date_from, date_to, osd_type, location, remarks, status, encoded_by, approved_by, approved_at)
    VALUES
      (?, ?, ?, ?, ?, ?, ?, 'PENDING', NULL, NULL, NULL)
  ";
  $stmt = $conn->prepare($sql);
  if(!$stmt){
    back('Server error: failed to prepare OSD request.');
  }
  $stmt->bind_param(
    "sisssss",
    $emp_code,
    $emp_id,
    $date_from,
    $date_to,
    $osd_type,
    $location,
    $remarks
  );
} elseif($hasEmployeeRemarks){
  $sql = "
    INSERT INTO tbl_attendance_osd
      (emp_code, date_from, date_to, osd_type, location, remarks, employee_remarks, status, encoded_by, approved_by, approved_at)
    VALUES
      (?, ?, ?, ?, ?, ?, ?, 'PENDING', NULL, NULL, NULL)
  ";
  $stmt = $conn->prepare($sql);
  if(!$stmt){
    back('Server error: failed to prepare OSD request.');
  }
  $stmt->bind_param(
    "sssssss",
    $emp_code,
    $date_from,
    $date_to,
    $osd_type,
    $location,
    $remarks,
    $employee_remarks
  );
} else {
  $sql = "
    INSERT INTO tbl_attendance_osd
      (emp_code, date_from, date_to, osd_type, location, remarks, status, encoded_by, approved_by, approved_at)
    VALUES
      (?, ?, ?, ?, ?, ?, 'PENDING', NULL, NULL, NULL)
  ";
  $stmt = $conn->prepare($sql);
  if(!$stmt){
    back('Server error: failed to prepare OSD request.');
  }
  $stmt->bind_param(
    "ssssss",
    $emp_code,
    $date_from,
    $date_to,
    $osd_type,
    $location,
    $remarks
  );
}

if(!$stmt->execute()){
  $err = $stmt->error ?: $conn->error;
  $stmt->close();
  back('Error submitting OSD request: '.$err);
}

$osd_id = (int)$stmt->insert_id;
$stmt->close();

// request audit log
$details = "Submitted OSD request";
$details .= " | Date From: {$date_from}";
$details .= " | Date To: {$date_to}";
if($osd_type !== '') $details .= " | Type: {$osd_type}";
if($location !== '') $details .= " | Location: {$location}";

write_request_audit_log($conn, [
  'module_name'          => 'Attendance OSD',
  'request_type'         => 'OSD_REQUEST',
  'request_id'           => $osd_id,
  'emp_id'               => $emp_id,
  'emp_code'             => (int)$emp_code,
  'actor_type'           => 'EMPLOYEE',
  'actor_id'             => $emp_id,
  'actor_name'           => ($emp_name !== '' ? $emp_name : ('Employee #'.$emp_id)),
  'action_taken'         => 'SUBMITTED',
  'action_details'       => $details,
  'request_submitted_at' => date('Y-m-d H:i:s')
]);

back('OSD request submitted successfully and is pending approval.', 'success');
?>