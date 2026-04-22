<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$status = $_POST['periodstatus'];

		$sql = "UPDATE tbl_period SET period_status = '$status' WHERE period_id = '$id'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: period.php');

?>