<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_restdays.php');
  exit;
}

$emp_code = trim($_POST['emp_code'] ?? '');
$dow = isset($_POST['dow']) ? (int)$_POST['dow'] : 0;
$effective_from = $_POST['effective_from'] ?? '';
$effective_to = $_POST['effective_to'] ?? null;
$effective_to = ($effective_to === '') ? null : $effective_to;

if($emp_code==='' || $dow < 1 || $dow > 7 || $effective_from===''){
  $_SESSION['error'] = 'Please complete Emp Code, Day of Week, and Effective From.';
  back();
}

if($effective_to !== null && strtotime($effective_to) < strtotime($effective_from)){
  $_SESSION['error'] = 'Effective To must be greater than or equal to Effective From.';
  back();
}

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

// Prevent duplicate exact record (same emp, same dow, same effective_from)
$stmt = $conn->prepare("SELECT rest_id FROM tbl_attendance_restday WHERE emp_code=? AND dow=? AND effective_from=? LIMIT 1");
$stmt->bind_param("sis", $emp_code, $dow, $effective_from);
$stmt->execute();
$dup = $stmt->get_result()->fetch_assoc();
$stmt->close();
if($dup){
  $_SESSION['error'] = 'Rest day record already exists for that employee, day, and effective date.';
  back();
}

$stmt = $conn->prepare("INSERT INTO tbl_attendance_restday (emp_code, dow, effective_from, effective_to) VALUES (?,?,?,?)");
$stmt->bind_param("siss", $emp_code, $dow, $effective_from, $effective_to);

if($stmt->execute()){
  $_SESSION['success'] = 'Additional rest day saved.';
}else{
  $_SESSION['error'] = 'Error saving rest day: '.$conn->error;
}
$stmt->close();
back();
