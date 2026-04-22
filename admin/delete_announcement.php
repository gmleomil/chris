<?php
include 'includes/session.php';

if (isset($_POST['id'])) {
    $announcement_id = $_POST['id'];

    $sql = "DELETE FROM tbl_announcements WHERE id = '$announcement_id'";

    if ($conn->query($sql)) {
        $_SESSION['success'] = "Announcement deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting announcement: " . $conn->error;
    }

    header('Location: announcement.php');
    exit();
}
?>
