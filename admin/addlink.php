<?php
  include 'includes/session.php';

  if(isset($_POST['add'])){
    $classcode = $_POST['code'];
    $periodid = $_POST['periodid'];
    $link = $_POST['link'];
    
    $sql = "UPDATE tbl_class_schedule SET messenger = '$link' WHERE class_schedule_id = '$classcode'";
    if($conn->query($sql)){
      $_SESSION['success'] = 'Link updated successfully';
    }
    else{
      $_SESSION['error'] = $conn->error;
    }
  }
  else{
    $_SESSION['error'] = 'Fill up edit form first';
  }

  header('location: submaterial.php?id=' . $classcode . '&pid=' . $periodid . '');

?>