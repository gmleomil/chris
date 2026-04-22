<?php
include 'includes/session.php';
include 'includes/request_audit_log.php';

date_default_timezone_set('Asia/Manila');

function back(){
  header("Location: employee_documents.php");
  exit();
}

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  $_SESSION['error'] = "Invalid request.";
  back();
}

$emp_id = (int)$_SESSION['emp_id'];

// Validate inputs
$doc_type_id = (int)($_POST['doc_type_id'] ?? 0);
$doc_number  = trim($_POST['doc_number'] ?? '');
$issue_date  = !empty($_POST['issue_date']) ? trim($_POST['issue_date']) : null;
$expiry_date = !empty($_POST['expiry_date']) ? trim($_POST['expiry_date']) : null;
$remarks     = trim($_POST['employee_remarks'] ?? '');

if($doc_type_id <= 0){
  $_SESSION['error'] = "Please select document type.";
  back();
}

if($issue_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $issue_date)){
  $_SESSION['error'] = "Invalid issue date.";
  back();
}

if($expiry_date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry_date)){
  $_SESSION['error'] = "Invalid expiry date.";
  back();
}

if($issue_date !== null && $expiry_date !== null && $expiry_date < $issue_date){
  $_SESSION['error'] = "Expiry date cannot be earlier than issue date.";
  back();
}

// Get employee info
$stmt = $conn->prepare("
  SELECT emp_id, emp_code, emp_first_name, emp_last_name
  FROM tbl_employee
  WHERE emp_id=? AND is_active='Active'
  LIMIT 1
");
if(!$stmt){
  $_SESSION['error'] = "Server error: failed to load employee.";
  back();
}
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$emp){
  $_SESSION['error'] = "Employee not found.";
  back();
}

$emp_code = (int)($emp['emp_code'] ?? 0);
$emp_name = trim(($emp['emp_first_name'] ?? '').' '.($emp['emp_last_name'] ?? ''));

// Validate document type
$stmt = $conn->prepare("
  SELECT doc_type_id, doc_type_name
  FROM tbl_document_types
  WHERE doc_type_id=? AND is_active=1
  LIMIT 1
");
if(!$stmt){
  $_SESSION['error'] = "Server error: failed to load document type.";
  back();
}
$stmt->bind_param("i", $doc_type_id);
$stmt->execute();
$type = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$type){
  $_SESSION['error'] = "Invalid or inactive document type.";
  back();
}

$docTypeName = trim((string)($type['doc_type_name'] ?? 'Document'));

// Validate request table exists
$checkReqTbl = $conn->query("SHOW TABLES LIKE 'tbl_employee_document_requests'");
if(!$checkReqTbl || $checkReqTbl->num_rows === 0){
  $_SESSION['error'] = "Document request table is not yet created.";
  back();
}

// Validate file
if(!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK){
  $_SESSION['error'] = "Please upload a valid PDF file.";
  back();
}

$f = $_FILES['pdf_file'];
$tmp = $f['tmp_name'];
$original = trim((string)$f['name']);
$size = (int)$f['size'];

if($original === ''){
  $_SESSION['error'] = "Invalid file name.";
  back();
}

$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
if($ext !== 'pdf'){
  $_SESSION['error'] = "PDF files only.";
  back();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp);
if($mime !== 'application/pdf'){
  $_SESSION['error'] = "Invalid file type. PDF only.";
  back();
}

$maxBytes = 10 * 1024 * 1024;
if($size > $maxBytes){
  $_SESSION['error'] = "File too large. Max 10MB.";
  back();
}

// Correct folder: hris/admin/uploads/employee_docs_requests/
$uploadDir = __DIR__ . '/admin/uploads/employee_docs_requests/';

if(!is_dir($uploadDir)){
  if(!mkdir($uploadDir, 0755, true)){
    $_SESSION['error'] = "Failed to create upload directory.";
    back();
  }
}

if(!is_dir($uploadDir)){
  $_SESSION['error'] = "Upload directory not found.";
  back();
}

if(!is_writable($uploadDir)){
  $_SESSION['error'] = "Upload directory is not writable.";
  back();
}

// Generate stored filename
$hash = hash_file('sha256', $tmp);
if($hash === false || $hash === ''){
  $_SESSION['error'] = "Failed to hash uploaded file.";
  back();
}

$storedName = 'REQ_EMP'.$emp_id.'_TYPE'.$doc_type_id.'_'.date('Ymd_His').'_'.substr($hash, 0, 12).'.pdf';
$target = $uploadDir . $storedName;

// Move file
if(!move_uploaded_file($tmp, $target)){
  $_SESSION['error'] = "Failed to save uploaded file.";
  back();
}

// Insert request
$stmt = $conn->prepare("
  INSERT INTO tbl_employee_document_requests
    (emp_id, emp_code, doc_type_id, doc_number, issue_date, expiry_date,
     file_name, original_name, file_size, file_hash,
     employee_remarks, request_status, requested_at)
  VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NOW())
");
if(!$stmt){
  @unlink($target);
  $_SESSION['error'] = "Server error: failed to prepare request save.";
  back();
}

$stmt->bind_param(
  "iiisssssiss",
  $emp_id,
  $emp_code,
  $doc_type_id,
  $doc_number,
  $issue_date,
  $expiry_date,
  $storedName,
  $original,
  $size,
  $hash,
  $remarks
);

if(!$stmt->execute()){
  @unlink($target);
  $_SESSION['error'] = "Database error while saving request.";
  $stmt->close();
  back();
}

$req_id = (int)$stmt->insert_id;
$stmt->close();

// Audit log
write_request_audit_log($conn, [
  'module_name'          => 'Employee Document Request',
  'request_type'         => 'DOCUMENT_UPLOAD',
  'request_id'           => $req_id,
  'emp_id'               => $emp_id,
  'emp_code'             => $emp_code,
  'actor_type'           => 'EMPLOYEE',
  'actor_id'             => $emp_id,
  'actor_name'           => ($emp_name !== '' ? $emp_name : ('Employee #'.$emp_id)),
  'action_taken'         => 'SUBMITTED',
  'action_details'       => "Submitted {$docTypeName}".($doc_number !== '' ? " | Doc No: {$doc_number}" : ''),
  'request_submitted_at' => date('Y-m-d H:i:s')
]);

$_SESSION['success'] = "Document submitted for approval.";
back();
?>