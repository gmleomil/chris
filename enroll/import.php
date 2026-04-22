<?php
include 'includes/session.php';



if(isset($_POST['import'])){
		
		$classcode = isset($_POST['code']) ? $_POST['code'] : '';
		$periodid = 23;
		$period = $_GET['id'];
		$datepass = date("Y-m-d");
		echo $filename=$_FILES["file"]["tmp_name"];
		$mimes = array('application/vnd.ms-excel','text/plain','text/csv','text/tsv');

		$sql = "SELECT * FROM tbl_inv_grades WHERE class_schedule_id = '$classcode' AND period = '$period'";
		$query = $conn->query($sql);

		 if($_FILES["file"]["size"] > 0)
		 {
		 	if (in_array($_FILES['file']['type'],$mimes)) {
			
				if ($query->num_rows > 0) {
					fclose($file);
					$_SESSION['error'] = "Class Schedule Already Exist!";
			 		//close of connection
					mysqli_close($conn); 
					header('location: substudent.php?id='.$classcode.'&did='.$period.'');
				}
				else{
		  		$file = fopen($filename, "r");
		  		fgetcsv($file);
	         	while (($emapData = fgetcsv($file, 10000, ",")) !== FALSE)
	         	{

	          	//It wiil insert a row to our subject table from our csv file`
	          	 $sql = "INSERT into tbl_inv_grades (`class_schedule_id`, `student_id`, `period_id`, `grades`,`period`,`datepass`) 
	            	values('$classcode','$emapData[0]','$periodid','$emapData[5]','$period','$datepass')";
	         //we are using mysql_query function. it returns a resource on true else False on error
	          		$result = mysqli_query( $conn, $sql );
					if(! $result )
					{
					echo "<script type=\"text/javascript\">
							alert(\"Error Occured!\");
							window.location = \"subject.php\"
						</script>";
				
					}

	         	}
	         	fclose($file);
	         //throws a message if data successfully imported to mysql database from excel file

	         	$_SESSION['success'] = "Imported successfully! ";
			 //close of connection
				mysqli_close($conn); 
				header('location: substudent.php?id='.$classcode.'&did='.$period.'');
				}
			}

				else{
					fclose($file);
					$_SESSION['error'] = "Invalid File Type!";
			 		//close of connection
					mysqli_close($conn); 
					header('location: substudent.php?id='.$classcode.'&did='.$period.'');
				}

		 	}
		}	 
?>		 