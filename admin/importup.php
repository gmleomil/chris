<?php
include 'includes/session.php';



if(isset($_POST['import'])){
		
		$code = isset($_POST['code']) ? $_POST['code'] : '';
		
		$datepass = date("Y-m-d");
		echo $filename=$_FILES["file"]["tmp_name"];
		$mimes = array('application/vnd.ms-excel','text/plain','text/csv','text/tsv');
		$file = fopen($filename, "r");
		

		 if($_FILES["file"]["size"] > 0)
		 {
		 	if (in_array($_FILES['file']['type'],$mimes)) {
			
				
		  		
		  		fgetcsv($file);
	         	while (($emapData = fgetcsv($file, 100000, ",")) !== FALSE)
	         	{
	          	//It wiil insert a row to our subject table from our csv file`
	          	 $sql = "UPDATE tbl_students_grades SET sg_average ='$emapData[11]', sg_grade = '$emapData[6]' WHERE sg_id = '$emapData[0]' ";
	         //we are using mysql_query function. it returns a resource on true else False on error
	          		$result = mysqli_query($conn,$sql );
                $count = $count + 1;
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

	         $_SESSION['success'] = "Imported successfully! Number of rows affected: ".$count;
			 //close of connection
				mysqli_close($conn); 
				header('location: dlgrade.php?category='.$code.'');	
				
			}

				else{
					fclose($file);
					$_SESSION['error'] = "Invalid File Type!";
			 		//close of connection
					mysqli_close($conn); 
					header('location: dlgrade.php?category='.$code.'');	
				}

		 	}
		}	 
?>		 