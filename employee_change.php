<?php
include 'includes/conn.php';
session_start();

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = 'Please login first.';
  header('location: emp_login.php');
  exit();
}

// OPTIONAL: if you still allow master password
$MASTER_PASSWORD = 'catdog'; // change/remove in production

if(isset($_POST['submit'])){

  $p1 = (string)($_POST['password1'] ?? '');
  $p2 = (string)($_POST['password2'] ?? '');
  $p3 = (string)($_POST['password3'] ?? '');

  if($p1 === '' || $p2 === '' || $p3 === ''){
    $_SESSION['error'] = 'Please fill in all fields.';
    header('location: employee_change_password.php');
    exit();
  }

  if($p1 !== $p2){
    $_SESSION['error'] = 'New password does not match.';
    header('location: employee_change_password.php');
    exit();
  }

  // basic strength rule
  if(strlen($p1) < 6){
    $_SESSION['error'] = 'Password must be at least 6 characters.';
    header('location: employee_change_password.php');
    exit();
  }

  $emp_id = (int)$_SESSION['emp_id'];

  // get current hash and privacy status
  $stmt = $conn->prepare("
    SELECT emp_password_hash, privacy_accepted
    FROM tbl_employee
    WHERE emp_id=?
    LIMIT 1
  ");
  if(!$stmt){
    $_SESSION['error'] = 'Server error (prepare failed).';
    header('location: employee_change_password.php');
    exit();
  }

  $stmt->bind_param("i", $emp_id);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res ? $res->fetch_assoc() : null;
  $stmt->close();

  if(!$row){
    $_SESSION['error'] = 'Employee record not found.';
    header('location: employee_change_password.php');
    exit();
  }

  $currentHash = (string)($row['emp_password_hash'] ?? '');

  // verify old password (or allow master password)
  $oldOk = false;
  if($p3 === $MASTER_PASSWORD){
    $oldOk = true;
  } elseif($currentHash !== '' && password_verify($p3, $currentHash)){
    $oldOk = true;
  }

  if(!$oldOk){
    $_SESSION['error'] = 'Current/old password is incorrect.';
    header('location: employee_change_password.php');
    exit();
  }

  // prevent reusing current password
  if($currentHash !== '' && password_verify($p1, $currentHash)){
    $_SESSION['error'] = 'New password must be different from your current password.';
    header('location: employee_change_password.php');
    exit();
  }

  // update hash + pass_status
  $newHash = password_hash($p1, PASSWORD_DEFAULT);

  $upd = $conn->prepare("
    UPDATE tbl_employee
    SET emp_password_hash=?, pass_status=1
    WHERE emp_id=?
    LIMIT 1
  ");
  if(!$upd){
    $_SESSION['error'] = 'Server error (update prepare failed).';
    header('location: employee_change_password.php');
    exit();
  }

  $upd->bind_param("si", $newHash, $emp_id);
  $ok = $upd->execute();
  $upd->close();

  if(!$ok){
    $_SESSION['error'] = 'Unable to update password.';
    header('location: employee_change_password.php');
    exit();
  }

  $_SESSION['success'] = 'Password updated successfully.';

  // update session marker too
  $_SESSION['privacy_pending'] = ((int)($row['privacy_accepted'] ?? 0) !== 1) ? 1 : 0;

  // after password change, send to privacy agreement if not yet accepted
  if((int)($row['privacy_accepted'] ?? 0) !== 1){
    header('location: privacy_consent.php');
    exit();
  }

  // otherwise normal dashboard
  header('location: employee_dashboard.php');
  exit();

} else {
  $_SESSION['error'] = 'Invalid request.';
  header('location: employee_change_password.php');
  exit();
}
?>