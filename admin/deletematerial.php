<?php
include 'includes/session.php';

if (isset($_GET['id']) && isset($_GET['cid']) && isset($_GET['pid'])) {
    $id = intval($_GET['id']);
    $class_id = intval($_GET['cid']);
    $p_id = intval($_GET['pid']);

    
    $stmt = $conn->prepare("SELECT materialLoc FROM tbl_material WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $file = $result->fetch_assoc();
    $stmt->close();

    if ($file && !empty($file['materialLoc'])) {
        $filePath = $file['materialLoc'];

        if (file_exists($filePath)) {
            if (!unlink($filePath)) {
                $_SESSION['error'] = 'Failed to delete file from server. Check permissions.';
            }
        }
    }

    // Step 2: Delete the record from the database
    $del = $conn->prepare("DELETE FROM tbl_material WHERE id = ?");
    $del->bind_param("i", $id);

    if ($del->execute()) {
        $_SESSION['success'] = 'Material deleted successfully.';
    } else {
        $_SESSION['error'] = 'Failed to delete material from database.';
    }

    $del->close();

} else {
    $_SESSION['error'] = 'Invalid request parameters.';
}

$conn->close();
header("Location: submaterial.php?id=$class_id&pid=$p_id");
exit();
?>
