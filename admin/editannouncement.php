<?php
include 'includes/session.php';

if (isset($_POST['update'])) {
    date_default_timezone_set("Asia/Manila");

    $id = intval($_POST['id']);
    $class_id = intval($_POST['class_id']);
    $period_id = intval($_POST['period_id']);
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (!empty($title) && !empty($content)) {
        // Secure update statement
        $stmt = $conn->prepare("UPDATE tbl_class_announcements SET title = ?, content = ? WHERE id = ?");
        $stmt->bind_param("ssi", $title, $content, $id);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Announcement updated successfully.";
        } else {
            $_SESSION['error'] = "Database error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $_SESSION['error'] = "Please fill in both the title and content fields.";
    }
} else {
    $_SESSION['error'] = "Invalid request. Please use the form to update announcements.";
}

$conn->close();
header("Location: submaterial.php?id={$class_id}&pid={$period_id}");
exit();
?>
