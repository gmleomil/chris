<?php
include 'includes/session.php';

if(!isset($_POST['edit'])){
  $_SESSION['error'] = 'Invalid request.';
  header('location: designations.php');
  exit();
}

$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['dsg_name'] ?? '');
$code = trim($_POST['dsg_code'] ?? '');
$is_active = (int)($_POST['is_active'] ?? 1);

if($id <= 0){
  $_SESSION['error'] = 'Invalid designation.';
  header('location: designations.php');
  exit();
}
if($name === ''){
  $_SESSION['error'] = 'Designation name is required.';
  header('location: designations.php');
  exit();
}

$chk = $conn->prepare("SELECT dsg_id FROM tbl_designations WHERE dsg_name=? AND dsg_id<>? LIMIT 1");
$chk->bind_param("si", $name, $id);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'Designation name already exists.';
  header('location: designations.php');
  exit();
}
$chk->close();

$stmt = $conn->prepare("UPDATE tbl_designations SET dsg_name=?, dsg_code=?, is_active=? WHERE dsg_id=?");
$codeParam = ($code==='' ? null : $code);
$stmt->bind_param("ssii", $name, $codeParam, $is_active, $id);

if($stmt->execute()){
  $_SESSION['success'] = 'Designation updated successfully.';
}else{
  $_SESSION['error'] = 'Failed to update designation: '.$stmt->error;
}
$stmt->close();

header('location: designations.php');
exit();
