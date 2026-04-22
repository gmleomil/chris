<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_holidays.php');
  exit;
}

$hol_date = $_POST['hol_date'] ?? '';
$hol_name = trim($_POST['hol_name'] ?? '');
$hol_type = $_POST['hol_type'] ?? 'REGULAR';
$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

if($hol_date==='' || $hol_name===''){
  $_SESSION['error'] = 'Please fill up Holiday Date and Name.';
  back();
}

$allowedTypes = ['REGULAR','SPECIAL','LOCAL'];
if(!in_array($hol_type, $allowedTypes, true)) $hol_type = 'REGULAR';
if($is_active !== 0 && $is_active !== 1) $is_active = 1;

// prevent duplicate date
$stmt = $conn->prepare("SELECT hol_id FROM tbl_attendance_holiday WHERE hol_date=? LIMIT 1");
$stmt->bind_param("s", $hol_date);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if($exists){
  $_SESSION['error'] = 'Holiday date already exists. Please edit instead.';
  back();
}

$stmt = $conn->prepare("INSERT INTO tbl_attendance_holiday (hol_date, hol_name, hol_type, is_active) VALUES (?,?,?,?)");
$stmt->bind_param("sssi", $hol_date, $hol_name, $hol_type, $is_active);

if($stmt->execute()){
  $_SESSION['success'] = 'Holiday added successfully.';
} else {
  $_SESSION['error'] = 'Error adding holiday: '.$conn->error;
}
$stmt->close();
back();
