<?php
include 'includes/session.php';

if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    http_response_code(403);
    die('Forbidden');
}

$stuid = $student['s_id_no'];

$mid  = isset($_GET['mid']) ? (int)$_GET['mid'] : 0;
$cid  = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
$pid  = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;
$mode = isset($_GET['mode']) ? strtolower(trim($_GET['mode'])) : 'download';

if ($mid <= 0 || $cid <= 0 || $pid <= 0) {
    http_response_code(400);
    die('Invalid request');
}

if ($mode !== 'view' && $mode !== 'download') {
    $mode = 'download';
}

// 1) Security: student must be enrolled in this class & period
$stmt = $conn->prepare("
    SELECT 1
    FROM tbl_students_grades
    WHERE sg_student_id = ?
      AND sg_class_id = ?
      AND sg_period_id = ?
      AND sg_grade_status = 'Enrolled'
    LIMIT 1
");
$stmt->bind_param("sii", $stuid, $cid, $pid);
$stmt->execute();
$allowed = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$allowed) {
    http_response_code(403);
    die('Unauthorized');
}

// 2) Fetch the material record AND ensure it belongs to this class & period
$stmt = $conn->prepare("
    SELECT materialName, materialLoc
    FROM tbl_material
    WHERE id = ?
      AND class_id = ?
      AND period_id = ?
    LIMIT 1
");
$stmt->bind_param("iii", $mid, $cid, $pid);
$stmt->execute();
$mat = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$mat) {
    http_response_code(404);
    die('Material not found');
}

$materialName = (string)$mat['materialName'];
$loc          = trim((string)$mat['materialLoc']);

if ($loc === '') {
    http_response_code(404);
    die('File not set');
}

// 3) Build physical file path
// Files are located in: portal/college/admin/uploads/materials/...
$adminBase = realpath(__DIR__ . '/admin'); // portal/college/admin
if ($adminBase === false) {
    http_response_code(500);
    die('Server path error');
}

$fullPath = $adminBase . '/' . ltrim($loc, '/');

// Prevent path traversal (extra safety)
$realFullPath = realpath($fullPath);
$allowedRoot  = realpath($adminBase . '/uploads/materials');

if ($realFullPath === false || $allowedRoot === false || strpos($realFullPath, $allowedRoot) !== 0) {
    http_response_code(403);
    die('Invalid file path');
}

if (!is_file($realFullPath)) {
    http_response_code(404);
    die('File missing');
}

// 4) Determine download filename
$basename = basename($realFullPath);
$ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));

// If you prefer the materialName as filename:
$downloadName = $materialName !== '' ? preg_replace('/[^\w\s\-\.\(\)]/u', '', $materialName) : $basename;
$downloadName = trim($downloadName);
if ($downloadName === '') $downloadName = $basename;
if ($ext !== '' && !preg_match('/\.' . preg_quote($ext, '/') . '$/i', $downloadName)) {
    $downloadName .= '.' . $ext;
}

// 5) Content type (basic mapping)
$mimeMap = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'mp4'  => 'video/mp4',
    'zip'  => 'application/zip',
    'rar'  => 'application/vnd.rar',
];
$contentType = $mimeMap[$ext] ?? 'application/octet-stream';

// 6) Stream file
$filesize = filesize($realFullPath);

header('Content-Description: File Transfer');
header('Content-Type: ' . $contentType);
header('Content-Length: ' . $filesize);
header('X-Content-Type-Options: nosniff');

// view = inline, download = attachment
$disposition = ($mode === 'view') ? 'inline' : 'attachment';
header('Content-Disposition: ' . $disposition . '; filename="' . addslashes($downloadName) . '"');

header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

while (ob_get_level()) { ob_end_clean(); }

readfile($realFullPath);
exit();
