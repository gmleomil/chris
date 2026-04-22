<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$link = $_POST['link1'];
		$link2 = $_POST['link2'];
		$link3 = $_POST['link3'];
		$link4 = $_POST['link4'];
		$sql = "UPDATE tbl_class_schedule SET exam_link = '$link', exam_link2 = '$link2', exam_link3 = '$link3', exam_link4 = '$link4' WHERE class_schedule_id = '$id'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Exam Link updated successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}
	mysqli_close($conn);
	header('location: examlink.php');

?>