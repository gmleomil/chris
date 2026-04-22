<?php
include 'includes/conn.php';
session_start();

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: index.php");
  exit();
}

$emp_code = (string)($_SESSION['emp_code'] ?? '');
if($emp_code === ''){
  $_SESSION['error'] = "Missing employee code session.";
  header("Location: employee_leave.php");
  exit();
}

// CSRF
$token = $_POST['csrf_token'] ?? '';
if(empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)){
  $_SESSION['error'] = "Security check failed.";
  header("Location: employee_leave.php");
  exit();
}

$leave_id = isset($_POST['leave_id']) ? (int)$_POST['leave_id'] : 0;
if($leave_id <= 0){
  $_SESSION['error'] = "Invalid leave request.";
  header("Location: employee_leave.php");
  exit();
}

$stmt = $conn->prepare("
  UPDATE tbl_leave_request
  SET status='CANCELLED'
  WHERE leave_id=? AND emp_code=? AND status='PENDING'
  LIMIT 1
");
if(!$stmt){
  $_SESSION['error'] = "Server error.";
  header("Location: employee_leave.php");
  exit();
}
$stmt->bind_param("is", $leave_id, $emp_code);
$stmt->execute();

if($stmt->affected_rows > 0){
  $_SESSION['success'] = "Leave request cancelled.";
} else {
  $_SESSION['error'] = "Unable to cancel. Only PENDING requests can be cancelled.";
}

$stmt->close();
header("Location: employee_leave.php");
exit();
