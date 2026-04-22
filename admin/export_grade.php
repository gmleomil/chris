<?php
include 'includes/session.php';

if (isset($_POST['export'])) {

    $classcode = isset($_POST['code']) ? $_POST['code'] : '';
    $p_id = $_POST['periodid'];

    // Fetch class and subject info for filename
    $sql1 = "SELECT cs.class_schedule_code, s.subject_code 
             FROM tbl_class_schedule cs 
             JOIN tbl_subject s ON cs.cssubject_id = s.subject_id 
             WHERE cs.class_schedule_id = ?";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param('i', $classcode);
    $stmt1->execute();
    $data1 = $stmt1->get_result()->fetch_assoc();

    // Main query to get all student grades
    $query = "SELECT 
                    t1.sg_student_id AS ID, 
                    CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS Name,
                    t5.course_code AS Course, 
                    t1.sg_yearlevel AS `Year Level`, 
                    t1.sg_grade_prelim AS PRELIM, 
                    t1.sg_grade_midterm AS MIDTERM, 
                    t1.sg_grade_semi AS SEMI, 
                    t1.sg_grade_final AS FINAL, 
                    t1.sg_grade_avg AS AVERAGE
              FROM tbl_students_grades t1
              JOIN tbl_class_schedule t3 ON t1.sg_class_id = t3.class_schedule_id 
                                         AND t3.csperiod_id = t1.sg_period_id
              JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no
              JOIN tbl_course t5 ON t1.sg_course_id = t5.course_id
              WHERE t1.sg_class_id = ? 
                AND t1.sg_period_id = ? 
                AND t1.sg_grade_status = 'Enrolled'
              ORDER BY t4.s_ln";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $classcode, $p_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $delimiter = ",";
        $filename = $data1['class_schedule_code'] . " - " . $data1['subject_code'] . ".csv";

        // Create file pointer in memory
        $f = fopen('php://memory', 'w');

        // CSV header columns (including grade columns for re-import)
        $fields = array('Student ID', 'Name', 'Course', 'Year Level', 'PRELIM', 'MIDTERM', 'SEMI', 'FINAL', 'AVERAGE');
        fputcsv($f, $fields, $delimiter);

        // Add data rows
        while ($row = $result->fetch_assoc()) {
            $lineData = array(
                $row['ID'],
                $row['Name'],
                $row['Course'],
                $row['Year Level'],
                $row['PRELIM'],
                $row['MIDTERM'],
                $row['SEMI'],
                $row['FINAL'],
                $row['AVERAGE']
            );
            fputcsv($f, $lineData, $delimiter);
        }

        // Move pointer to start of file
        fseek($f, 0);

        // Output headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '";');

        // Output file
        fpassthru($f);
    } else {
        $_SESSION['error'] = 'No grade records found for this class.';
        header('Location: grades.php');
    }

    exit;
}
?>
