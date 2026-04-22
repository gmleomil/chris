<?php
	session_start();
	include 'includes/conn.php';

	if(isset($_POST['login'])){
		$username = $_POST['username'];
		$password = $_POST['password'];

		$sql = "SELECT * FROM tbl_user_account WHERE ua_user_name = '$username'";
		$query = $conn->query($sql);

		if($query->num_rows < 1){
			$_SESSION['error'] = 'Cannot find account with the username';
		}
		else{
			$row = $query->fetch_assoc();
			if($password == $row['ua_password']){
				if ($row['ua_account_type'] == 'Cashier') {
					$_SESSION['admin'] = $row['ua_id'];
					$_SESSION['account_type'] = 'Cashier';
				}
				elseif ($row['ua_account_type'] == 'Ticket') {
					$_SESSION['admin'] = $row['ua_id'];
					$_SESSION['account_type'] = 'Ticket';
				}
				else{
					$_SESSION['admin'] = $row['ua_id'];
					$_SESSION['account_type'] = 'Department';
				}
				
			}
			else{
				$_SESSION['error'] = 'Incorrect password';
			}
		}
		
	}
	else{
		$_SESSION['error'] = 'Input admin credentials first';
	}

	header('location: index.php');

?>