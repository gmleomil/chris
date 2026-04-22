<?php
include 'includes/session.php';

if(!isset($_POST['toggle'])){
  $_SESSION['error'] = 'Invalid request.';
  header('location: designations.php');
  exit();
}

$id = (int)($_POST['id'] ?? 0);
$action = strtolower(trim($_POST['action'] ?? ''));

if($id <= 0 || !in_array($action, ['activate','deactivate'], true)){
  $_SESSION['error'] = 'Invalid request.';
  header('location: designations.php');
  exit();
}

$new = ($action === 'activate') ? 1 : 0;

$stmt = $conn->prepare("UPDATE tbl_designations SET is_active=? WHERE dsg_id=?");
$stmt->bind_param("ii", $new, $id);

if($stmt->execute()){
  $_SESSION['success'] = ($new ? 'Designation activated.' : 'Designation deactivated.');
}else{
  $_SESSION['error'] = 'Failed to update status: '.$stmt->error;
}
$stmt->close();

header('location: designations.php');
exit();
