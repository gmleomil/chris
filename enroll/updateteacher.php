<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$eval = $_POST['eval_link'];
		$email = $_POST['email'];
		

		$sql = "UPDATE tbl_employee SET evaluation_link = '$eval', email = '$email' WHERE emp_id = '$id'";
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

	header('location: teachers.php');

?>