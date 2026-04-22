<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$ornumber = $_POST['ornumber'];
		
		$sql = "UPDATE tbl_remittance SET status = 9, ornumber = '$ornumber' WHERE id = '$id'";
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

	header('location: pendingremittance.php');

?>