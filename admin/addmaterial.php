<?php
include 'includes/session.php';
require 'vendor/autoload.php'; // PHPMailer autoload
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['add'])) {
    date_default_timezone_set("Asia/Manila");

    $classcode = intval($_POST['code']);
    $periodid = intval($_POST['periodid']);
    $activityName = trim($_POST['actname']);
    $dateposted = date("Y-m-d H:i:s");
    $filePath = '';

    $sql_subject = "
        SELECT s.subject_code AS subj_code, s.subject_description AS subj_desc
        FROM tbl_class_schedule cs
        JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
        WHERE cs.class_schedule_id = '$classcode'
        LIMIT 1
    ";
    $result_subject = $conn->query($sql_subject);
    $subjectRow = $result_subject->fetch_assoc();

    $subjectCode = $subjectRow ? $subjectRow['subj_code'] : 'UnknownSubject';
    $subjectDesc = $subjectRow ? $subjectRow['subj_desc'] : 'Untitled';

   
    $folderName = preg_replace('/[^\w\s-]/', '', $subjectCode . ' - ' . $subjectDesc);
    $folderName = str_replace(' ', '_', $folderName);

  
    $baseDir = 'uploads/materials/';
    $classDir = $baseDir . $folderName . '/';

    
    if (!is_dir($baseDir)) mkdir($baseDir, 0777, true);
    if (!is_dir($classDir)) mkdir($classDir, 0777, true);

   
    if (isset($_FILES['materialfile']) && $_FILES['materialfile']['error'] == 0) {
        $fileTmp = $_FILES['materialfile']['tmp_name'];
        $fileName = basename($_FILES['materialfile']['name']);
        $fileSize = $_FILES['materialfile']['size'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'png', 'mp4'];
        $maxSize = 20 * 1024 * 1024; // 20MB

        if (in_array($fileExt, $allowedExt) && $fileSize <= $maxSize) {
            $safeActivityName = preg_replace('/[^\w\s-]/', '', $activityName);
            $safeActivityName = str_replace(' ', '_', $safeActivityName);
            $dateForName = date("Ymd_His");
            $newFileName = $safeActivityName . '-' . $dateForName . '.' . $fileExt;

            $filePath = $classDir . $newFileName;

            if (!move_uploaded_file($fileTmp, $filePath)) {
                $_SESSION['error'] = 'Failed to upload the material file.';
                header('location: submaterial.php?id=' . $classcode . '&pid=' . $periodid);
                exit();
            }
        } else {
            $_SESSION['error'] = 'Invalid file type or size exceeds 20MB.';
            header('location: submaterial.php?id=' . $classcode . '&pid=' . $periodid);
            exit();
        }
    }


    $stmt = $conn->prepare("
        INSERT INTO tbl_material (materialName, materialLoc, period_id, class_id, dateposted) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssiis", $activityName, $filePath, $periodid, $classcode, $dateposted);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Material added successfully';
        $emailCount = 0;

        
        $sql_students = "
            SELECT t4.email AS EMAIL 
            FROM tbl_students_grades t1 
            JOIN tbl_class_schedule t3 
              ON t1.sg_class_id = t3.class_schedule_id 
             AND t3.csperiod_id = t1.sg_period_id 
            JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no 
            WHERE t1.sg_class_id = '$classcode' 
              AND t1.sg_period_id = '$periodid' 
              AND t1.sg_grade_status = 'Enrolled'
        ";

        $query_students = $conn->query($sql_students);
        if ($query_students && $query_students->num_rows > 0) {
            while ($student = $query_students->fetch_assoc()) {
                $email = $student['EMAIL'];

                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mail = new PHPMailer(true);

                    try {
                    
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'cronasia.info@cfci.ph.education';
                        $mail->Password = 'hcak cmoq arbf duwe'; // Gmail App Password
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        
                        $mail->setFrom('cronasia.info@cfci.ph.education', 'Cronasia Information');
                        $mail->addAddress($email);
                        $mail->isHTML(true);
                        $mail->Subject = "New Material Added: $activityName";

                       
                        $fileButton = $filePath
                            ? "<a href='https://cfci.ph/$filePath' style='background-color:#007bff;color:white;text-decoration:none;padding:10px 20px;border-radius:4px;display:inline-block;'>Download File</a>"
                            : "";

                    
                        $mail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e0e0e0;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1);'>
                          <div style='background:linear-gradient(90deg,#007bff,#0056b3);color:#fff;padding:20px 25px;'>
                            <h2 style='margin:0;'>Cronasia Portal • Material Notice</h2>
                            <p style='margin:5px 0 0;'>A new material has been uploaded</p>
                          </div>
                          <div style='padding:25px;background:#fff;'>
                            <p style='font-size:15px;color:#333;'>Dear Student,</p>
                            <p style='font-size:14px;color:#333;'>
                              A new learning material has been added to your class. Here are the details:
                            </p>
                            <table style='width:100%;border-collapse:collapse;margin-top:15px;'>
                              <tr><td style='padding:8px;color:#555;width:40%;'><strong>Subject:</strong></td>
                                  <td style='padding:8px;color:#000;'>$subjectCode - $subjectDesc</td></tr>
                              <tr><td style='padding:8px;color:#555;'><strong>Activity Name:</strong></td>
                                  <td style='padding:8px;color:#000;'>$activityName</td></tr>
                              <tr><td style='padding:8px;color:#555;'><strong>Date Posted:</strong></td>
                                  <td style='padding:8px;color:#000;'>$dateposted</td></tr>
                            </table>
                            <div style='margin-top:25px;text-align:center;'>$fileButton</div>
                            <p style='font-size:13px;color:#666;margin-top:25px;text-align:center;'>
                              Please log in to your <strong>Cronasia Portal</strong> to view this material.
                            </p>
                          </div>
                          <div style='background:#f8f9fa;padding:15px;text-align:center;font-size:12px;color:#777;'>
                            This is an automated notification from <strong>Cronasia Foundation College Inc.</strong><br>
                            Please do not reply directly to this email.
                          </div>
                        </div>
                        ";

                        $mail->send();
                        $emailCount++;
                    } catch (Exception $e) {
                        error_log("Mailer Error ({$email}): {$mail->ErrorInfo}");
                    }
                }
            }
        }

        $_SESSION['success'] .= " — Notifications sent to $emailCount students.";
    } else {
        $_SESSION['error'] = 'Database Error: ' . $stmt->error;
    }

    $stmt->close();
} else {
    $_SESSION['error'] = 'Fill up the form first';
}

$conn->close();
header('location: submaterial.php?id=' . $classcode . '&pid=' . $periodid);
exit();
?>
