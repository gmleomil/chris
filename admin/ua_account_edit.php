<?php
include 'includes/session.php';
include 'includes/audit_log.php';

if(!isset($_POST['edit'])){
  $_SESSION['error'] = "Invalid request.";
  header("Location: ua_accounts.php");
  exit;
}

function v($k){ return trim($_POST[$k] ?? ''); }

$ua_id = (int)($_POST['ua_id'] ?? 0);
if($ua_id <= 0){
  $_SESSION['error'] = "Invalid account.";
  header("Location: ua_accounts.php");
  exit;
}

// Fetch old for audit diff
$old = [];
$stOld = $conn->prepare("SELECT ua_first_name, ua_middle_name, ua_last_name, ua_user_name, ua_account_type, ua_status, ua_log_status FROM tbl_user_account WHERE ua_id=? LIMIT 1");
$stOld->bind_param("i", $ua_id);
$stOld->execute();
$old = $stOld->get_result()->fetch_assoc() ?: [];
$stOld->close();

$ua_first_name   = v('ua_first_name');
$ua_middle_name  = v('ua_middle_name');
$ua_last_name    = v('ua_last_name');
$ua_address      = v('ua_address');
$ua_contact      = v('ua_contact');

$ua_office_id     = (int)($_POST['ua_office_id'] ?? 0);
$ua_division_id   = (int)($_POST['ua_division_id'] ?? 0);
$ua_department_id = (int)($_POST['ua_department_id'] ?? 0);
$ua_position_id   = (int)($_POST['ua_position_id'] ?? 0);

$ua_status       = v('ua_status');
$ua_account_type = v('ua_account_type');
$ua_user_name    = v('ua_user_name');
$ua_password     = v('ua_password'); // optional
$ua_log_status   = v('ua_log_status');

if($ua_first_name==='' || $ua_last_name==='' || $ua_user_name==='' || $ua_status==='' || $ua_account_type==='' || $ua_log_status===''){
  $_SESSION['error'] = "Please complete all required fields.";
  header("Location: ua_accounts.php");
  exit;
}

if(strlen($ua_user_name) > 20){
  $_SESSION['error'] = "Username max length is 20.";
  header("Location: ua_accounts.php");
  exit;
}

// unique username except self
$chk = $conn->prepare("SELECT ua_id FROM tbl_user_account WHERE ua_user_name=? AND ua_id<>? LIMIT 1");
$chk->bind_param("si", $ua_user_name, $ua_id);
$chk->execute();
$exists = $chk->get_result()->fetch_assoc();
$chk->close();
if($exists){
  $_SESSION['error'] = "Username already exists.";
  header("Location: ua_accounts.php");
  exit;
}

// Optional photo update
$hasNewPhoto = false;
$photoData = '';
if(isset($_FILES['ua_photo']) && is_array($_FILES['ua_photo']) && $_FILES['ua_photo']['error'] !== UPLOAD_ERR_NO_FILE){
  if($_FILES['ua_photo']['error'] === UPLOAD_ERR_OK){
    $img = @file_get_contents($_FILES['ua_photo']['tmp_name']);
    if($img !== false){
      $hasNewPhoto = true;
      $photoData = $img;
    }
  }
}

$set = "
  ua_first_name=?,
  ua_last_name=?,
  ua_middle_name=?,
  ua_address=?,
  ua_contact=?,
  ua_office_id=?,
  ua_division_id=?,
  ua_department_id=?,
  ua_position_id=?,
  ua_status=?,
  ua_account_type=?,
  ua_user_name=?,
  ua_log_status=?
";

$types = "sssssiiiisssss";
$params = [
  $ua_first_name, $ua_last_name, $ua_middle_name, $ua_address, $ua_contact,
  $ua_office_id, $ua_division_id, $ua_department_id, $ua_position_id,
  $ua_status, $ua_account_type, $ua_user_name, $ua_log_status
];

// password update only if provided
if($ua_password !== ''){
  $set .= ", ua_password=?";
  $types .= "s";
  $params[] = $ua_password;
}

// photo update only if provided
if($hasNewPhoto){
  $set .= ", ua_photo=?";
  $types .= "b";
  $params[] = $photoData;
}

$sql = "UPDATE tbl_user_account SET {$set} WHERE ua_id=?";
$types .= "i";
$params[] = $ua_id;

$stmt = $conn->prepare($sql);
if(!$stmt){
  $_SESSION['error'] = "DB prepare failed: ".$conn->error;
  header("Location: ua_accounts.php");
  exit;
}

// dynamic bind
$bind = [];
$bind[] = $types;
for($i=0; $i<count($params); $i++){
  $bind[] = &$params[$i];
}
call_user_func_array([$stmt,'bind_param'], $bind);

// send blob if included (find last blob index)
if($hasNewPhoto){
  // blob parameter position is (count($params)-2) before ua_id; but easiest: send for the index where blob was added
  // Find its param index:
  $blobParamIndex = array_search($photoData, $params, true);
  if($blobParamIndex !== false){
    $stmt->send_long_data($blobParamIndex-1, $photoData); // -1 because send_long_data is 0-based parameter index
  }
}

if($stmt->execute()){

  $newName = trim($ua_first_name.' '.$ua_middle_name.' '.$ua_last_name);
  $oldName = trim(($old['ua_first_name'] ?? '').' '.($old['ua_middle_name'] ?? '').' '.($old['ua_last_name'] ?? ''));

  $changes = [];
  if($oldName !== '' && $newName !== '' && $oldName !== $newName) $changes[] = "Name: {$oldName} → {$newName}";
  if(($old['ua_user_name'] ?? '') !== $ua_user_name) $changes[] = "Username: ".($old['ua_user_name'] ?? '')." → {$ua_user_name}";
  if(($old['ua_account_type'] ?? '') !== $ua_account_type) $changes[] = "Type: ".($old['ua_account_type'] ?? '')." → {$ua_account_type}";
  if(($old['ua_status'] ?? '') !== $ua_status) $changes[] = "Status: ".($old['ua_status'] ?? '')." → {$ua_status}";
  if(($old['ua_log_status'] ?? '') !== $ua_log_status) $changes[] = "Log: ".($old['ua_log_status'] ?? '')." → {$ua_log_status}";
  if($ua_password !== '') $changes[] = "Password changed";
  if($hasNewPhoto) $changes[] = "Photo updated";

  $desc = "Updated user account ua_id={$ua_id}";
  if(!empty($changes)) $desc .= " | ".implode(" | ", $changes);

  auditLog($conn, 'UA_ACCOUNTS', 'UPDATE', (string)$ua_id, $desc);

  $_SESSION['success'] = "Account updated.";
}else{
  $_SESSION['error'] = "Update failed: ".$stmt->error;
}
$stmt->close();

header("Location: ua_accounts.php");
exit;