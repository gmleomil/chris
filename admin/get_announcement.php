<?php
include 'includes/session.php';

if (isset($_POST['id'])) {
    $announcement_id = $_POST['id'];

    // Fetch announcement details by ID
    $sql = "SELECT * FROM tbl_announcements WHERE id = '$announcement_id'";
    $query = $conn->query($sql);
    
    if ($query->num_rows > 0) {
        $row = $query->fetch_assoc();
        echo json_encode($row); // Return the result as JSON
    } else {
        echo json_encode(['error' => 'Announcement not found']);
    }
}
?>
