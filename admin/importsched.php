<?php
include 'includes/session.php';



if(isset($_POST['import'])){
		
		$code = isset($_POST['code']) ? $_POST['code'] : '';
		
		$datepass = date("Y-m-d");
		echo $filename=$_FILES["file"]["tmp_name"];
		$mimes = array('application/vnd.ms-excel','text/plain','text/csv','text/tsv');
		$file = fopen($filename, "r");
		$count = 0;

		 if($_FILES["file"]["size"] > 0)
		 {
		 	if (in_array($_FILES['file']['type'],$mimes)) {
			
				
		  		
		  		fgetcsv($file);
	         	while (($emapData = fgetcsv($file, 100000, ",")) !== FALSE)
	         	{
	         		$sqlc = "SELECT class_schedule_id FROM tbl_class_schedule WHERE class_schedule_id = '$emapData[0]'";
					$queryc = $conn->query($sqlc);
					if ($queryc->num_rows > 0) {
						$sql = "UPDATE tbl_class_schedule SET class_schedule_code= '$emapData[1]',class_schedule_curriculum='$emapData[2]',cssubject_id='$emapData[3]',days_schedule='$emapData[4]',time_start_schedule='$emapData[5]',time_end_schedule='$emapData[6]',class_block_id='$emapData[7]',csroom_id='$emapData[8]',csemp_id='$emapData[9]',population='$emapData[10]',csperiod_id='$emapData[11]',is_active='$emapData[12]',date_created='$emapData[13]',cs_is_petition='$emapData[14]',cs_amount='$emapData[15]',status='$emapData[16]',grades_addedby='$emapData[21]',grades_dateadded='$emapData[22]',subject_load_status='$emapData[23]',class_adviser ='$emapData[24]',passing_grade='$emapData[25]',class_status='$emapData[26]' WHERE class_schedule_id = '$emapData[0]' ";
	         			$result = mysqli_query($conn,$sql);
	         			$count = $count + 1;
						if(! $result )
							{
							echo "<script type=\"text/javascript\">
							alert(\"Error Occured!\");
							window.location = \"subject.php\"
							</script>";
							}		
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