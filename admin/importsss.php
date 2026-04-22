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
	         		$sqlc = "SELECT * FROM tbl_students_grades WHERE sg_id = '$emapData[0]'";
					$queryc = $conn->query($sqlc);
					if ($queryc->num_rows > 0) {
						$sql = "UPDATE tbl_students_grades SET sg_student_id='$emapData[1]',sg_course_id='$emapData[2]',sg_period_id='$emapData[3]',sg_class_id='$emapData[4]',sg_subject_id='$emapData[5]',sg_grade='$emapData[6]',sg_average = '$emapData[11]',sg_credits='$emapData[12]',sg_school_id='$emapData[13]',sg_sequence='$emapData[14]',sg_yearlevel='$emapData[15]',sg_grade_status='$emapData[16]',sg_grade_remarks='$emapData[17]',sg_grade_addedby='$emapData[18]',sg_grade_dateadded='$emapData[19]',sg_grade_visibility='$emapData[20]',sg_prev_grade='$emapData[21]',sg_prev_grade_addedby='$emapData[22]',sg_prev_grade_dateadded='$emapData[23]' WHERE sg_id = '$emapData[0]' ";
	         			$result = mysqli_query($conn,$sql);
	         			$count = $count + 1;
						if(! $result )
							{
							echo "<script type=\"text/javascript\">
							alert(\"Error Occured!\");
							window.location = \"subject.php\"
							</script>";
							}		
					} else{
						$sql = "INSERT INTO tbl_students_grades(sg_id, sg_student_id, sg_course_id, sg_period_id, sg_class_id, sg_subject_id, sg_grade, sg_credits, sg_school_id, sg_sequence, sg_yearlevel, sg_grade_status, sg_grade_remarks, sg_grade_addedby, sg_grade_dateadded, sg_grade_visibility, sg_prev_grade, sg_prev_grade_addedby, sg_prev_grade_dateadded) VALUES ('$emapData[0]','$emapData[1]','$emapData[2]','$emapData[3]','$emapData[4]','$emapData[5]','$emapData[6]','$emapData[12]','$emapData[13]','$emapData[14]','$emapData[15]','$emapData[16]','$emapData[17]','$emapData[18]','$emapData[19]','$emapData[20]','$emapData[21]','$emapData[22]','$emapData[23]')";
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