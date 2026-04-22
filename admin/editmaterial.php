<?php
include 'includes/session.php';

if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $class_id = intval($_POST['class_id']);
    $p_id = intval($_POST['period_id']);
    $newName = trim($_POST['materialName']);
    $oldFile = trim($_POST['old_file']);
    $dateUpdated = date("Y-m-d H:i:s");

    $newFilePath = $oldFile; // Default to old file if not replaced

    // 🔹 If a new file is uploaded
    if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] == 0) {
        $fileTmp = $_FILES['new_file']['tmp_name'];
        $fileName = basename($_FILES['new_file']['name']);
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $fileSize = $_FILES['new_file']['size'];

        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'png', 'mp4'];
        $maxSize = 20 * 1024 * 1024; // 20MB

        if (in_array($fileExt, $allowedExt) && $fileSize <= $maxSize) {
            // Fetch subject folder name for correct storage
            $sql_subject = "
                SELECT s.subject_code AS subj_code, s.subject_description AS subj_desc
                FROM tbl_class_schedule cs
                JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
                WHERE cs.class_schedule_id = '$class_id'
                LIMIT 1
            ";
            $res = $conn->query($sql_subject);
            $subj = $res->fetch_assoc();
            $subjectCode = $subj ? $subj['subj_code'] : 'Subject';
            $subjectDesc = $subj ? $subj['subj_desc'] : 'Material';
            $folderName = preg_replace('/[^\w\s-]/', '', $subjectCode . ' - ' . $subjectDesc);
            $folderName = str_replace(' ', '_', $folderName);
            $uploadDir = 'uploads/materials/' . $folderName . '/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            // Create new filename
            $safeName = preg_replace('/[^\w\s-]/', '', $newName);
            $safeName = str_replace(' ', '_', $safeName);
            $newFileName = $safeName . '-' . date('Ymd_His') . '.' . $fileExt;
            $newFilePath = $uploadDir . $newFileName;

            // Upload the new file
            if (move_uploaded_file($fileTmp, $newFilePath)) {
                // Delete old file if exists
                if (!empty($oldFile) && file_exists($oldFile)) {
                    unlink($oldFile);
                }
            } else {
                $_SESSION['error'] = 'Failed to upload new file.';
                header("Location: submaterial.php?id=$class_id&pid=$p_id");
                exit();
            }
        } else {
            $_SESSION['error'] = 'Invalid file type or file too large.';
            header("Location: submaterial.php?id=$class_id&pid=$p_id");
            exit();
        }
    }

    // 🔹 Update record in database
    $stmt = $conn->prepare("UPDATE tbl_material SET materialName = ?, materialLoc = ?, dateposted = ? WHERE id = ?");
    $stmt->bind_param("sssi", $newName, $newFilePath, $dateUpdated, $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Material updated successfully.';
    } else {
        $_SESSION['error'] = 'Database update failed: ' . $stmt->error;
    }

    $stmt->close();
    header("Location: submaterial.php?id=$class_id&pid=$p_id");
    exit();

} else {
    $_SESSION['error'] = 'Invalid request.';
    header("Location: subject.php");
    exit();
}
?>
