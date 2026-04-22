<?php
include 'includes/session.php';
if(isset($_POST['export'])){

    $classcode = isset($_POST['code']) ? $_POST['code'] : '';
    $p_id = $_POST['periodid'];

    $sql1 = "SELECT cs.class_schedule_code, s.subject_code FROM tbl_class_schedule cs , tbl_subject s WHERE cs.cssubject_id = s.subject_id AND cs.class_schedule_id = '$classcode'";
    $query1= $conn->query($sql1);
    $data1 = $query1->fetch_assoc();

    $query = "SELECT t1.sg_student_id 'ID', CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS 'Name',t5.course_code as 'Course', t1.sg_yearlevel as 'Year Level', t1.sg_average as AVERAGE FROM tbl_students_grades t1 JOIN tbl_class_schedule t3 ON t1.sg_class_id = t3.class_schedule_id AND t3.csperiod_id = t1.sg_period_id JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no JOIN tbl_course t5 ON t1.sg_course_id = t5.course_id WHERE t1.sg_class_id = '$classcode' and t1.sg_period_id = '$p_id' and t1.sg_grade_status = 'Enrolled' order by t4.s_ln";
    $result = mysqli_query($conn,$query);

    if($result->num_rows > 0){ 
    $delimiter = ","; 
    $filename = $data1['class_schedule_code'] ." - ". $data1['subject_code'] .".csv"; 
     
    // Create a file pointer 
    $f = fopen('php://memory', 'w'); 
     
    // Set column headers 
    $fields = array('ID', 'Name', 'Course', 'Year Level', 'Grades', 'Revised Grades'); 
    fputcsv($f, $fields, $delimiter); 
     
    // Output each row of the data, format line as csv and write to file pointer 
    while($row = $result->fetch_assoc()){ 
        $lineData = array($row['ID'], $row['Name'], $row['Course'], $row['Year Level'], $row['AVERAGE']); 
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
