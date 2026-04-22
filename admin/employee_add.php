<?php
include 'includes/session.php';
include 'includes/audit_log.php';
if (!isset($_POST['add'])) {
  $_SESSION['error'] = 'Invalid request.';
  header('location: employee.php');
  exit();
}

function v($k){ return trim($_POST[$k] ?? ''); }

// ---- Get existing columns of tbl_employee safely (MariaDB/MySQL compatible) ----
function getTableColumns($conn, $table) {
  $cols = [];
  $dbRes = $conn->query("SELECT DATABASE() AS dbname");
  $dbRow = $dbRes->fetch_assoc();
  $dbname = $dbRow['dbname'];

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

$table = "tbl_employee";
$existingCols = getTableColumns($conn, $table);
$colMap = array_flip($existingCols);

function hasCol($colMap, $col){
  return isset($colMap[$col]);
}

// ---------------- REQUIRED VALIDATION ----------------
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

// Duplicate BIO check
$emp_code = v('emp_code');
$chk = $conn->prepare("SELECT emp_id FROM tbl_employee WHERE emp_code=? LIMIT 1");
$chk->bind_param("s", $emp_code);
$chk->execute();
$r = $chk->get_result();
if($r && $r->num_rows > 0){
  $chk->close();
  $_SESSION['error'] = 'BIO ID already exists.';
  header('location: employee.php');
  exit();
}
$chk->close();

// ---------------- PHOTO UPLOAD (emp_photo) to /admin/images ----------------
$emp_photo_filename = "";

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
    $emp_photo_filename = "emp_" . ($safeCode ?: "photo") . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;

    $dest = $uploadDir . DIRECTORY_SEPARATOR . $emp_photo_filename;

    if (!move_uploaded_file($tmp, $dest)) {
      $_SESSION['error'] = "Failed to save uploaded photo.";
      header('location: employee.php');
      exit();
    }
  }
}

// ---------------- Build data (only insert existing columns) ----------------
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

  // ✅ save uploaded filename to DB
  'emp_photo' => $emp_photo_filename,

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

if(hasCol($colMap, 'emp_sign_photo')){
  $possibleData['emp_sign_photo'] = "";
}

if(hasCol($colMap, 'emp_created')){
  $possibleData['emp_created'] = date('Y-m-d H:i:s');
}
if(hasCol($colMap, 'sync_last_modified')){
  $possibleData['sync_last_modified'] = date('Y-m-d H:i:s');
}

$cols = [];
$vals = [];
$types = "";

foreach($possibleData as $c=>$val){
  if(hasCol($colMap, $c)){
    $cols[] = $c;
    $vals[] = $val;
    $types .= is_int($val) ? "i" : "s";
  }
}

if(count($cols) === 0){
  if(!empty($emp_photo_filename)){
    @unlink(__DIR__ . '/images/' . $emp_photo_filename);
  }
  $_SESSION['error'] = "No matching columns found to insert. Check tbl_employee schema.";
  header('location: employee.php');
  exit();
}

$colList = "`".implode("`,`",$cols)."`";
$ph = implode(",", array_fill(0, count($cols), "?"));

$sql = "INSERT INTO `$table` ($colList) VALUES ($ph)";
$stmt = $conn->prepare($sql);

if(!$stmt){
  if(!empty($emp_photo_filename)){
    @unlink(__DIR__ . '/images/' . $emp_photo_filename);
  }
  $_SESSION['error'] = "Database error (prepare failed): ".$conn->error;
  header('location: employee.php');
  exit();
}

$bind = [];
$bind[] = $types;
for($i=0;$i<count($vals);$i++){
  $bind[] = &$vals[$i];
}
call_user_func_array([$stmt,'bind_param'], $bind);

if($stmt->execute()){
  $newEmpId = $conn->insert_id; // ✅ get inserted emp_id (safe after INSERT)

  // ✅ AUDIT LOG HERE (after success)
  $fullName = trim(v('emp_first_name').' '.v('emp_middle_name').' '.v('emp_last_name'));
  auditLog(
    $conn,
    'EMPLOYEE',
    'CREATE',
    (string)$newEmpId,
    'Added employee: '.$fullName.' (BIO: '.v('emp_code').')'
  );
  $_SESSION['success'] = "Employee added successfully.";
}else{
  if(!empty($emp_photo_filename)){
    @unlink(__DIR__ . '/images/' . $emp_photo_filename);
  }
  $_SESSION['error'] = "Failed to add employee: ".$stmt->error;
}
$stmt->close();

header('location: employee.php');
exit();
