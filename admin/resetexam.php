<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$cid = $_GET['cid'];
		$pid = $_GET['pid'];
		$sql = "DELETE FROM tbl_student_timer WHERE student_id = '$id' AND class_id = '$cid' AND div_id = '$pid'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Exam reset successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	header('location: studentexam.php?id='.$cid.'&pid='.$pid.'');

?>