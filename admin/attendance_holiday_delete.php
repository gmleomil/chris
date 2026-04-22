<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_holidays.php');
  exit;
}

$hol_id = isset($_POST['hol_id']) ? (int)$_POST['hol_id'] : 0;
if($hol_id <= 0){
  $_SESSION['error'] = 'Invalid holiday id.';
  back();
}

$stmt = $conn->prepare("DELETE FROM tbl_attendance_holiday WHERE hol_id=?");
$stmt->bind_param("i", $hol_id);

if($stmt->execute()){
  $_SESSION['success'] = 'Holiday deleted successfully.';
} else {
  $_SESSION['error'] = 'Error deleting holiday: '.$conn->error;
}
$stmt->close();
back();
