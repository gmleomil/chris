<?php
	include 'includes/session.php';

	if(isset($_POST['submit'])){
		$uid = $user['emp_id'];
		$password1 = $_POST['password1'];
		$password2 = $_POST['password2'];
		$password3 = $_POST['password3'];

		$sql1 = "SELECT * FROM tbl_employee WHERE emp_id = '$uid'";
		$query1 = $conn->query($sql1);
		$row = $query1->fetch_assoc();

		if ($password1 != $password2) {
			$_SESSION['error'] = 'Password is not verified';
		}
		elseif ($password3 != $row['password']) {
			$_SESSION['error'] = 'Wrong Current Password';
		}
		else{
			$sql = "UPDATE tbl_employee SET password = '$password1' WHERE emp_id = '$uid'";
			if($conn->query($sql)){
				$_SESSION['success'] = 'Password updated successfully';
			}
			else{
				$_SESSION['error'] = $conn->error;
		}
	}
}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}


	header('location:changepass.php');

?>