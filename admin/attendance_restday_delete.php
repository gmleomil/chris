<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_restdays.php');
  exit;
}

$rest_id = isset($_POST['rest_id']) ? (int)$_POST['rest_id'] : 0;
$emp_code = trim($_POST['emp_code'] ?? '');
$dow = isset($_POST['dow']) ? (int)$_POST['dow'] : 0;
$effective_from = $_POST['effective_from'] ?? '';
$effective_to = $_POST['effective_to'] ?? null;
$effective_to = ($effective_to === '') ? null : $effective_to;

if($rest_id<=0 || $emp_code==='' || $dow < 1 || $dow > 7 || $effective_from===''){
  $_SESSION['error'] = 'Invalid input.';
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

// prevent duplicate on update
$stmt = $conn->prepare("SELECT rest_id FROM tbl_attendance_restday WHERE emp_code=? AND dow=? AND effective_from=? AND rest_id<>? LIMIT 1");
$stmt->bind_param("sisi", $emp_code, $dow, $effective_from, $rest_id);
$stmt->execute();
$dup = $stmt->get_result()->fetch_assoc();
$stmt->close();
if($dup){
  $_SESSION['error'] = 'Another record already uses that employee/day/effective-from.';
  back();
}

$stmt = $conn->prepare("UPDATE tbl_attendance_restday SET emp_code=?, dow=?, effective_from=?, effective_to=? WHERE rest_id=?");
$stmt->bind_param("sissi", $emp_code, $dow, $effective_from, $effective_to, $rest_id);

if($stmt->execute()){
  $_SESSION['success'] = 'Rest day updated.';
}else{
  $_SESSION['error'] = 'Error updating rest day: '.$conn->error;
}
$stmt->close();
back();
