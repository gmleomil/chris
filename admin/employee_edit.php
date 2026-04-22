<?php
include 'includes/session.php';
include 'includes/audit_log.php';

if (!isset($_POST['edit'])) {
  $_SESSION['error'] = 'Invalid request.';
  header('location: employee.php');
  exit();
}

function v($k){ return trim($_POST[$k] ?? ''); }

function getTableColumns($conn, $table) {
  $cols = [];
  $dbRes = $conn->query("SELECT DATABASE() AS dbname");
  $dbRow = $dbRes ? $dbRes->fetch_assoc() : ['dbname'=>null];
  $dbname = $dbRow['dbname'];
  if(!$dbname) return $cols;

  $sql = "SELECT COLUMN_NAME
          FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = ?
            AND TABLE_NAME = ?";
  $stmt = $conn->prepare($sql);
  if(!$stmt) return $cols;

  $stmt->bind_param("ss", $dbname, $table);
  $stmt->execute();
  $res = $stmt->get_result();
  while($r = $res->fetch_assoc()){
    $cols[] = $r['COLUMN_NAME'];
  }
  $stmt->close();
  return $cols;
}
function hasCol($colMap, $col){ return isset($colMap[$col]); }

// --------------------------
$table = "tbl_employee";
$existingCols = getTableColumns($conn, $table);
$colMap = array_flip($existingCols);

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if($id <= 0){
  $_SESSION['error'] = 'Invalid employee.';
  header('location: employee.php');
  exit();
}

// ✅ Fetch OLD values for audit (before update)
$old = [];
$oldStmt = $conn->prepare("
  SELECT emp_code, emp_first_name, emp_middle_name, emp_last_name, emp_status, is_active, emp_photo
  FROM tbl_employee
  WHERE emp_id=? LIMIT 1
");
if($oldStmt){
  $oldStmt->bind_param("i", $id);
  $oldStmt->execute();
  $old = $oldStmt->get_result()->fetch_assoc() ?: [];
  $oldStmt->close();
}

// ---------------- REQUIRED validation ----------------
$requiredFields = [
  'emp_first_name' => 'First Name',
  'emp_middle_name' => 'Middle Name',
  'emp_last_name' => 'Last Name',
  'birthdate' => 'Date of Birth',
  'civil_status' => 'Civil Status',
  'emp_address' => 'Address',

  'emp_g_name' => 'Guardian Name',
  'emp_g_address' => 'Guardian Address',
  'emp_g_contact' => 'Guardian Contact',
  'emp_g_occu' => 'Guardian Occupation',

  'emp_sss' => 'SSS No.',
  'emp_philhealth' => 'PhilHealth No.',
  'emp_pagibig' => 'Pag-IBIG No.',
  'emp_tin' => 'TIN No.',
  'emp_designation' => 'Designation',
  'emp_code' => 'BIO No.',
  'required_subject_load' => 'Teaching Units',
  'emp_status' => 'Employment Status',
  'employment_date' => 'Date of Employment',
  'is_active' => 'Status',
  'dsg_id' => 'DSG ID'
];

$missing = [];
foreach($requiredFields as $k=>$label){
  if(v($k)==='') $missing[] = $label;
}
if(!empty($missing)){
  $_SESSION['error'] = "Please fill in all required fields: ".implode(', ', $missing);
  header('location: employee.php');
  exit();
}

$required_subject_load = (int)($_POST['required_subject_load'] ?? -1);
$dsg_id = (int)($_POST['dsg_id'] ?? 0);
if($required_subject_load < 0 || $dsg_id <= 0){
  $_SESSION['error'] = "Teaching Units must be >= 0 and DSG ID must be > 0.";
  header('location: employee.php');
  exit();
}

// Numeric-only safety
$contact_no    = preg_replace('/\D+/', '', v('contact_no'));
$emp_g_contact = preg_replace('/\D+/', '', v('emp_g_contact'));

// Duplicate BIO check except self
$emp_code = v('emp_code');
$chk = $conn->prepare("SELECT emp_id FROM tbl_employee WHERE emp_code=? AND emp_id<>? LIMIT 1");
$chk->bind_param("si", $emp_code, $id);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'BIO ID already exists for another employee.';
  header('location: employee.php');
  exit();
}
$chk->close();

// ---------------- PHOTO UPLOAD (emp_photo) to /admin/images ----------------
$current_photo = trim((string)($_POST['current_photo'] ?? '')); // filename stored in DB (set by AJAX)
$new_photo_filename = "";  // if uploaded

if (hasCol($colMap, 'emp_photo')) {

  if (isset($_FILES['photo']) && is_array($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
      $_SESSION['error'] = "Photo upload failed (error code: ".$_FILES['photo']['error'].")";
      header('location: employee.php');
      exit();
    }

    // 2MB max
    $maxBytes = 2 * 1024 * 1024;
    if ((int)$_FILES['photo']['size'] > $maxBytes) {
      $_SESSION['error'] = "Photo is too large. Maximum allowed is 2MB.";
      header('location: employee.php');
      exit();
    }

    $tmp = $_FILES['photo']['tmp_name'];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $tmp) : '';
    if($finfo) finfo_close($finfo);

    $allowed = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/gif'  => 'gif',
      'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
      $_SESSION['error'] = "Invalid photo type. Allowed: JPG, PNG, GIF, WEBP.";
      header('location: employee.php');
      exit();
    }

    if (!@getimagesize($tmp)) {
      $_SESSION['error'] = "Invalid image file.";
      header('location: employee.php');
      exit();
    }

    // ✅ Upload directory is /admin/images
    $uploadDir = realpath(__DIR__ . '/images');
    if ($uploadDir === false) {
      $_SESSION['error'] = "Upload directory not found: admin/images";
      header('location: employee.php');
      exit();
    }

    $ext = $allowed[$mime];
    $safeCode = preg_replace('/[^A-Za-z0-9_\-]/', '', $emp_code);
    $new_photo_filename = "emp_" . ($safeCode ?: "photo") . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;

    $dest = $uploadDir . DIRECTORY_SEPARATOR . $new_photo_filename;

    if (!move_uploaded_file($tmp, $dest)) {
      $_SESSION['error'] = "Failed to save uploaded photo.";
      header('location: employee.php');
      exit();
    }
  }
}

// ---------------- Build update values ----------------
$possibleData = [
  'emp_code' => v('emp_code'),
  'emp_first_name' => v('emp_first_name'),
  'emp_middle_name' => v('emp_middle_name'),
  'emp_last_name' => v('emp_last_name'),
  'emp_gender' => v('emp_gender'),
  'birthdate' => v('birthdate'),
  'place_of_birth' => v('place_of_birth'),
  'is_active' => v('is_active'),
  'civil_status' => v('civil_status'),
  'emp_address' => v('emp_address'),
  'email' => v('email'),
  'contact_no' => $contact_no,

  'is_tesda' => v('is_tesda'),
  'tesda_cert' => v('tesda_cert'),
  'degree_attained' => v('degree_attained'),

  'emp_g_name' => v('emp_g_name'),
  'emp_g_address' => v('emp_g_address'),
  'emp_g_occu' => v('emp_g_occu'),
  'emp_g_contact' => $emp_g_contact,

  'emp_sss' => v('emp_sss'),
  'emp_philhealth' => v('emp_philhealth'),
  'emp_pagibig' => v('emp_pagibig'),
  'emp_tin' => v('emp_tin'),

  'required_subject_load' => $required_subject_load,
  'emp_status' => v('emp_status'),
  'emp_designation' => v('emp_designation'),
  'dsg_id' => $dsg_id,

  'employment_date' => v('employment_date'),
  'position_id' => (isset($_POST['position_id']) && $_POST['position_id'] !== '') ? (int)$_POST['position_id'] : 0,

  'elem_school_attended' => v('elem_school_attended'),
  'elem_year_graduated' => v('elem_year_graduated'),
  'elem_awards_attained' => v('elem_awards_attained'),

  'sec_school_attended' => v('sec_school_attended'),
  'sec_year_graduated' => v('sec_year_graduated'),
  'sec_awards_attained' => v('sec_awards_attained'),

  'ter_school_attended' => v('ter_school_attended'),
  'ter_year_graduated' => v('ter_year_graduated'),
  'ter_awards_attained' => v('ter_awards_attained'),

  'postgrad_school_attended' => v('postgrad_school_attended'),
  'postgrad_year_graduated' => v('postgrad_year_graduated'),
  'postgrad_awards_attained' => v('postgrad_awards_attained'),

  'eligibility_acquired' => v('eligibility_acquired'),
  'license_number' => v('license_number'),
  'license_valid_until' => v('license_valid_until'),
  'license_rating' => v('license_rating'),
];

// ✅ If a new photo was uploaded, update emp_photo
if (hasCol($colMap, 'emp_photo') && $new_photo_filename !== "") {
  $possibleData['emp_photo'] = $new_photo_filename;
}

if(hasCol($colMap, 'sync_last_modified')){
  $possibleData['sync_last_modified'] = date('Y-m-d H:i:s');
}

// ---------------- Build SET list ----------------
$setParts = [];
$vals = [];
$types = "";

foreach($possibleData as $c=>$val){
  if(hasCol($colMap, $c)){
    $setParts[] = "`$c`=?";
    $vals[] = $val;
    $types .= is_int($val) ? "i" : "s";
  }
}

if(count($setParts) === 0){
  if($new_photo_filename !== ""){
    @unlink(__DIR__ . '/images/' . $new_photo_filename);
  }
  $_SESSION['error'] = "No matching columns found to update. Check tbl_employee schema.";
  header('location: employee.php');
  exit();
}

$sql = "UPDATE `$table` SET ".implode(", ", $setParts)." WHERE emp_id=?";
$stmt = $conn->prepare($sql);
if(!$stmt){
  if($new_photo_filename !== ""){
    @unlink(__DIR__ . '/images/' . $new_photo_filename);
  }
  $_SESSION['error'] = "Database error (prepare failed): ".$conn->error;
  header('location: employee.php');
  exit();
}

$vals[] = $id;
$types .= "i";

// dynamic bind
$bind = [];
$bind[] = $types;
for($i=0;$i<count($vals);$i++){
  $bind[] = &$vals[$i];
}
call_user_func_array([$stmt,'bind_param'], $bind);

if($stmt->execute()){

  // ✅ If new photo uploaded successfully, optionally delete old photo file
  if($new_photo_filename !== "" && $current_photo !== "" && $current_photo !== $new_photo_filename){
    if(strtolower($current_photo) !== 'profile.jpg'){
      $oldPath = __DIR__ . '/images/' . $current_photo;
      if(is_file($oldPath)){
        @unlink($oldPath);
      }
    }
  }

  // ✅ AUDIT LOG (after success)
  $newName = trim(v('emp_first_name').' '.v('emp_middle_name').' '.v('emp_last_name'));
  $oldName = trim(($old['emp_first_name'] ?? '').' '.($old['emp_middle_name'] ?? '').' '.($old['emp_last_name'] ?? ''));

  $newCode = v('emp_code');
  $oldCode = (string)($old['emp_code'] ?? '');

  $descParts = [];

  if($oldName !== '' && $newName !== '' && $oldName !== $newName) $descParts[] = "Name: {$oldName} → {$newName}";
  if($oldCode !== '' && $newCode !== '' && $oldCode !== $newCode) $descParts[] = "BIO: {$oldCode} → {$newCode}";

  $oldStatus = (string)($old['emp_status'] ?? '');
  $newStatus = v('emp_status');
  if($oldStatus !== '' && $newStatus !== '' && $oldStatus !== $newStatus) $descParts[] = "Status: {$oldStatus} → {$newStatus}";

  $oldActive = (string)($old['is_active'] ?? '');
  $newActive = v('is_active');
  if($oldActive !== '' && $newActive !== '' && $oldActive !== $newActive) $descParts[] = "Active: {$oldActive} → {$newActive}";

  $oldPhoto = (string)($old['emp_photo'] ?? '');
  if($new_photo_filename !== "" && $new_photo_filename !== $oldPhoto) $descParts[] = "Photo updated";

  $desc = "Updated employee (emp_id={$id}): {$newName}";
  if(!empty($descParts)) $desc .= " | ".implode(" | ", $descParts);

  auditLog($conn, 'EMPLOYEE', 'UPDATE', (string)$id, $desc);

  $_SESSION['success'] = "Employee updated successfully.";
}else{
  if($new_photo_filename !== ""){
    @unlink(__DIR__ . '/images/' . $new_photo_filename);
  }
  $_SESSION['error'] = "Failed to update employee: ".$stmt->error;
}

$stmt->close();
header('location: employee.php');
exit();
?>