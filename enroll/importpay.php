<?php
include 'includes/session.php';



if(isset($_POST['import'])){
		
		
		$datepass = date("Y-m-d");
		echo $filename=$_FILES["file"]["tmp_name"];
		$mimes = array('application/vnd.ms-excel','text/plain','text/csv','text/tsv');
		$file = fopen($filename, "r");
		

		 if($_FILES["file"]["size"] > 0)
		 {
		 	if (in_array($_FILES['file']['type'],$mimes)) {
			
				
		  		
		  		fgetcsv($file);
	         	while (($emapData = fgetcsv($file, 10000, ",")) !== FALSE)
	         	{

	          	//It wiil insert a row to our subject table from our csv file`
	          	 $sql = "INSERT INTO tickets (msuid,paid,status,first_name,last_name) VALUES ('$emapData[0]','$emapData[1]','$emapData[2]','$emapData[3]','$emapData[4]')";
	         //we are using mysql_query function. it returns a resource on true else False on error
	          		$result = mysqli_query($conn,$sql);
					if(! $result )
					{
					echo "<script type=\"text/javascript\">
							alert(\"Error Occured!\");
							window.location = \"tickets.php\"
						</script>";
				
					}

	         	}
	         	fclose($file);
	         //throws a message if data successfully imported to mysql database from excel file

	         	$_SESSION['success'] = "Imported successfully! ";
			 //close of connection
				mysqli_close($conn); 
				header('location: tickets.php');	
				
			}

				else{
					fclose($file);
					$_SESSION['error'] = "Invalid File Type!";
			 		//close of connection
					mysqli_close($conn); 
					header('location: tickets.php');	
				}

		 	}
		}	 
?>		 