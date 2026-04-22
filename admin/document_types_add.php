<?php
include 'includes/session.php';

if(!isset($_POST['doc_type_name'])){
  $_SESSION['error'] = 'Missing document type name.';
  header('Location: document_types.php');
  exit();
}

$name = trim($_POST['doc_type_name']);
$desc = isset($_POST['doc_type_desc']) ? trim($_POST['doc_type_desc']) : '';

if($name === ''){
  $_SESSION['error'] = 'Document type name is required.';
  header('Location: document_types.php');
  exit();
}

$stmt = $conn->prepare("INSERT INTO tbl_document_types (doc_type_name, doc_type_desc, is_active, is_system)
                        VALUES (?, ?, 1, 0)");
$stmt->bind_param("ss", $name, $desc);

if($stmt->execute()){
  $_SESSION['success'] = 'Document type added successfully.';
}else{
  // handle duplicate name
  if($conn->errno == 1062){
    $_SESSION['error'] = 'Document type name already exists.';
  }else{
    $_SESSION['error'] = 'Error adding document type.';
  }
}
$stmt->close();

header('Location: document_types.php');
exit();
