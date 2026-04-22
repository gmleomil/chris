<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$cid = $_GET['cid'];
		$did = $_GET['did'];
		$grade = $_POST['grade'];
		$sql = "UPDATE tbl_inv_grades SET grades = '$grade' WHERE student_id = '$id' and class_schedule_id = '$cid' and period = '$did'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Student grade updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: substudent.php?id='.$cid.'&did='.$did.'');

?>