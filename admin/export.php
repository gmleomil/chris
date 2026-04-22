<?php
include 'includes/session.php';
if(isset($_POST['export'])){

	$classcode = isset($_POST['code']) ? $_POST['code'] : '';
	$period = 5;
    date_default_timezone_set('Asia/Manila');
    $datenow = date("Y-m-d");
   
	

	$query = "SELECT g.sg_class_id, g.sg_student_id, g.sg_yearlevel, c.course_code ,g.sg_period_id, g.sg_prelim ,g.sg_midterm,g.sg_semi,g.sg_final,g.sg_average, CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS employee, cs.class_schedule_code, s.subject_code FROM tbl_students_grades g, tbl_employee e, tbl_class_schedule cs, tbl_subject s, tbl_course c WHERE g.sg_period_id = '$classcode' AND cs.class_schedule_id = g.sg_class_id AND cs.csemp_id = e.emp_id AND cs.cssubject_id = s.subject_id AND g.sg_course_id = c.course_id ORDER BY g.sg_class_id";
	$result = mysqli_query($conn,$query);

	if($result->num_rows > 0){ 
    $delimiter = ","; 
    $filename = "grades_" . $datenow .".csv"; 
     
    // Create a file pointer 
    $f = fopen('php://memory', 'w'); 
     
    // Set column headers 
    $fields = array('class_schedule_id', 'student_id', 'course','yearlevel','period_id', 'prelim','midterm', 'semi', 'finals', 'average' ,'employee', 'section','subject'); 
    fputcsv($f, $fields, $delimiter); 
     
    // Output each row of the data, format line as csv and write to file pointer 
    while($row = $result->fetch_assoc()){ 
        $lineData = array($row['sg_class_id'], $row['sg_student_id'], $row['course_code'], $row['sg_yearlevel'], $row['sg_period_id'], $row['sg_prelim'], $row['sg_midterm'], $row['sg_semi'], $row['sg_final'], $row['sg_average'], $row['employee'], $row['class_schedule_code'], $row['subject_code']); 
        fputcsv($f, $lineData, $delimiter); 
    } 
     
    // Move back to beginning of file 
    fseek($f, 0); 
     
    // Set headers to download file rather than displayed 
    header('Content-Type: text/csv'); 
    header('Content-Disposition: attachment; filename="' . $filename . '";'); 
     
    //output all remaining data on a file pointer 
    fpassthru($f); 
} 
exit; 
		


    }
    ?>
</body>
</html>
