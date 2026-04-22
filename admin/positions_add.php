<?php
include 'includes/session.php';

if(!isset($_POST['add'])){
  $_SESSION['error'] = 'Invalid request.';
  header('location: positions.php');
  exit();
}

$name = trim($_POST['position_name'] ?? '');
$level = (int)($_POST['position_level'] ?? 0);
$is_active = (int)($_POST['is_active'] ?? 1);

if($name === ''){
  $_SESSION['error'] = 'Position name is required.';
  header('location: positions.php');
  exit();
}

$chk = $conn->prepare("SELECT position_id FROM tbl_positions WHERE position_name=? LIMIT 1");
$chk->bind_param("s", $name);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'Position name already exists.';
  header('location: positions.php');
  exit();
}
$chk->close();

$stmt = $conn->prepare("INSERT INTO tbl_positions (position_name, position_level, is_active) VALUES (?,?,?)");
$stmt->bind_param("sii", $name, $level, $is_active);

if($stmt->execute()){
  $_SESSION['success'] = 'Position added successfully.';
}else{
  $_SESSION['error'] = 'Failed to add position: '.$stmt->error;
}
$stmt->close();

header('location: positions.php');
exit();
