<?php
include 'includes/session.php';

if (isset($_POST['save'])) {
    $sid = $_GET['sid'];
    $classid = $_POST['classid'];
    $grade1 = $_POST['grade1'];
    $periodid = $_POST['periodid'];
    $divid = $_POST['divid'];

    if (!ctype_digit($grade1) || (int)$grade1 < 0 || (int)$grade1 > 100) {
        $_SESSION['error'] = 'Grade must be a whole number between 0 and 100.';
    } else {
        $sql = "UPDATE tbl_grade_submissions 
                SET sg_grade = '$grade1' 
                WHERE submission_id = '$sid'";
        if ($conn->query($sql)) {
            $_SESSION['success'] = 'Student grade updated successfully';
        } else {
            $_SESSION['error'] = $conn->error;
        }
    }
} else {
    $_SESSION['error'] = 'Fill up edit form first';
}

header('location: substudent.php?id=' . $classid . '&pid=' . $periodid . '&did=' . $divid);
?>
