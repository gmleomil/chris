<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$password = $_POST['password1'];
		$confirm = $_POST['confirm'];

		if ($confirm != 'catdog') {
			$_SESSION['error'] = 'Password is not verified';
		}else{
			$hpass = password_hash($password, PASSWORD_DEFAULT);
			$sql = "UPDATE tbl_student SET stud_pass = '$hpass' WHERE s_id_no = '$id'";
			$sql1 = "UPDATE tbl_student SET pass_status = 0 WHERE s_id_no = '$id'";
			$quer2 = $conn->query($sql1);
			if($conn->query($sql)){

				$_SESSION['success'] = 'Password updated successfully!';
			}
			else{

				$_SESSION['error'] = $conn->error;
			}
		}


		
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: enrollstudents.php');

?>