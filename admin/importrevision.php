<?php
include 'includes/session.php';



if(isset($_POST['import'])){
		
		$classcode = isset($_POST['code']) ? $_POST['code'] : '';
		$periodid = $_POST['periodid'];
		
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


	         		 $sqlCheck = "SELECT * FROM tbl_revisegrades 
                             WHERE student_id = '$emapData[0]' AND class_id = '$classcode' AND period_id = '$periodid'";
                	$resultCheck = $conn->query($sqlCheck);

                	if ($resultCheck->num_rows > 0) {
                    // Update the existing record
                    $sqlUpdate = "UPDATE tbl_revisegrades SET revise_grades = '$emapData[5]', status = 0 
                                  WHERE student_id = '$emapData[0]' AND class_id = '$classcode' AND period_id = '$periodid'";
                    $resultUpdate = $conn->query($sqlUpdate);

                    if (!$resultUpdate) {
                        echo "<script type=\"text/javascript\">
                                alert(\"Error updating data in tbl_inv_grades!\");
                                window.location = \"subject.php\";
                              </script>";
                        exit;
                    }
                }

                else{

	         		if ($emapData[5] == '') {
	         			continue;
	         		}

	          	//It wiil insert a row to our subject table from our csv file`
	          	 $sql = "INSERT INTO tbl_revisegrades (student_id, class_id, period_id, revise_grades) VALUES ('$emapData[0]', '$classcode','$periodid', '$emapData[5]');";
	         //we are using mysql_query function. it returns a resource on true else False on error
	          		$result = mysqli_query($conn,$sql );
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

	         	$_SESSION['success'] = "Imported successfully! ";
			 //close of connection
				mysqli_close($conn); 
				header('location: subrevision.php?id='.$classcode.'&pid='.$periodid.'');	
				
			}

				else{
					fclose($file);
					$_SESSION['error'] = "Invalid File Type!";
			 		//close of connection
					mysqli_close($conn); 
					header('location: subrevision.php?id='.$classcode.'&pid='.$periodid.'');	
				}

		 	}
		 
		}	 
?>		 