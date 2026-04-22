<?php
include 'includes/session.php';

if(!isset($_POST['doc_id'], $_POST['to_state'], $_POST['emp_id'])){
  $_SESSION['error'] = "Invalid request.";
  header("Location: employee_documents.php");
  exit();
}

$doc_id = (int)$_POST['doc_id'];
$emp_id = (int)$_POST['emp_id'];
$to = ((int)$_POST['to_state'] === 1) ? 1 : 0;

if($doc_id <= 0){
  $_SESSION['error'] = "Invalid document.";
  header("Location: employee_documents.php?emp_id=".$emp_id);
  exit();
}

$stmt = $conn->prepare("UPDATE tbl_employee_documents SET is_active=? WHERE doc_id=?");
$stmt->bind_param("ii", $to, $doc_id);

if($stmt->execute()){
  $_SESSION['success'] = $to ? "Document activated." : "Document deactivated.";
} else {
  $_SESSION['error'] = "Failed to update document status.";
}
$stmt->close();

header("Location: employee_documents.php?emp_id=".$emp_id);
exit();
