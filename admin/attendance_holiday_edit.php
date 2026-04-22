<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_holidays.php');
  exit;
}

$hol_id = isset($_POST['hol_id']) ? (int)$_POST['hol_id'] : 0;
$hol_date = $_POST['hol_date'] ?? '';
$hol_name = trim($_POST['hol_name'] ?? '');
$hol_type = $_POST['hol_type'] ?? 'REGULAR';
$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

if($hol_id <= 0 || $hol_date==='' || $hol_name===''){
  $_SESSION['error'] = 'Invalid input.';
  back();
}

$allowedTypes = ['REGULAR','SPECIAL','LOCAL'];
if(!in_array($hol_type, $allowedTypes, true)) $hol_type = 'REGULAR';
if($is_active !== 0 && $is_active !== 1) $is_active = 1;

// Prevent changing date into another existing holiday date
$stmt = $conn->prepare("SELECT hol_id FROM tbl_attendance_holiday WHERE hol_date=? AND hol_id<>? LIMIT 1");
$stmt->bind_param("si", $hol_date, $hol_id);
$stmt->execute();
$dup = $stmt->get_result()->fetch_assoc();
$stmt->close();

if($dup){
  $_SESSION['error'] = 'Another holiday already uses that date.';
  back();
}

$stmt = $conn->prepare("UPDATE tbl_attendance_holiday SET hol_date=?, hol_name=?, hol_type=?, is_active=? WHERE hol_id=?");
$stmt->bind_param("sssii", $hol_date, $hol_name, $hol_type, $is_active, $hol_id);

if($stmt->execute()){
  $_SESSION['success'] = 'Holiday updated successfully.';
} else {
  $_SESSION['error'] = 'Error updating holiday: '.$conn->error;
}
$stmt->close();
back();
