<?php
include 'includes/session.php';

if(!isset($_POST['edit'])){
  $_SESSION['error'] = 'Invalid request.';
  header('location: positions.php');
  exit();
}

$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['position_name'] ?? '');
$level = (int)($_POST['position_level'] ?? 0);
$is_active = (int)($_POST['is_active'] ?? 1);

if($id <= 0){
  $_SESSION['error'] = 'Invalid position.';
  header('location: positions.php');
  exit();
}
if($name === ''){
  $_SESSION['error'] = 'Position name is required.';
  header('location: positions.php');
  exit();
}

$chk = $conn->prepare("SELECT position_id FROM tbl_positions WHERE position_name=? AND position_id<>? LIMIT 1");
$chk->bind_param("si", $name, $id);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'Position name already exists.';
  header('location: positions.php');
  exit();
}
$chk->close();

$stmt = $conn->prepare("UPDATE tbl_positions SET position_name=?, position_level=?, is_active=? WHERE position_id=?");
$stmt->bind_param("siii", $name, $level, $is_active, $id);

if($stmt->execute()){
  $_SESSION['success'] = 'Position updated successfully.';
}else{
  $_SESSION['error'] = 'Failed to update position: '.$stmt->error;
}
$stmt->close();

header('location: positions.php');
exit();
