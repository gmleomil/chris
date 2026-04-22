<?php
include 'includes/session.php';
include 'includes/conn.php';

if(isset($_POST['id']) && isset($_POST['status'])){
    $id = $_POST['id'];
    $status = $_POST['status'];

    $sql = "UPDATE tbl_cashier_status SET cashiering_status = '$status' WHERE cashier_id = '$id'";
    if($conn->query($sql)){
        echo 'success';
    } else {
        echo 'error';
    }
}
?>
