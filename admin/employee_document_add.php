<?php
include 'includes/session.php';
include 'includes/audit_log.php';

function back($emp_id){
  header("Location: employee_documents.php?emp_id=".(int)$emp_id);
  exit();
}

if(!isset($_POST['emp_id'], $_POST['doc_type_id'])){
  $_SESSION['error'] = "Missing required fields.";
  header("Location: employee_documents.php");
  exit();
}

$emp_id = (int)$_POST['emp_id'];
$doc_type_id = (int)$_POST['doc_type_id'];

$doc_number  = isset($_POST['doc_number']) ? trim($_POST['doc_number']) : null;
$issue_date  = !empty($_POST['issue_date']) ? $_POST['issue_date'] : null;
$expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

// ----------------------------------------------------
// Fetch employee info (for validation + audit details)
// ----------------------------------------------------
$empName = '';
$stmt = $conn->prepare("
  SELECT emp_id, emp_first_name, emp_middle_name, emp_last_name, emp_code
  FROM tbl_employee
  WHERE emp_id=? AND is_active='Active'
  LIMIT 1
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$empRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$empRow){
  $_SESSION['error'] = "Selected employee is not Active or not found.";
  back($emp_id);
}

$empName = trim(
  ($empRow['emp_first_name'] ?? '').' '.
  ($empRow['emp_middle_name'] ?? '').' '.
  ($empRow['emp_last_name'] ?? '')
);
$empCode = (string)($empRow['emp_code'] ?? '');

// ----------------------------------------------------
// Ensure document type is ACTIVE + get doc type name
// ----------------------------------------------------
$docTypeName = '';
$stmt = $conn->prepare("
  SELECT doc_type_id, doc_type_name
  FROM tbl_document_types
  WHERE doc_type_id=? AND is_active=1
  LIMIT 1
");
$stmt->bind_param("i", $doc_type_id);
$stmt->execute();
$typeRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$typeRow){
  $_SESSION['error'] = "Document type is inactive or not found.";
  back($emp_id);
}

$docTypeName = (string)($typeRow['doc_type_name'] ?? 'Document');

// ---------------- Validate upload ----------------
if(!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK){
  $_SESSION['error'] = "Please upload a valid PDF file.";
  back($emp_id);
}

$f = $_FILES['pdf_file'];
$original = $f['name'];
$tmp = $f['tmp_name'];
$size = (int)$f['size'];

// PDF only checks (extension + MIME)
$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
if($ext !== 'pdf'){
  $_SESSION['error'] = "PDF files only.";
  back($emp_id);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp);
if($mime !== 'application/pdf'){
  $_SESSION['error'] = "Invalid file type. PDF only.";
  back($emp_id);
}

// Optional: limit size (e.g., 10MB)
$maxBytes = 10 * 1024 * 1024;
if($size > $maxBytes){
  $_SESSION['error'] = "File too large. Max 10MB.";
  back($emp_id);
}

// Prepare upload folder
$uploadDir = __DIR__ . '/uploads/employee_docs/';
if(!is_dir($uploadDir)){
  @mkdir($uploadDir, 0755, true);
}
if(!is_dir($uploadDir)){
  $_SESSION['error'] = "Upload directory not found or not writable.";
  back($emp_id);
}

// Generate safe filename
$hash = hash_file('sha256', $tmp);
$storedName = 'EMP'.$emp_id.'_TYPE'.$doc_type_id.'_'.date('Ymd_His').'_'.substr($hash,0,12).'.pdf';
$targetPath = $uploadDir . $storedName;

// Move file
if(!move_uploaded_file($tmp, $targetPath)){
  $_SESSION['error'] = "Failed to save uploaded file.";
  back($emp_id);
}

// Uploaded by = system user account (tbl_user_account.ua_id)
$uploaded_by = isset($user['ua_id'])
  ? (int)$user['ua_id']
  : (isset($_SESSION['admin']) ? (int)$_SESSION['admin'] : 0);

if($uploaded_by <= 0){
  @unlink($targetPath);
  $_SESSION['error'] = "Invalid logged-in user. Please login again.";
  back($emp_id);
}

// Deactivate previous active documents of same type for this employee
$stmt = $conn->prepare("
  UPDATE tbl_employee_documents
  SET is_active = 0
  WHERE emp_id = ?
    AND doc_type_id = ?
    AND is_active = 1
");
$stmt->bind_param("ii", $emp_id, $doc_type_id);
$stmt->execute();
$stmt->close();

// Insert metadata
$stmt = $conn->prepare("
  INSERT INTO tbl_employee_documents
    (emp_id, doc_type_id, doc_number, issue_date, expiry_date,
     file_name, original_name, file_size, file_hash, uploaded_by, is_active)
  VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
");

$stmt->bind_param(
  "iisssssisi",
  $emp_id,
  $doc_type_id,
  $doc_number,
  $issue_date,
  $expiry_date,
  $storedName,
  $original,
  $size,
  $hash,
  $uploaded_by
);

if($stmt->execute()){
  // ✅ AUDIT LOG (success only)
  $desc = "Uploaded {$docTypeName} for employee (emp_id={$emp_id}): {$empName}";
  if($empCode !== '') $desc .= " (BIO: {$empCode})";
  if(!empty($doc_number)) $desc .= " | Doc No: {$doc_number}";
  if(!empty($issue_date)) $desc .= " | Issue: {$issue_date}";
  if(!empty($expiry_date)) $desc .= " | Expiry: {$expiry_date}";
  $desc .= " | File: {$storedName}";

  auditLog($conn, 'EMPLOYEE_DOCUMENTS', 'UPLOAD', (string)$emp_id, $desc);

  $_SESSION['success'] = "Document uploaded successfully.";
} else {
  @unlink($targetPath);
  $_SESSION['error'] = "Database error while saving document.";
}
$stmt->close();

back($emp_id);