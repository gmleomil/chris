<?php
include 'includes/session.php';
header('Content-Type: application/json');

$ua_id = (int)($_POST['ua_id'] ?? 0);
if($ua_id <= 0){
  echo json_encode(['status'=>false,'message'=>'Invalid ua_id']);
  exit;
}

$stmt = $conn->prepare("SELECT * FROM tbl_user_account WHERE ua_id=? LIMIT 1");
$stmt->bind_param("i", $ua_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  echo json_encode(['status'=>false,'message'=>'Account not found']);
  exit;
}

// Do not return password or blob
unset($row['ua_password']);
unset($row['ua_photo']);

echo json_encode(['status'=>true,'data'=>$row]);