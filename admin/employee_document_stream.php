<?php
include 'includes/session.php';

$doc_id = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
if($doc_id <= 0){
  http_response_code(404);
  exit("Not found");
}

$stmt = $conn->prepare("SELECT file_name FROM tbl_employee_documents WHERE doc_id=? LIMIT 1");
$stmt->bind_param("i", $doc_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  http_response_code(404);
  exit("Not found");
}

$file = __DIR__ . '/uploads/employee_docs/' . $row['file_name'];
if(!is_file($file)){
  http_response_code(404);
  exit("File missing");
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="document.pdf"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
exit();
