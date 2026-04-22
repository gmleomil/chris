<?php
  include 'includes/session.php';
  if(isset($_POST['save_announcement'])){
    $announcement_code = $_POST['announcement_code'];
    $announcement_title = $_POST['announcement_title'];
    $announcement_description = $_POST['announcement_description'];
    $created_by = $_POST['created_by'];


    $sql = "INSERT INTO tbl_announcement (ann_code, ann_title, ann_desc, date_created, created_by) 
            VALUES ('$announcement_code', '$announcement_title', '$announcement_description', NOW(),'$created_by')";
    if($conn->query($sql)){
      $_SESSION['success'] = 'Announcement added successfully';
    } else {
      $_SESSION['error'] = 'Something went wrong. Please try again';
    }
    header('location: employeenotification.php');
  }
?>
