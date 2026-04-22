<?php
include 'includes/session.php';

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: index.php");
  exit();
}

$emp_id = (int)$_SESSION['emp_id'];
$doc_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($doc_id <= 0){
  $_SESSION['error'] = "Invalid document.";
  header("Location: employee_documents.php");
  exit();
}

// Fetch doc record (must belong to employee)
$stmt = $conn->prepare("
  SELECT doc_id, emp_id, file_name, original_name, file_size
  FROM tbl_employee_documents
  WHERE doc_id=? AND emp_id=? AND is_active=1
  LIMIT 1
");
if(!$stmt){
  $_SESSION['error'] = "Server error.";
  header("Location: employee_documents.php");
  exit();
}
$stmt->bind_param("ii", $doc_id, $emp_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){
  $_SESSION['error'] = "Document not found or access denied.";
  header("Location: employee_documents.php");
  exit();
}

$fileName = (string)$row['file_name'];
$origName = (string)($row['original_name'] ?: $row['file_name']);

// Upload folder (relative to /hris/)
$baseDir = realpath(__DIR__ . '/admin/uploads/employee_docs');
if($baseDir === false){
  $_SESSION['error'] = "Upload folder missing.";
  header("Location: employee_documents.php");
  exit();
}

$filePath = $baseDir . DIRECTORY_SEPARATOR . $fileName;

// Make sure the resolved file stays inside the base folder
$realFile = realpath($filePath);
if($realFile === false || strpos($realFile, $baseDir) !== 0){
  $_SESSION['error'] = "File not found.";
  header("Location: employee_documents.php");
  exit();
}

if(!is_file($realFile)){
  $_SESSION['error'] = "File not found.";
  header("Location: employee_documents.php");
  exit();
}

// Detect mime type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = $finfo ? finfo_file($finfo, $realFile) : 'application/octet-stream';
if($finfo) finfo_close($finfo);

// Decide inline vs download (PDF/images inline; others download)
$inlineMimes = [
  'application/pdf',
  'image/png',
  'image/jpeg',
  'image/gif',
  'image/webp'
];
$disposition = in_array($mime, $inlineMimes, true) ? 'inline' : 'attachment';

// Output headers
header('Content-Description: File Transfer');
header('Content-Type: '.$mime);
header('Content-Disposition: '.$disposition.'; filename="'.basename($origName).'"');
header('Content-Length: '.filesize($realFile));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($realFile);
exit();
