<?php
include 'includes/session.php';
include 'includes/audit_log.php';

if(!isset($_POST['add'])){
  $_SESSION['error'] = "Invalid request.";
  header("Location: ua_accounts.php");
  exit;
}

function v($k){ return trim($_POST[$k] ?? ''); }

// --------------------
// Inputs
// --------------------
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
$ua_password     = v('ua_password');     // NOTE: plain text (matches your current system)
$ua_log_status   = v('ua_log_status');

// registered by (current admin)
$registered_by = (int)($user['ua_id'] ?? 0);
if($registered_by <= 0){
  $_SESSION['error'] = "Invalid session (ua_id missing).";
  header("Location: ua_accounts.php");
  exit;
}

// --------------------
// Validation
// --------------------
if($ua_first_name==='' || $ua_last_name==='' || $ua_user_name==='' || $ua_password==='' ||
   $ua_status==='' || $ua_account_type==='' || $ua_log_status===''){
  $_SESSION['error'] = "Please complete all required fields.";
  header("Location: ua_accounts.php");
  exit;
}

if(strlen($ua_user_name) > 20){
  $_SESSION['error'] = "Username max length is 20.";
  header("Location: ua_accounts.php");
  exit;
}

// Optional: digits only contact (if you want)
$ua_contact = preg_replace('/[^\d\+\-\s\(\)]/', '', $ua_contact);

// --------------------
// Unique username check
// --------------------
$chk = $conn->prepare("SELECT ua_id FROM tbl_user_account WHERE ua_user_name=? LIMIT 1");
$chk->bind_param("s", $ua_user_name);
$chk->execute();
$exists = $chk->get_result()->fetch_assoc();
$chk->close();

if($exists){
  $_SESSION['error'] = "Username already exists.";
  header("Location: ua_accounts.php");
  exit;
}

// --------------------
// Photo (BLOB) handling
// ua_photo is NOT NULL -> must always insert something
// --------------------
$photoData = ""; // empty blob default

if(isset($_FILES['ua_photo']) && is_array($_FILES['ua_photo']) && $_FILES['ua_photo']['error'] !== UPLOAD_ERR_NO_FILE){

  if($_FILES['ua_photo']['error'] !== UPLOAD_ERR_OK){
    $_SESSION['error'] = "Photo upload failed (error code: ".$_FILES['ua_photo']['error'].")";
    header("Location: ua_accounts.php");
    exit;
  }

  // limit size (2MB)
  $maxBytes = 2 * 1024 * 1024;
  if((int)$_FILES['ua_photo']['size'] > $maxBytes){
    $_SESSION['error'] = "Photo is too large. Max 2MB.";
    header("Location: ua_accounts.php");
    exit;
  }

  $tmp = $_FILES['ua_photo']['tmp_name'];

  // validate mime is image/*
  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mime  = $finfo ? finfo_file($finfo, $tmp) : '';
  if($finfo) finfo_close($finfo);

  if(strpos((string)$mime, 'image/') !== 0){
    $_SESSION['error'] = "Invalid photo type. Please upload an image file.";
    header("Location: ua_accounts.php");
    exit;
  }

  $img = @file_get_contents($tmp);
  if($img !== false){
    $photoData = $img;
  }
}

// --------------------
// Insert
// ua_date_registered is CURDATE()
// --------------------
$sql = "
  INSERT INTO tbl_user_account
    (ua_first_name, ua_last_name, ua_middle_name, ua_address, ua_contact,
     ua_office_id, ua_division_id, ua_department_id, ua_position_id,
     ua_status, ua_account_type, ua_registered_by_id, ua_date_registered,
     ua_user_name, ua_password, ua_log_status, ua_photo)
  VALUES
    (?,?,?,?,?,
     ?,?,?,?,
     ?,?, ?, CURDATE(),
     ?,?,?,?)
";

$stmt = $conn->prepare($sql);
if(!$stmt){
  $_SESSION['error'] = "DB prepare failed: ".$conn->error;
  header("Location: ua_accounts.php");
  exit;
}

/*
  Parameters count = 16 (date_registered uses CURDATE())

  Types:
  5 strings: ua_first_name, ua_last_name, ua_middle_name, ua_address, ua_contact
  4 ints: ua_office_id, ua_division_id, ua_department_id, ua_position_id
  2 strings: ua_status, ua_account_type
  1 int: ua_registered_by_id
  3 strings: ua_user_name, ua_password, ua_log_status
  1 blob: ua_photo
*/
$types = "sssssiiiississsb";

$stmt->bind_param(
  $types,
  $ua_first_name,
  $ua_last_name,
  $ua_middle_name,
  $ua_address,
  $ua_contact,
  $ua_office_id,
  $ua_division_id,
  $ua_department_id,
  $ua_position_id,
  $ua_status,
  $ua_account_type,
  $registered_by,
  $ua_user_name,
  $ua_password,
  $ua_log_status,
  $photoData
);

// blob is the 16th parameter -> send_long_data index = 15 (0-based)
$stmt->send_long_data(15, $photoData);

if($stmt->execute()){
  $newId = (int)$conn->insert_id;

  // ✅ AUDIT LOG
  $fullName = trim($ua_first_name.' '.$ua_middle_name.' '.$ua_last_name);
  $desc = "Created user account ua_id={$newId} | {$fullName} | Username: {$ua_user_name} | Type: {$ua_account_type} | Status: {$ua_status} | Log: {$ua_log_status}";
  auditLog($conn, 'UA_ACCOUNTS', 'CREATE', (string)$newId, $desc);

  $_SESSION['success'] = "Account created successfully.";
}else{
  $_SESSION['error'] = "Insert failed: ".$stmt->error;
}

$stmt->close();
header("Location: ua_accounts.php");
exit;