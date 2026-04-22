<?php
	include 'includes/session.php';

	$sgid = $_GET['id'];
	$stuid = $_SESSION['student'];
	if(isset($_POST['button_id'])){
		$schooleval=$_POST['button_id'];

		$sql5 = "SELECT evaluation_link from tbl_class_schedule, tbl_employee e, tbl_students_grades where tbl_class_schedule.csemp_id = e.emp_id and tbl_class_schedule.class_schedule_id = tbl_students_grades.sg_class_id and tbl_class_schedule.csperiod_id = tbl_students_grades.sg_period_id and tbl_students_grades.sg_id = '$sgid';";
         $query5 = $conn->query($sql5);
         $student5 = $query5->fetch_assoc();
		
		$sql3 = "UPDATE tbl_students_grades SET is_eval = 1 WHERE sg_id = '$sgid'";
		$query3= $conn->query($sql3);
		header('location: '.$student5['evaluation_link'].'');

		
	}
		
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: evaluation.php');
	}


?>