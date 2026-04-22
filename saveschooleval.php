<?php
	include 'includes/session.php';


	$stuid = $_SESSION['student'];
	if(isset($_POST['button_id'])){
		$schooleval=$_POST['button_id'];
		
		$sql3 = "UPDATE tbl_student SET school_eval = 1 WHERE s_id_no = '$stuid'";
		$query3= $conn->query($sql3);
		header('location: https://forms.gle/vR442Pv1C5jhs43G6');

		
	}
		
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: schoolevaluation.php');
	}


?>