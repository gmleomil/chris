<?php
include 'includes/session.php';
if(isset($_POST['export'])){

	$classcode = isset($_POST['code']) ? $_POST['code'] : '';
	$period = 5;
    date_default_timezone_set('Asia/Manila');
    $datenow = date("Y-m-d");
   
	

	$query = "SELECT g.class_id, g.student_id, ss.s_yr_lvl, c.course_code ,g.period_id, g.revise_grades, CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS employee, cs.class_schedule_code, s.subject_code FROM tbl_revisegrades g, tbl_employee e, tbl_class_schedule cs, tbl_subject s, tbl_course c, tbl_student ss WHERE g.period_id = '$classcode' AND g.student_id = ss.s_id_no AND cs.class_schedule_id = g.class_id AND cs.csemp_id = e.emp_id AND cs.cssubject_id = s.subject_id AND g.revise_grades != '' AND g.revise_grades != '0' AND g.status != '1' AND ss.s_course_id = c.course_id ORDER BY g.class_id;";
	$result = mysqli_query($conn,$query);

	if($result->num_rows > 0){ 
    $delimiter = ","; 
    $filename = "Revisedgrades_" . $datenow .".csv"; 
     
    // Create a file pointer 
    $f = fopen('php://memory', 'w'); 
     
    // Set column headers 
    $fields = array('class_schedule_id', 'student_id', 'course','yearlevel','period_id', 'revise' ,'employee', 'section','subject'); 
    fputcsv($f, $fields, $delimiter); 
     
    // Output each row of the data, format line as csv and write to file pointer 
    while($row = $result->fetch_assoc()){
        $cid = $row['class_id'];
        $sid = $row['student_id'];
        $query1 = "UPDATE tbl_revisegrades SET status= 1 WHERE student_id = '$sid' AND class_id= '$cid';";
        $result1 = mysqli_query($conn,$query1); 
        $lineData = array($row['class_id'], $row['student_id'], $row['course_code'], $row['s_yr_lvl'], $row['period_id'], $row['revise_grades'], $row['employee'], $row['class_schedule_code'], $row['subject_code']); 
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
