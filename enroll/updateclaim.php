<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$ornumber = $_POST['ornumber'];
		$date = date("Y-m-d");
		
		$sql = "UPDATE tbl_remittance SET status = 10, ornumber = '$ornumber', date = '$date' WHERE id = '$id'";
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

	header('location: toclaim.php');

?>