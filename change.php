<?php
	include 'includes/session.php';

	if(isset($_POST['submit'])){
		$sid = $student['s_id_no'];
		$password1 = $_POST['password1'];
		$password2 = $_POST['password2'];
		$password3 = $_POST['password3'];

		$sql1 = "SELECT * FROM tbl_student WHERE s_id_no = '$sid'";
		$query1 = $conn->query($sql1);
		$row = $query1->fetch_assoc();

		if ($password1 != $password2) {
			$_SESSION['error'] = 'Password is not verified';
			header('location:changepass.php');
		}
		elseif (password_verify($password3, $row['stud_pass'])) {
			$hpass = password_hash($password1, PASSWORD_DEFAULT);
			$sql = "UPDATE tbl_student SET stud_pass = '$hpass' WHERE s_id_no = '$sid'";
			$sql1 = "UPDATE tbl_student SET pass_status = 1 WHERE s_id_no = '$sid'";
			$quer2 = $conn->query($sql1);
			if($conn->query($sql)){

				$_SESSION['success'] = 'Password updated successfully!';
				header('location:index.php');
			}
			else{

				$_SESSION['error'] = $conn->error;
				header('location:index.php');
			}
		}
		else{
				$_SESSION['error'] = 'Wrong old password!';
				header('location:changepass.php');
		
	}
}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
		header('location:index.php');
	}


?>