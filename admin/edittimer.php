<?php
	include 'includes/session.php';

	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$did = $_POST['examdiv'];
		$hour = $_POST['hour'];
		$minute = $_POST['minute'];
		
		$totalseconds = ($hour * 3600) + ($minute * 60); 

		if ($did == 1) {
			$sql = "UPDATE tbl_class_schedule SET timer = '$totalseconds' WHERE class_schedule_id = '$id'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Exam Timer updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
			}
		}
		else if ($did == 2){
			$sql = "UPDATE tbl_class_schedule SET timer2 = '$totalseconds' WHERE class_schedule_id = '$id'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Exam Timer updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
			}
		}
		else if($did == 3){
			$sql = "UPDATE tbl_class_schedule SET timer3 = '$totalseconds' WHERE class_schedule_id = '$id'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Exam Timer updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
			}
		}
		else{
			$sql = "UPDATE tbl_class_schedule SET timer4 = '$totalseconds' WHERE class_schedule_id = '$id'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Exam Timer updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
			}
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}
	mysqli_close($conn);
	header('location: examlink.php');

?>