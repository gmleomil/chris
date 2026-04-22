<?php
	include 'includes/session.php';

	$sgid = $_GET['id'];
	$stuid = $_SESSION['student'];
	if(isset($_POST['button_id'])){
		$schooleval=$_POST['button_id'];
		
		$sqlc = "SELECT id FROM tbl_period_div WHERE status = 1 ORDER BY id DESC LIMIT 1;";
        $queryc = $conn->query($sqlc);
        $studentc = $queryc->fetch_assoc();
        $currentdiv = $studentc['id'];

        $sqls = "SELECT permit_no FROM tbl_permit WHERE div_id = '$currentdiv' ORDER BY permit_no DESC LIMIT 1;";
        $querys = $conn->query($sqls);
        $students = $querys->fetch_assoc();

        $permitno = $students['permit_no'] + 1;

        $sql4 = "INSERT INTO tbl_permit(student_id, permit_no, div_id) VALUES ('$stuid','$permitno','$currentdiv')";
		$query4= $conn->query($sql4);

		$sql3 = "UPDATE tbl_student SET eval_id = 1 WHERE s_id_no = '$stuid'";
		$query3= $conn->query($sql3);
		header('location: permit.php?did='.$currentdiv.'');

		
	}
		
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: permitopen.php');
	}


?>