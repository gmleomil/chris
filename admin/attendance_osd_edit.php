<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function back(){
  header('Location: attendance_osd.php');
  exit;
}

$osd_id = isset($_POST['osd_id']) ? (int)$_POST['osd_id'] : 0;
$emp_code = trim($_POST['emp_code'] ?? '');
$date_from = $_POST['date_from'] ?? '';
$date_to = $_POST['date_to'] ?? '';
$osd_type = trim($_POST['osd_type'] ?? 'OFFICIAL');
$location = trim($_POST['location'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');
$status = $_POST['status'] ?? 'APPROVED';

if($osd_id<=0 || $emp_code==='' || $date_from==='' || $date_to===''){
  $_SESSION['error'] = 'Invalid input.';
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

// load existing to preserve approval history if already approved
$stmt = $conn->prepare("SELECT status, approved_by, approved_at FROM tbl_attendance_osd WHERE osd_id=? LIMIT 1");
$stmt->bind_param("i", $osd_id);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$old){
  $_SESSION['error'] = 'OSD record not found.';
  back();
}

$ua_id = (int)($_SESSION['admin'] ?? 0);
$approved_by = $old['approved_by'];
$approved_at = $old['approved_at'];

if($old['status'] !== 'APPROVED' && $status === 'APPROVED'){
  // set approval now
  $approved_by = $ua_id;
  $approved_at = date('Y-m-d H:i:s');
}
if($status !== 'APPROVED'){
  // clear approval stamp if not approved
  $approved_by = null;
  $approved_at = null;
}

$stmt = $conn->prepare("
  UPDATE tbl_attendance_osd
  SET emp_code=?, date_from=?, date_to=?, osd_type=?, location=?, remarks=?, status=?, approved_by=?, approved_at=?
  WHERE osd_id=?
");
$stmt->bind_param(
  "sssssssisi",
  $emp_code, $date_from, $date_to, $osd_type, $location, $remarks, $status,
  $approved_by, $approved_at, $osd_id
);

if($stmt->execute()){
  $_SESSION['success'] = 'OSD record updated successfully.';
}else{
  $_SESSION['error'] = 'Error updating OSD: '.$conn->error;
}
$stmt->close();
back();
