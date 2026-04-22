<?php
	include 'includes/conn.php';
	session_start();

	if(isset($_SESSION['student'])){
		$sql = "SELECT * FROM tbl_student WHERE s_id_no = '".$_SESSION['student']."'";
		$query = $conn->query($sql);
		$student = $query->fetch_assoc();
	}

?>