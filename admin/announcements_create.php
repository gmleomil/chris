<?php
include 'includes/session.php';
include 'includes/timezone.php';

function safeName($name){
  $name = preg_replace('/[^A-Za-z0-9._-]/','_', $name);
  return $name ?: ('file_'.time());
}

$title = trim($_POST['ann_title'] ?? '');
$body  = trim($_POST['ann_body'] ?? '');
$priority = strtoupper(trim($_POST['ann_priority'] ?? 'NORMAL'));
$mode = strtoupper(trim($_POST['recipient_mode'] ?? 'ALL'));
$isEmail = isset($_POST['ann_is_email']) ? 1 : 0;

$uid = (int)($user['ua_id'] ?? 0);
if($uid<=0){
  $_SESSION['error'] = "Approver/Admin not detected (ua_id missing).";
  header("Location: announcements.php"); exit;
}

if($title==='' || $body===''){
  $_SESSION['error'] = "Title and Body are required.";
  header("Location: announcements.php"); exit;
}
if(!in_array($priority, ['NORMAL','IMPORTANT','URGENT'], true)) $priority='NORMAL';
if(!in_array($mode, ['ALL','SELECTED'], true)) $mode='ALL';

$attachmentPath = null;
if(!empty($_FILES['attachment']['name'])){
  $allowed = ['pdf','jpg','jpeg','png','doc','docx'];
  $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
  if(!in_array($ext, $allowed, true)){
    $_SESSION['error'] = "Invalid attachment type.";
    header("Location: announcements.php"); exit;
  }
  if($_FILES['attachment']['error'] !== UPLOAD_ERR_OK){
    $_SESSION['error'] = "Upload failed.";
    header("Location: announcements.php"); exit;
  }

  $dir = __DIR__ . "/uploads/announcements";
  if(!is_dir($dir)) @mkdir($dir, 0775, true);

  $fname = date('Ymd_His') . "_" . safeName($_FILES['attachment']['name']);
  $dest = $dir . "/" . $fname;

  if(!move_uploaded_file($_FILES['attachment']['tmp_name'], $dest)){
    $_SESSION['error'] = "Failed to save attachment.";
    header("Location: announcements.php"); exit;
  }
  $attachmentPath = "uploads/announcements/" . $fname;
}

$stmt = $conn->prepare("INSERT INTO tbl_announcements
  (ann_title, ann_body, ann_priority, ann_is_email, ann_created_by, ann_status, attachment_path)
  VALUES (?,?,?,?,?,'DRAFT',?)");
$stmt->bind_param("sssiss", $title, $body, $priority, $isEmail, $uid, $attachmentPath);

$ok = $stmt->execute();
$ann_id = (int)$stmt->insert_id;
$stmt->close();

if(!$ok || $ann_id<=0){
  $_SESSION['error'] = "Failed to save announcement.";
  header("Location: announcements.php"); exit;
}

if($mode === 'SELECTED'){
  $_SESSION['success'] = "Draft saved. Please select recipients.";
  header("Location: announcements_recipients.php?id=".$ann_id);
  exit;
}

$_SESSION['success'] = "Draft saved (All employees). You may publish anytime.";
header("Location: announcements.php");
exit;