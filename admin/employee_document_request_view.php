<?php
include 'includes/session.php';

function abort_view($msg='File not found.'){
    http_response_code(404);
    echo $msg;
    exit();
}

if(!isset($_GET['req_id'])){
    abort_view('Missing request ID.');
}

$req_id = (int)$_GET['req_id'];
if($req_id <= 0){
    abort_view('Invalid request ID.');
}

$stmt = $conn->prepare("
    SELECT file_name, original_name
    FROM tbl_employee_document_requests
    WHERE req_id = ?
    LIMIT 1
");
if(!$stmt){
    abort_view('Query error.');
}

$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){
    abort_view('Request not found.');
}

$file_name = trim((string)($row['file_name'] ?? ''));
$original  = trim((string)($row['original_name'] ?? 'document.pdf'));

if($file_name === ''){
    abort_view('No file found.');
}

$baseDir = __DIR__ . '/uploads/employee_docs_requests/';
$filePath = $baseDir . $file_name;

if(!is_dir($baseDir)){
    abort_view('Base upload folder not found.');
}

if(!file_exists($filePath)){
    abort_view('Stored file not found.');
}

$realBase = realpath($baseDir);
$realFile = realpath($filePath);

if($realBase === false || $realFile === false){
    abort_view('Stored file not found.');
}

if(strpos($realFile, $realBase) !== 0){
    abort_view('Invalid file path.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($original) . '"');
header('Content-Length: ' . filesize($realFile));
header('X-Content-Type-Options: nosniff');

readfile($realFile);
exit();
?>