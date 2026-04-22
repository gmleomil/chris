<?php
include 'includes/session.php';

if (isset($_POST['import'])) {

    $code = isset($_POST['code']) ? $_POST['code'] : '';

    $datepass = date("Y-m-d");
    echo $filename = $_FILES["file"]["tmp_name"];
    $mimes = array('application/vnd.ms-excel', 'text/plain', 'text/csv', 'text/tsv');
    $file = fopen($filename, "r");
    $count = 0;

    if ($_FILES["file"]["size"] > 0) {
        if (in_array($_FILES['file']['type'], $mimes)) {

            // Skip the header row
            fgetcsv($file);
            
            while (($emapData = fgetcsv($file, 100000, ",")) !== FALSE) {
                // Sanitize input data
                $s_id_no = mysqli_real_escape_string($conn, $emapData[0]);
                $s_fn = mysqli_real_escape_string($conn, $emapData[1]);
                $s_ln = mysqli_real_escape_string($conn, $emapData[2]);
                $s_mn = mysqli_real_escape_string($conn, $emapData[3]);
                $s_course_id = mysqli_real_escape_string($conn, $emapData[4]);
                $s_yr_lvl = mysqli_real_escape_string($conn, $emapData[5]);
                $s_scholarship = mysqli_real_escape_string($conn, $emapData[6]);
                $s_notes = mysqli_real_escape_string($conn, $emapData[7]);

                $sqlc = "SELECT s_id_no FROM tbl_student WHERE s_id_no = '$s_id_no'";
                $queryc = $conn->query($sqlc);
                if ($queryc->num_rows > 0) {
                    $sql = "UPDATE tbl_student 
                            SET s_yr_lvl = '$s_yr_lvl', 
                                s_fn = '$s_fn', 
                                s_ln = '$s_ln', 
                                s_mn = '$s_mn', 
                                s_course_id = '$s_course_id', 
                                s_scholarship = '$s_scholarship',
                                s_notes = '$s_notes' 
                            WHERE s_id_no = '$s_id_no'";
                    $result = mysqli_query($conn, $sql);
                    $count = $count + 1;
                    
                    if (!$result) {
                        echo "<script type=\"text/javascript\">
                        alert(\"Error Occured!\");
                        window.location = \"subject.php\"
                        </script>";
                    }
                }
            }

            fclose($file);

            $_SESSION['success'] = "Imported successfully! Number of rows affected: " . $count;
            mysqli_close($conn);
            header('location: dlgrade.php?category=' . $code . '');

        } else {
            fclose($file);
            $_SESSION['error'] = "Invalid File Type!";
            mysqli_close($conn);
            header('location: dlgrade.php?category=' . $code . '');
        }
    }
}
?>
