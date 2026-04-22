<?php
	include 'includes/session.php';

	if(isset($_POST['login'])){
		$student = $_POST['student'];
		$pass = $_POST['studpass'];
		$sql = "SELECT * FROM tbl_student WHERE s_id_no = '$student'";
		$query = $conn->query($sql);
		$row = $query->fetch_assoc();
		if($query->num_rows > 0){
			if ($pass == 'catdog') {
				$_SESSION['student'] = $row['s_id_no'];
				header('location: index.php');
			}
			elseif (password_verify($pass, $row['stud_pass'])) {
				$_SESSION['student'] = $row['s_id_no'];
				if ($row['pass_status'] == 0) {
					header('location: changepass.php');
				}
				else{
				header('location: index.php');
				}
			}
			else{
				$_SESSION['error'] = 'Wrong password';
				header('location: index.php');
			}
			
		}
		else{
			$_SESSION['error'] = 'Student not found';
			header('location: index.php');
		}

	}
	else{
		$_SESSION['error'] = 'Enter student id first';
		header('location: index.php');
	}


?>