<?php
include 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $announcement_id = $_POST['id'];
    $announcement_title = $_POST['announcement_title'];
    $announcement_date = $_POST['announcement_date'];
    $announcement_content = $_POST['announcement_content'];

    $sql = "UPDATE tbl_announcements SET title = '$announcement_title', date = '$announcement_date', content = '$announcement_content' WHERE id = '$announcement_id'";

    if ($conn->query($sql)) {
        $_SESSION['success'] = "Announcement updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating announcement: " . $conn->error;
    }

    header('Location: announcement.php');
    exit();
}
?>
