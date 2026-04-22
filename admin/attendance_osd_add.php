<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function back(){
  header('Location: attendance_osd.php');
  exit;
}

$emp_code = trim($_POST['emp_code'] ?? '');
$date_from = $_POST['date_from'] ?? '';
$date_to = $_POST['date_to'] ?? '';
$osd_type = trim($_POST['osd_type'] ?? 'OFFICIAL');
$location = trim($_POST['location'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');
$status = $_POST['status'] ?? 'APPROVED';

if($emp_code==='' || $date_from==='' || $date_to===''){
  $_SESSION['error'] = 'Please fill Employee Code, Date From, and Date To.';
  back();
}

if(strtotime($date_to) < strtotime($date_from)){
  $_SESSION['error'] = 'Date To must be greater than or equal to Date From.';
  back();
}

$allowedStatus = ['PENDING','APPROVED','REJECTED'];
if(!in_array($status, $allowedStatus, true)) $status = 'APPROVED';

// must exist and Active
$stmt = $conn->prepare("SELECT 1 FROM tbl_employee WHERE emp_code=? AND is_active='Active' LIMIT 1");
$stmt->bind_param("s", $emp_code);
$stmt->execute();
$ok = $stmt->get_result()->fetch_row();
$stmt->close();
if(!$ok){
  $_SESSION['error'] = 'Employee not found or not Active.';
  back();
}

$ua_id = (int)($_SESSION['admin'] ?? 0);

// if encoded as approved, stamp approved_by/approved_at
$approved_by = null;
$approved_at = null;
if($status === 'APPROVED'){
  $approved_by = $ua_id;
  $approved_at = date('Y-m-d H:i:s');
}

$stmt = $conn->prepare("
  INSERT INTO tbl_attendance_osd
    (emp_code, date_from, date_to, osd_type, location, remarks, status, encoded_by, approved_by, approved_at)
  VALUES
    (?,?,?,?,?,?,?,?,?,?)
");
$stmt->bind_param(
  "sssssssiss",
  $emp_code, $date_from, $date_to, $osd_type, $location, $remarks, $status,
  $ua_id, $approved_by, $approved_at
);

if($stmt->execute()){
  $_SESSION['success'] = 'OSD record added successfully.';
}else{
  $_SESSION['error'] = 'Error adding OSD: '.$conn->error;
}
$stmt->close();
back();
