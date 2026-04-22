<?php
include 'includes/session.php';

if(!isset($_POST['doc_type_id'], $_POST['to_state'])){
  $_SESSION['error'] = 'Invalid request.';
  header('Location: document_types.php');
  exit();
}

$id = (int)$_POST['doc_type_id'];
$to = (int)$_POST['to_state'];
$to = ($to === 1) ? 1 : 0;

if($id <= 0){
  $_SESSION['error'] = 'Invalid document type.';
  header('Location: document_types.php');
  exit();
}

$stmt = $conn->prepare("UPDATE tbl_document_types SET is_active=? WHERE doc_type_id=?");
$stmt->bind_param("ii", $to, $id);

if($stmt->execute()){
  $_SESSION['success'] = $to ? 'Document type activated.' : 'Document type deactivated.';
}else{
  $_SESSION['error'] = 'Error updating status.';
}
$stmt->close();

header('Location: document_types.php');
exit();
