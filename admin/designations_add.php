<?php
include 'includes/session.php';

if(!isset($_POST['add'])){
  $_SESSION['error'] = 'Invalid request.';
  header('location: designations.php');
  exit();
}

$name = trim($_POST['dsg_name'] ?? '');
$code = trim($_POST['dsg_code'] ?? '');
$is_active = (int)($_POST['is_active'] ?? 1);

if($name === ''){
  $_SESSION['error'] = 'Designation name is required.';
  header('location: designations.php');
  exit();
}

$chk = $conn->prepare("SELECT dsg_id FROM tbl_designations WHERE dsg_name=? LIMIT 1");
$chk->bind_param("s", $name);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'Designation name already exists.';
  header('location: designations.php');
  exit();
}
$chk->close();

$stmt = $conn->prepare("INSERT INTO tbl_designations (dsg_name, dsg_code, is_active) VALUES (?,?,?)");
$stmt->bind_param("ssi", $name, ($code===''? null : $code), $is_active);

if($stmt->execute()){
  $_SESSION['success'] = 'Designation added successfully.';
}else{
  $_SESSION['error'] = 'Failed to add designation: '.$stmt->error;
}
$stmt->close();

header('location: designations.php');
exit();
