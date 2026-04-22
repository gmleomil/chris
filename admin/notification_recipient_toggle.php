<?php
include 'includes/session.php';

$id = isset($_POST['recipient_id']) ? (int)$_POST['recipient_id'] : 0;
$to = isset($_POST['to_state']) ? (int)$_POST['to_state'] : 0;
$to = ($to === 1) ? 1 : 0;

if($id <= 0){
  $_SESSION['error'] = "Invalid request.";
  header("Location: notification_recipients.php");
  exit();
}

$stmt = $conn->prepare("UPDATE tbl_hris_notification_recipients SET is_active=? WHERE recipient_id=?");
$stmt->bind_param("ii", $to, $id);

if($stmt->execute()){
  $_SESSION['success'] = $to ? "Recipient activated." : "Recipient deactivated.";
}else{
  $_SESSION['error'] = "Failed updating status.";
}
$stmt->close();

header("Location: notification_recipients.php");
exit();
