<?php
include 'includes/session.php';

if(isset($_POST['import'])){
    // Get the code from the POST request
    $code = isset($_POST['code']) ? $_POST['code'] : '';
    
    // Get the current date
    $datepass = date("Y-m-d");

    // File upload details
    $filename = $_FILES["file"]["tmp_name"];
    $mimes = array('application/vnd.ms-excel','text/plain','text/csv','text/tsv');
    
    // Open the CSV file for reading
    $file = fopen($filename, "r");
    $count = 0;

    // Check if file size is greater than 0
    if($_FILES["file"]["size"] > 0){
        if (in_array($_FILES['file']['type'], $mimes)) {
            
            // Skip the header row in CSV (if any)
            fgetcsv($file);
            
            // Array to hold IDs from the uploaded CSV for later use
            $uploadedCsvIds = [];
            
            // Loop through each row of the CSV file
            while (($emapData = fgetcsv($file, 100000, ",")) !== FALSE) {
                // Assuming the ID is in the first column (adjust this index based on your CSV structure)
                $id = $emapData[0]; // Adjust index based on your CSV structure
                
                // Add the ID from CSV to the array
                $uploadedCsvIds[] = $id;
            }
            
            fclose($file);
            
            // Now, delete records from Table 2 that have period_id = 210 and are not in the uploaded CSV
            if (count($uploadedCsvIds) > 0) {
                $uploadedCsvIdsStr = implode(",", $uploadedCsvIds); // Convert array to a comma-separated string
                
                // Perform deletion only if there are valid IDs in the CSV
                $deleteSql = "DELETE FROM tbl_students_grades WHERE sg_period_id = '$code' AND sg_id NOT IN ($uploadedCsvIdsStr)";
                if (mysqli_query($conn, $deleteSql)) {
                    $count = mysqli_affected_rows($conn);
                } else {
                    $_SESSION['error'] = "Error deleting records from Table 2.";
                }
            }

            // Set success message with the number of affected rows
            $_SESSION['success'] = "Deleted successfully! Number of rows affected: " . $count;
        } else {
            // Invalid file type
            fclose($file);
            $_SESSION['error'] = "Invalid File Type!";
        }
    }
    
    // Close the connection
    mysqli_close($conn);
    
    // Redirect back to the page with the code parameter
    header('location: dlgrade.php?category=' . $code);
}
?>
