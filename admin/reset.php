<?php
include 'includes/session.php';



if(isset($_POST['reset'])){

	$classcode = isset($_POST['code']) ? $_POST['code'] : '';
	$periodid = $_POST['periodid'];;
	$period = $_POST['period'];

	$sql = "DELETE FROM tbl_inv_grades WHERE class_schedule_id = '$classcode' AND period = '$period'";
		if($conn->query($sql)){
			$_SESSION['success'] = 'Grades reset successfully';
		}
		else{
			$_SESSION['error'] = $conn->error;
		}

	}
else{
		$_SESSION['error'] = 'Select item to delete first';
	}

	header('location: substudent.php?id='.$classcode.'&pid='.$periodid.'');	
?>		 