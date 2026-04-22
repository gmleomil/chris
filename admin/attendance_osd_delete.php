<?php
include 'includes/session.php';

function back(){
  header('Location: attendance_osd.php');
  exit;
}

$osd_id = isset($_POST['osd_id']) ? (int)$_POST['osd_id'] : 0;
if($osd_id<=0){
  $_SESSION['error'] = 'Invalid OSD id.';
  back();
}

$stmt = $conn->prepare("DELETE FROM tbl_attendance_osd WHERE osd_id=?");
$stmt->bind_param("i", $osd_id);

if($stmt->execute()){
  $_SESSION['success'] = 'OSD deleted successfully.';
}else{
  $_SESSION['error'] = 'Error deleting OSD: '.$conn->error;
}
$stmt->close();
back();
