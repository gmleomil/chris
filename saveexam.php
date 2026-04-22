<?php
	include 'includes/session.php';

	$stuid = $student['s_id_no'];
	if(isset($_POST['save'])){
		$id = $_GET['id'];
		$cid = $_GET['cid'];
		$time = 0;
		
		$sql2 = "SELECT timer, timer2,timer3,timer4 FROM tbl_class_schedule WHERE class_schedule_id = '$cid'";
		$query2= $conn->query($sql2);
		$row2 = $query2->fetch_assoc();

		if ($id == 1) {
			$time = $row2['timer'];
		}
		else if($id == 2){
			$time = $row2['timer2'];
		}
		else if($id == 3){
			$time = $row2['timer3'];
		}else {
			$time = $row2['timer4'];
		}
		

		$sql1 = "INSERT INTO tbl_student_timer(student_id, class_id, div_id, timer) VALUES ('$stuid','$cid','$id','$time')";
		$query1= $conn->query($sql1);

	header('location: exam.php?id='.$id.'&cid='.$cid.'');
}
?>