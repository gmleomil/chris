<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$payment = $_POST['payment'];
		

		$sql = "UPDATE tickets SET paid = '$payment' WHERE msuid = '$id'";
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

	header('location: tickets.php');

?>