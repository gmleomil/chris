<?php
// /hris/employee_photo.php
// Serves employee photo stored as BLOB in tbl_employee.emp_photo

// IMPORTANT: do not echo/print anything before headers
ini_set('display_errors', '0');

include __DIR__ . '/includes/conn.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Clean any output buffers (prevents broken images from warnings/whitespace)
while (ob_get_level()) { ob_end_clean(); }

$emp_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Default image (make sure this exists)
$defaultPath = __DIR__ . '/admin/images/profile.jpg';

function serveDefault($defaultPath){
  if (is_file($defaultPath)) {
    header("Content-Type: image/jpeg");
    header("Cache-Control: private, max-age=86400");
    readfile($defaultPath);
  } else {
    header("HTTP/1.1 404 Not Found");
  }
  exit();
}

if ($emp_id <= 0) {
  serveDefault($defaultPath);
}

// Get blob from DB
$stmt = $conn->prepare("SELECT emp_photo FROM tbl_employee WHERE emp_id=? LIMIT 1");
if(!$stmt){
  serveDefault($defaultPath);
}

$stmt->bind_param("i", $emp_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

$blob = $row['emp_photo'] ?? null;

// If empty or too small, use default
if (empty($blob) || strlen($blob) < 100) {
  serveDefault($defaultPath);
}

// Detect mime
$mime = 'image/jpeg';
if (function_exists('finfo_open')) {
  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  if ($finfo) {
    $detected = finfo_buffer($finfo, $blob);
    finfo_close($finfo);
    if ($detected && strpos($detected, 'image/') === 0) {
      $mime = $detected;
    }
  }
}

header("Content-Type: ".$mime);
header("Content-Length: ".strlen($blob));
header("Cache-Control: private, max-age=86400");

echo $blob;
exit();