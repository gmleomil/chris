<?php
include 'includes/session.php';

$id    = isset($_POST['recipient_id']) ? (int)$_POST['recipient_id'] : 0;
$type  = isset($_POST['recipient_type']) ? trim($_POST['recipient_type']) : 'HR';
$name  = isset($_POST['recipient_name']) ? trim($_POST['recipient_name']) : '';
$email = isset($_POST['recipient_email']) ? trim($_POST['recipient_email']) : '';

if($id <= 0){
  $_SESSION['error'] = "Invalid recipient.";
  header("Location: notification_recipients.php");
  exit();
}

if($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)){
  $_SESSION['error'] = "Invalid email.";
  header("Location: notification_recipients.php");
  exit();
}

$stmt = $conn->prepare("UPDATE tbl_hris_notification_recipients
                        SET recipient_type=?, recipient_name=?, recipient_email=?
                        WHERE recipient_id=?");
$stmt->bind_param("sssi", $type, $name, $email, $id);

if($stmt->execute()){
  $_SESSION['success'] = "Recipient updated.";
}else{
  $_SESSION['error'] = ($conn->errno == 1062) ? "Recipient already exists." : "Error updating recipient.";
}
$stmt->close();

header("Location: notification_recipients.php");
exit();
