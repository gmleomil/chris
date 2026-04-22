<?php
include 'includes/session.php';



if(isset($_POST['save'])){

	
	$status = $_POST['status'];
	$fourthstatus = $_POST['fourthstatus'];

	$sql = "UPDATE tbl_upload_grades_status SET upload_status = '$status' WHERE upload_id = 1";

	$sql1 = "UPDATE tbl_upload_grades_status SET upload_status = '$fourthstatus' WHERE upload_id = 2";
		if($conn->query($sql) && $conn->query($sql1)){
			$_SESSION['success'] = 'Updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
else{
		$_SESSION['error'] = 'Select item to delete first';
	}

	header('location: dlgrade.php');	
?>		 