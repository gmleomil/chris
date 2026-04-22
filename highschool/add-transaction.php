<?php
	include 'includes/session.php';

	
	if(isset($_POST['check'])){
		$transaction = $_POST['transaction'];
		$datetransaction = $_POST['datetransaction'];
		$schedule = $_POST['schedule'];
		$name = $_POST['name'];

		$time1 = rand(8,11);
		$time2 = rand(12,15);

			$sqlq = "SELECT COUNT(transaction_date) AS numberStud FROM tbl_transaction WHERE transaction_date = '$datetransaction' and schedule = 'Morning'";
			$queryq= $conn->query($sqlq);
			$dataq = $queryq->fetch_assoc();

			$sqlq1 = "SELECT COUNT(transaction_date) AS numberStud1 FROM tbl_transaction WHERE transaction_date = '$datetransaction' and schedule = 'Afternoon'";
			$queryq1= $conn->query($sqlq1);
			$dataq1 = $queryq1->fetch_assoc();

			if ($schedule == 'Morning') {
				if ($dataq['numberStud'] > 100) {
				$_SESSION['error'] = 'Morning apointments are not available';
				header('location: soa.php');
				}
				else{

				$sql2 = "INSERT INTO tbl_transaction(transaction, transaction_date, transaction_time, schedule, name) VALUES ('$transaction','$datetransaction','$time1','$schedule','$name')";
				$query2= $conn->query($sql2);
				header('location: transaction-print.php');
			}
			}
			else if ($schedule == 'Afternoon') {
				if ($dataq1['numberStud1'] > 100) {
				$_SESSION['error'] = 'Afternoon apointments are not available';
				header('location: soa.php');
				}
				else{
				$sql2 = "INSERT INTO tbl_transaction(transaction, transaction_date, transaction_time, schedule, name) VALUES ('$transaction','$datetransaction','$time2','$schedule','$name')";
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