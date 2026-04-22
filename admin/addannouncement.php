<?php
include 'includes/session.php';
require 'vendor/autoload.php'; // PHPMailer autoload
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['add'])) {
    date_default_timezone_set("Asia/Manila");

    $classcode = intval($_POST['code']);
    $periodid = intval($_POST['periodid']);
    $title = trim($_POST['title']);
    $details = trim($_POST['details']);
    $dateposted = date("Y-m-d H:i:s");

   
    $stmt = $conn->prepare("
        INSERT INTO tbl_class_announcements (class_id, title, content, date_posted) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isss", $classcode, $title, $details, $dateposted);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Announcement added successfully.';
        $emailCount = 0;

       
        $sql_subject = "
            SELECT s.subject_code AS subj_code, s.subject_description AS subj_desc
            FROM tbl_class_schedule cs
            JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
            WHERE cs.class_schedule_id = ?
            LIMIT 1
        ";
        $sub_stmt = $conn->prepare($sql_subject);
        $sub_stmt->bind_param("i", $classcode);
        $sub_stmt->execute();
        $sub_result = $sub_stmt->get_result();
        $subj = $sub_result->fetch_assoc();
        $subjectCode = $subj ? $subj['subj_code'] : 'Class';
        $subjectDesc = $subj ? $subj['subj_desc'] : '';

      
        $sql_students = "
            SELECT t4.email AS EMAIL 
            FROM tbl_students_grades t1 
            JOIN tbl_class_schedule t3 
              ON t1.sg_class_id = t3.class_schedule_id 
             AND t3.csperiod_id = t1.sg_period_id 
            JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no 
            WHERE t1.sg_class_id = ? 
              AND t1.sg_period_id = ? 
              AND t1.sg_grade_status = 'Enrolled'
        ";
        $stmt_students = $conn->prepare($sql_students);
        $stmt_students->bind_param("ii", $classcode, $periodid);
        $stmt_students->execute();
        $result_students = $stmt_students->get_result();

     
        if ($result_students && $result_students->num_rows > 0) {
            while ($student = $result_students->fetch_assoc()) {
                $email = $student['EMAIL'];
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $mail = new PHPMailer(true);
                    try {
                        // Server settings
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'cronasia.info@cfci.ph.education';
                        $mail->Password = 'hcak cmoq arbf duwe'; // App password
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        // Recipients
                        $mail->setFrom('cronasia.info@cfci.ph.education', 'Cronasia Information');
                        $mail->addAddress($email);

                        // Email content
                        $mail->isHTML(true);
                        $mail->Subject = "New Announcement: $title";

                       
                        $mail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;
                                    border:1px solid #e0e0e0;border-radius:8px;overflow:hidden;
                                    box-shadow:0 2px 8px rgba(0,0,0,0.1);'>
                          <div style='background:linear-gradient(90deg,#007bff,#0056b3);
                                      color:white;padding:20px 25px;'>
                            <h2 style='margin:0;'>Cronasia Portal • Class Announcement</h2>
                            <p style='margin:5px 0 0;'>$subjectCode — $subjectDesc</p>
                          </div>
                          <div style='padding:25px;background:#fff;'>
                            <p style='font-size:15px;color:#333;'>Dear Student,</p>
                            <p style='font-size:14px;color:#333;'>A new announcement has been posted to your class:</p>

                            <table style='width:100%;border-collapse:collapse;margin-top:15px;'>
                              <tr>
                                <td style='padding:8px;color:#555;width:30%;'><strong>Title:</strong></td>
                                <td style='padding:8px;color:#000;'>$title</td>
                              </tr>
                              <tr>
                                <td style='padding:8px;color:#555;vertical-align:top;'><strong>Details:</strong></td>
                                <td style='padding:8px;color:#000;'>$details</td>
                              </tr>
                              <tr>
                                <td style='padding:8px;color:#555;'><strong>Date Posted:</strong></td>
                                <td style='padding:8px;color:#000;'>$dateposted</td>
                              </tr>
                            </table>

                            <div style='margin-top:25px;text-align:center;'>
                              <a href='https://portal.cronasia.com/college' 
                                 style='background:#007bff;color:white;text-decoration:none;
                                 padding:10px 25px;border-radius:5px;display:inline-block;'>
                                 View in Portal
                              </a>
                            </div>

                            <p style='font-size:13px;color:#666;margin-top:25px;'>
                              Please log in to your <strong>Cronasia Portal</strong> for full details.
                            </p>
                          </div>
                          <div style='background:#f8f9fa;padding:15px;text-align:center;font-size:12px;color:#777;'>
                            This is an automated message from <strong>Cronasia Foundation College Inc.</strong><br>
                            Please do not reply directly to this email.
                          </div>
                        </div>";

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
        $_SESSION['error'] = 'Database error: ' . $stmt->error;
    }

    $stmt->close();
} else {
    $_SESSION['error'] = 'Fill up the form first';
}

$conn->close();
header('Location: submaterial.php?id=' . $classcode . '&pid=' . $periodid);
exit();
?>
