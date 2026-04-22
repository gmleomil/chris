<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$status = $_POST['status'];
		$examstatus = $_POST['examstatus'];
		$examstart = $_POST['examstart'];
		$examend = $_POST['examend'];
		$examdate = $_POST['examdate'];

		$sql = "UPDATE tbl_period_div SET status = '$status', exam_status = '$examstatus', exam_start = '$examstart', exam_end = '$examend', exam_date = '$examdate' WHERE id = '$id'";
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

	header('location: perioddiv.php');

?>