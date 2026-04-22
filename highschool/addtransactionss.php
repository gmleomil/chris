<?php
	include 'includes/session.php';

	
	if(isset($_POST['check'])){
		$transaction = $_POST['transaction'];
		$datetransaction = $_POST['datetransaction'];
		$schedule = $_POST['schedule'];

		if ($transaction == 'Enrollment') {
			$sqlq = "SELECT COUNT(transaction_date) AS numberStud FROM tbl_transaction WHERE transaction = 'Enrollment' and transaction_date = '$datetransaction' and schedule = 'Morning'";
			$queryq= $conn->query($sqlq);
			$dataq = $queryq->fetch_assoc();

			$sqlq1 = "SELECT COUNT(transaction_date) AS numberStud1 FROM tbl_transaction WHERE transaction = 'Enrollment' and transaction_date = '$datetransaction' and schedule = 'Afternoon'";
			$queryq1= $conn->query($sqlq1);
			$dataq1 = $queryq1->fetch_assoc();

			if ($dataq['numberStud'] > 50) {
				$_SESSION['error'] = 'Morning apointments already exceed on this date the max number of students';
				header('location: soa.php');	
			}

			else if ($dataq1['numberStud1'] > 50) {
				$_SESSION['error'] = 'Afternoon apointments already exceed on this date the max number of students';
				header('location: soa.php');	
			}

			else{
				
					$sql2 = "INSERT INTO tbl_transaction(transaction, transaction_date, schedule) VALUES ('$transaction','$datetransaction','$schedule')";
					$query2= $conn->query($sql2);
					header('location: transaction-print.php');	
				}
			}
	}
	else{
		$_SESSION['error'] = 'An error has occured';
		header('location: soa.php');
	}


?>