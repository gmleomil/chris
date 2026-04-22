<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$link = $_POST['glink'];
		$mlink = $_POST['mlink'];
		
		$sql = "UPDATE tbl_class_schedule SET googleclassroom = '$link',  messenger = '$mlink' WHERE class_schedule_id = '$id'";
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

	header('location: googleclass.php');

?>