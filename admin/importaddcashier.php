<?php
include 'includes/session.php';

if (isset($_POST['import'])) {
    $code = isset($_POST['code']) ? $_POST['code'] : '';
    $datepass = date("Y-m-d");

    $filename = $_FILES["file"]["tmp_name"];
    echo $filename;

    $mimes = array('application/vnd.ms-excel', 'text/plain', 'text/csv', 'text/tsv');
    $file = fopen($filename, "r");
    $countInserted = 0;

    // Get the last inserted ID from the table
    $sqls = "SELECT csh_id FROM tbl_cashiering ORDER BY csh_id DESC LIMIT 1;";
    $querys = $conn->query($sqls);
    $rows = mysqli_fetch_assoc($querys);
    $lastid = $rows['csh_id'];

    // Check if the file is valid
    if ($_FILES["file"]["size"] > 0) {
        if (in_array($_FILES['file']['type'], $mimes)) {
            fgetcsv($file); // Skip the header row

            // Loop through the file and read the data
            while (($emapData = fgetcsv($file, 1000000, ",")) !== FALSE) {
                // Sanitize inputs to avoid issues with single quotes (') in data
                $csh_id = mysqli_real_escape_string($conn, $emapData[0]);
                $csh_ornumber = mysqli_real_escape_string($conn, $emapData[1]);
                $csh_period_id = mysqli_real_escape_string($conn, $emapData[2]);
                $csh_stud_id = mysqli_real_escape_string($conn, $emapData[3]);
                $csh_total_amount = mysqli_real_escape_string($conn, $emapData[4]);
                $csh_amount_received = mysqli_real_escape_string($conn, $emapData[5]);
                $csh_amount_change = mysqli_real_escape_string($conn, $emapData[6]);
                $amount_balance = mysqli_real_escape_string($conn, $emapData[7]);
                $csh_type = mysqli_real_escape_string($conn, $emapData[8]);
                $csh_date = mysqli_real_escape_string($conn, $emapData[9]);
                $csh_notes = mysqli_real_escape_string($conn, $emapData[10]);
                $csh_cashier_id = mysqli_real_escape_string($conn, $emapData[11]);
                $csh_status = mysqli_real_escape_string($conn, $emapData[12]);
                $csh_running_balance = mysqli_real_escape_string($conn, $emapData[13]);

                // Only insert rows with csh_id greater than the last inserted ID
                if ($csh_id > $lastid) {
                    $sql = "INSERT INTO tbl_cashiering (csh_id, csh_ornumber, csh_period_id, csh_stud_id, csh_total_amount, csh_amount_received, csh_amount_change, amount_balance, csh_type, csh_date, csh_notes, csh_cashier_id, csh_status, csh_running_balance)
                            VALUES ('$csh_id', '$csh_ornumber', '$csh_period_id', '$csh_stud_id', '$csh_total_amount', '$csh_amount_received', '$csh_amount_change', '$amount_balance', '$csh_type', '$csh_date', '$csh_notes', '$csh_cashier_id', '$csh_status', '$csh_running_balance')";

                    $result = mysqli_query($conn, $sql);
                    if ($result) {
                        $countInserted++;
                    } else {
                        echo "<script type=\"text/javascript\">
                                alert(\"Error Occurred while inserting row with ID: $csh_id\");
                                window.location = \"subject.php\";
                            </script>";
                        exit(); // Exit if there is an error
                    }
                }
            }

            fclose($file);

            // Success message
            $_SESSION['success'] = "Imported successfully! Number of rows affected: " . $countInserted;
            mysqli_close($conn);
            header('location: updatepage.php?category=' . $code);
        } else {
            // Invalid file type error
            fclose($file);
            $_SESSION['error'] = "Invalid File Type!";
            mysqli_close($conn);
            header('location: updatepage.php?category=' . $code);
        }
    }
}
?>
