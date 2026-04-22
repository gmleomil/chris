<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$yearlevel = $_POST['yearlevel'];
		$scholarship = $_POST['scholarship'];
		$promi = $_POST['promi'];
		$course = $_POST['course'];

		$sql = "UPDATE tbl_student SET s_yr_lvl = '$yearlevel', s_scholarship = '$scholarship', promi_status = '$promi', s_course_id = '$course' WHERE s_id_no = '$id'";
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

	header('location: enrollstudents.php');

?>