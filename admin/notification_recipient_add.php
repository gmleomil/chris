<?php
include 'includes/session.php';

$type  = isset($_POST['recipient_type']) ? trim($_POST['recipient_type']) : 'HR';
$name  = isset($_POST['recipient_name']) ? trim($_POST['recipient_name']) : '';
$email = isset($_POST['recipient_email']) ? trim($_POST['recipient_email']) : '';

if($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)){
  $_SESSION['error'] = "Invalid email.";
  header("Location: notification_recipients.php");
  exit();
}

$created_by = isset($user['ua_id']) ? (int)$user['ua_id'] : (isset($_SESSION['admin']) ? (int)$_SESSION['admin'] : 0);

$stmt = $conn->prepare("INSERT INTO tbl_hris_notification_recipients (recipient_type, recipient_name, recipient_email, is_active, created_by)
                        VALUES (?, ?, ?, 1, ?)");
$stmt->bind_param("sssi", $type, $name, $email, $created_by);

if($stmt->execute()){
  $_SESSION['success'] = "Recipient added.";
}else{
  $_SESSION['error'] = ($conn->errno == 1062) ? "Recipient already exists." : "Error adding recipient.";
}
$stmt->close();

header("Location: notification_recipients.php");
exit();
