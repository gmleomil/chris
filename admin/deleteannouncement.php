<?php
include 'includes/session.php';

if (isset($_GET['id']) && isset($_GET['cid']) && isset($_GET['pid'])) {
    $id = intval($_GET['id']);
    $class_id = intval($_GET['cid']);
    $period_id = intval($_GET['pid']);

    // Delete announcement safely
    $stmt = $conn->prepare("DELETE FROM tbl_class_announcements WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['success'] = "Announcement deleted successfully.";
        } else {
            $_SESSION['error'] = "No announcement found with the specified ID.";
        }
    } else {
        $_SESSION['error'] = "Failed to delete announcement: " . $stmt->error;
    }

    $stmt->close();
} else {
    $_SESSION['error'] = "Invalid request. Missing required parameters.";
}

$conn->close();
header("Location: submaterial.php?id={$class_id}&pid={$period_id}");
exit();
?>
