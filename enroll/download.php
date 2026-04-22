<?php
if (isset($_GET['file'])) {
    $file = urldecode($_GET['file']);

    // Ensure the file exists
    if (file_exists($file)) {
        // Get the file type
        $fileType = mime_content_type($file);
        $fileName = basename($file);

        // Force download
        header("Content-Type: " . $fileType);
        header("Content-Disposition: attachment; filename=\"$fileName\"");
        header("Content-Length: " . filesize($file));

        // Read the file and output it
        readfile($file);
        exit();
    } else {
        die("Error: File not found.");
    }
} else {
    die("Error: No file specified.");
}
?>
