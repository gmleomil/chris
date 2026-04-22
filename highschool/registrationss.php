<?php
	include 'includes/session.php';


	$stuid = $_SESSION['student'];
	if(isset($_POST['save'])){
		$checkbox1=$_POST['check'];
		foreach ($checkbox1 as $chk) {
		$sql2 = "INSERT INTO tbl_enrollment_sub(student_id, class_schedule_id) VALUES ('$stuid', '$chk')";
		$query2= $conn->query($sql2);
		}

		$sql3 = "UPDATE tbl_student SET enrollment_stat = 1 WHERE s_id_no = '$stuid'";
		$query3= $conn->query($sql3);
		$_SESSION['success'] = 'Subjects Added';
		header('location: registration.php?category=0');

		
	}
		
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: registration.php?category=0');
	}


?>