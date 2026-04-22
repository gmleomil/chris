<?php
include 'includes/session.php';

$ann_id = (int)($_GET['id'] ?? 0);
if($ann_id<=0){
  $_SESSION['error']="Invalid announcement.";
  header("Location: announcements.php"); exit;
}

// get attachment for cleanup
$st = $conn->prepare("SELECT attachment_path FROM tbl_announcements WHERE ann_id=? LIMIT 1");
$st->bind_param("i",$ann_id);
$st->execute();
$ann = $st->get_result()->fetch_assoc();
$st->close();

$del = $conn->prepare("DELETE FROM tbl_announcements WHERE ann_id=? LIMIT 1");
$del->bind_param("i",$ann_id);
$ok = $del->execute();
$del->close();

if($ok){
  // delete file
  if(!empty($ann['attachment_path'])){
    $file = __DIR__ . '/' . ltrim($ann['attachment_path'], '/');
    if(is_file($file)) @unlink($file);
  }
  $_SESSION['success'] = "Announcement deleted.";
}else{
  $_SESSION['error'] = "Failed to delete announcement.";
}

header("Location: announcements.php");
exit;