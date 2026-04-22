<?php
	include 'includes/session.php';

	$stuid = $_SESSION['student'];
	if(isset($_POST['check'])){
		
		$transaction = $_POST['transaction'];
		$datetransaction = $_POST['datetransaction'];
		$schedule = $_POST['schedule'];

		if ($transaction == 'Enrollment') {
			$sqlq = "SELECT COUNT(student_id) AS numberStud FROM tbl_transaction WHERE transaction = 'Enrollment' and transaction_date = '$datetransaction' and schedule = 'Morning'";
			$queryq= $conn->query($sqlq);
			$dataq = $queryq->fetch_assoc();

			$sqlq1 = "SELECT COUNT(student_id) AS numberStud1 FROM tbl_transaction WHERE transaction = 'Enrollment' and transaction_date = '$datetransaction' and schedule = 'Afternoon'";
			$queryq1= $conn->query($sqlq1);
			$dataq1 = $queryq1->fetch_assoc();

			if ($dataq['numberStud'] > 125) {
				$_SESSION['error'] = 'Morning apointments already exceed on this date the max number of students';
				header('location: transaction.php');	
			}

			else if ($dataq1['numberStud1'] > 125) {
				$_SESSION['error'] = 'Afternoon apointments already exceed on this date the max number of students';
				header('location: transaction.php');	
			}

			else{
				$sql1 = "SELECT * FROM tbl_transaction WHERE student_id = '$stuid' and transaction_date = '$datetransaction'";
				$query1= $conn->query($sql1);
				$data1 = $query1->fetch_assoc();
				if($query1->num_rows > 0){
					$_SESSION['error'] = 'Your appointment was already recorded';
					header('location: transaction.php');
					}
				else{
					$sql2 = "INSERT INTO tbl_transaction(student_id, transaction, transaction_date, schedule) VALUES ('$stuid', '$transaction','$datetransaction','$schedule')";
					$query2= $conn->query($sql2);
					header('location: transaction-print.php');
					}
				}
			}
		else{
			$sql1 = "SELECT * FROM tbl_transaction WHERE student_id = '$stuid' and transaction_date = '$datetransaction'";
			$query1= $conn->query($sql1);
			$data1 = $query1->fetch_assoc();
			if($query1->num_rows > 0){
				$_SESSION['error'] = 'Your appointment was already recorded';
				header('location: transaction.php');
			}
			else{
				$sql2 = "INSERT INTO tbl_transaction(student_id, transaction, transaction_date, schedule) VALUES ('$stuid', '$transaction','$datetransaction','$schedule')";
				$query2= $conn->query($sql2);
				header('location: transaction-print.php');
				}

		}
		

	}
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: transaction.php');
	}


?>