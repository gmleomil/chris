<?php
include 'includes/session.php';

if(!isset($_POST['doc_type_id'], $_POST['doc_type_name'])){
  $_SESSION['error'] = 'Missing required fields.';
  header('Location: document_types.php');
  exit();
}

$id = (int)$_POST['doc_type_id'];
$name = trim($_POST['doc_type_name']);
$desc = isset($_POST['doc_type_desc']) ? trim($_POST['doc_type_desc']) : '';

if($id <= 0 || $name === ''){
  $_SESSION['error'] = 'Invalid request.';
  header('Location: document_types.php');
  exit();
}

$stmt = $conn->prepare("UPDATE tbl_document_types SET doc_type_name=?, doc_type_desc=? WHERE doc_type_id=?");
$stmt->bind_param("ssi", $name, $desc, $id);

if($stmt->execute()){
  $_SESSION['success'] = 'Document type updated successfully.';
}else{
  if($conn->errno == 1062){
    $_SESSION['error'] = 'Document type name already exists.';
  }else{
    $_SESSION['error'] = 'Error updating document type.';
  }
}
$stmt->close();

header('Location: document_types.php');
exit();
