<?php
include 'includes/session.php';
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include 'includes/conn.php'; // database connection

    // ---- CONFIG -----------------------------------------------------------------
    // If true, approved grades will overwrite existing component values in tbl_students_grades.
    // If false, only NULL component cells will be updated.
    $ALLOW_OVERWRITE = true;

    // Status codes:
    //   0 = pending/not finalized
    //   1 = approved
    //   2 = rejected
    // -----------------------------------------------------------------------------


    // --- PHPMailer helper -------------------------------------------------
    function sendEmailPHPMailer($recipientEmail, $subject, $bodyHtml, $recipientName = '') {
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid recipient email: {$recipientEmail}");
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            // SMTP settings (Gmail example)
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'cronasia.info@cfci.ph.education';  // TODO: move to env var
            $mail->Password   = 'hcak cmoq arbf duwe';              // TODO: move to env var
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // From & To
            $mail->setFrom('cronasia.info@cfci.ph.education', 'Cronasia Grades Portal');
            if (!empty($recipientName)) $mail->addAddress($recipientEmail, $recipientName);
            else $mail->addAddress($recipientEmail);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $bodyHtml;

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mailer Error ({$recipientEmail}): {$mail->ErrorInfo}");
            return false;
        }
    }

    /**
     * Fetch class/instructor/subject info (with instructor email)
     * Optional: filter by division if $divId is provided.
     */
    function getClassAndInstructor(mysqli $conn, int $classId, int $periodId, ?int $divId = null) {
        $sql = "
            SELECT
                cs.class_schedule_id,
                cs.class_schedule_code,
                s.subject_code,
                CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS instructor,
                e.email AS instructor_email,
                MAX(tgs.is_finalized) AS status,
                MAX(tgs.remarks)      AS remarks
            FROM tbl_grade_submissions AS tgs
            JOIN tbl_class_schedule AS cs ON tgs.sg_class_id = cs.class_schedule_id
            JOIN tbl_subject        AS s  ON cs.cssubject_id = s.subject_id
            JOIN tbl_employee       AS e  ON cs.csemp_id     = e.emp_id
            WHERE tgs.sg_period_id = ?
              AND tgs.sg_class_id  = ?
        ";

        $types  = "ii";
        $params = [$periodId, $classId];

        if (!is_null($divId)) {
            $sql .= " AND tgs.div_id = ? ";
            $types .= "i";
            $params[] = $divId;
        }

        $sql .= "
            GROUP BY
                cs.class_schedule_id,
                cs.class_schedule_code,
                s.subject_code,
                e.emp_last_name,
                e.emp_first_name,
                e.email
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        if (!$stmt) return null;

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    function getPeriodName(mysqli $conn, int $periodId) {
        $sql = "SELECT CONCAT(p.period_name, ' - ', p.period_semester) AS pname
                FROM tbl_period p WHERE p.period_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $periodId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();
            return $row ? $row['pname'] : ('Period ID ' . $periodId);
        }
        return 'Period ID ' . $periodId;
    }
    // ---------------------------------------------------------------------


    // Inputs
    $action   = $_POST['action']  ?? '';
    $classid  = isset($_POST['classid']) ? (int)$_POST['classid'] : 0;
    $period   = isset($_POST['period'])  ? (int)$_POST['period']  : 0;
    $remarks  = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';

    // Accept div_id OR division from POST/GET to avoid mismatches
    $divId = null;
    if (isset($_POST['div_id']))         $divId = (int)$_POST['div_id'];
    elseif (isset($_POST['division']))   $divId = (int)$_POST['division'];
    elseif (isset($_GET['div_id']))      $divId = (int)$_GET['div_id'];
    elseif (isset($_GET['division']))    $divId = (int)$_GET['division'];

    // ✅ preserve status filter too (optional; used for fallback redirect)
    $status = $_POST['status'] ?? ($_GET['status'] ?? 'all');
    $status = in_array($status, ['all','Pending','Approved','Rejected'], true) ? $status : 'all';

    // ✅ return_url from forms (THIS is what keeps your last filter)
    $returnUrl = isset($_POST['return_url']) ? trim($_POST['return_url']) : '';

    // Logged in admin/user
    $userid   = isset($user['ua_id']) ? (int)$user['ua_id'] : 0;

    date_default_timezone_set('Asia/Manila');
    $now = date('Y-m-d H:i:s');

    // Validation
    if (empty($classid) || empty($period)) {
        $_SESSION['error'] = 'Missing required information.';
        header('location: grade_approval.php');
        exit();
    }

    // Fetch class + instructor info for email
    $info       = getClassAndInstructor($conn, $classid, $period, $divId);
    $periodName = getPeriodName($conn, $period);

    $teacherEmailFound = ($info && !empty($info['instructor_email']));
    $instructorName    = $info['instructor'] ?? 'Teacher';
    $subjectCode       = $info['subject_code'] ?? '';
    $classCode         = $info['class_schedule_code'] ?? '';
    $classLineParts    = [];
    if ($classCode)   $classLineParts[] = htmlspecialchars($classCode);
    if ($subjectCode) $classLineParts[] = htmlspecialchars($subjectCode);
    $classLine         = $classLineParts ? implode(' · ', $classLineParts) : ('Class ID: ' . htmlspecialchars((string)$classid));

    // ---------------------------------------------------------------------
    // ACTION: APPROVE
    // ---------------------------------------------------------------------
    if ($action === 'approve') {

        // Scope approval to division when provided
        if (!is_null($divId)) {
            $sql = "UPDATE tbl_grade_submissions 
                    SET is_finalized = 1, 
                        remarks = NULL, 
                        approvedby = ?, 
                        approval_date = ?
                    WHERE sg_class_id = ? AND sg_period_id = ? AND div_id = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
                goto REDIRECT_BACK;
            }
            $stmt->bind_param("isiii", $userid, $now, $classid, $period, $divId);
        } else {
            // Fallback: approve all divisions
            $sql = "UPDATE tbl_grade_submissions 
                    SET is_finalized = 1, 
                        remarks = NULL, 
                        approvedby = ?, 
                        approval_date = ?
                    WHERE sg_class_id = ? AND sg_period_id = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
                goto REDIRECT_BACK;
            }
            $stmt->bind_param("isii", $userid, $now, $classid, $period);
        }

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Grades successfully approved.';

            // --- UPDATE THIS PERIOD'S COMPONENT IN tbl_students_grades (no mirroring) ---
            // ✅ UPDATED: now includes div_id=5 -> sg_average
            if (!is_null($divId) && in_array((int)$divId, [1, 2, 3, 4, 5], true)) {
                $componentMap = [
                    1 => 'sg_grade_prelim',
                    2 => 'sg_grade_midterm',
                    3 => 'sg_grade_semi',
                    4 => 'sg_grade_final',
                    5 => 'sg_grade_avg'
                ];
                $componentCol = $componentMap[(int)$divId];

                // Build overwrite or fill-only condition
                $extraCond = $ALLOW_OVERWRITE ? "" : " AND sg.{$componentCol} IS NULL ";

                $sqlPush = "
                    UPDATE tbl_students_grades AS sg
                    JOIN tbl_grade_submissions AS tgs
                      ON tgs.sg_student_id = sg.sg_student_id
                     AND tgs.sg_class_id   = sg.sg_class_id
                     AND tgs.sg_period_id  = sg.sg_period_id
                    SET
                      sg.{$componentCol} = tgs.sg_grade
                    WHERE
                      tgs.sg_class_id      = ?
                      AND tgs.sg_period_id = ?
                      AND tgs.div_id       = ?
                      AND tgs.is_finalized = 1
                      AND tgs.sg_grade IS NOT NULL
                      {$extraCond}
                ";

                if ($stmtPush = $conn->prepare($sqlPush)) {
                    $stmtPush->bind_param("iii", $classid, $period, $divId);
                    if ($stmtPush->execute()) {
                        $updatedRows = $stmtPush->affected_rows;
                        if ($updatedRows > 0) {
                            $_SESSION['success'] .= " ({$updatedRows} student record(s) updated for this component/period.)";
                        } else {
                            error_log("[GRADES PUSH] No rows updated. Keys -> class_id={$classid}, period={$period}, div_id={$divId}, overwrite=" . ($ALLOW_OVERWRITE ? '1' : '0'));
                            $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Approved, but no student rows were updated (already set or no matches).';
                        }
                    } else {
                        $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Approved, but failed to update tbl_students_grades for this period.';
                        error_log('Push to tbl_students_grades failed: ' . $conn->error);
                    }
                    $stmtPush->close();
                } else {
                    $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Approved, but could not prepare grade push statement.';
                    error_log('Prepare failed for grade push: ' . $conn->error);
                }
            } else {
                if (is_null($divId)) {
                    $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Approved, but component (div_id) not provided; skipped pushing to tbl_students_grades.';
                } else {
                    $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Approved, but component (div_id) not in 1–5; skipped pushing to tbl_students_grades.';
                }
            }
            // ---------------------------------------------------------------------------

            // Send approval email
            if ($teacherEmailFound) {
                $subject = "Grades Approved – {$periodName}";
                $body = "
                    <div style='font-family: Arial, sans-serif; line-height:1.5;'>
                        <p>Dear <strong>{$instructorName}</strong>,</p>
                        <p>Your submitted grades for <strong>{$classLine}</strong> have been <strong style='color:#2e7d32;'>APPROVED</strong>.</p>
                        <ul>
                            <li><strong>Period:</strong> {$periodName}</li>
                            <li><strong>Approval Time:</strong> {$now}</li>
                            <li><strong>Approved By:</strong> OAA</li>
                        </ul>
                        <p>— This is an automated message from the Grades Portal</p>
                    </div>
                ";
                sendEmailPHPMailer($info['instructor_email'], $subject, $body, $instructorName);
            } else {
                $_SESSION['warning'] = ($_SESSION['warning'] ?? '') . ' Instructor email not found; no email sent.';
            }
        } else {
            $_SESSION['error'] = 'Error approving grades: ' . $conn->error;
        }

        $stmt->close();

    // ---------------------------------------------------------------------
    // ACTION: REJECT
    // ---------------------------------------------------------------------
    } elseif ($action === 'reject') {

        if (empty($remarks)) {
            $_SESSION['error'] = 'Remarks are required for rejection.';
        } else {
            // Scope rejection to division when provided
            if (!is_null($divId)) {
                $sql = "UPDATE tbl_grade_submissions 
                        SET is_finalized = 2,  /* REJECTED */
                            remarks = ?, 
                            approvedby = ?, 
                            approval_date = ?
                        WHERE sg_class_id = ? AND sg_period_id = ? AND div_id = ?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
                    goto REDIRECT_BACK;
                }
                $stmt->bind_param("sisiii", $remarks, $userid, $now, $classid, $period, $divId);
            } else {
                $sql = "UPDATE tbl_grade_submissions 
                        SET is_finalized = 2,  /* REJECTED */
                            remarks = ?, 
                            approvedby = ?, 
                            approval_date = ?
                        WHERE sg_class_id = ? AND sg_period_id = ?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    $_SESSION['error'] = 'Prepare failed: ' . $conn->error;
                    goto REDIRECT_BACK;
                }
                $stmt->bind_param("sisii", $remarks, $userid, $now, $classid, $period);
            }

            if ($stmt->execute()) {
                $_SESSION['success'] = 'Grades successfully rejected with remarks.';

                if ($teacherEmailFound) {
                    $subject = "Grades Rejected – {$periodName}";
                    $safeRemarks = nl2br(htmlspecialchars($remarks));
                    $body = "
                        <div style='font-family: Arial, sans-serif; line-height:1.5;'>
                            <p>Dear <strong>{$instructorName}</strong>,</p>
                            <p>Your submitted grades for <strong>{$classLine}</strong> were <strong style='color:#c62828;'>REJECTED</strong>.</p>
                            <ul>
                                <li><strong>Period:</strong> {$periodName}</li>
                                <li><strong>Rejection Time:</strong> {$now}</li>
                                <li><strong>Reviewed By:</strong> User ID {$userid}</li>
                            </ul>
                            <p><strong>Reviewer Remarks:</strong></p>
                            <blockquote style='margin:0; padding:10px; background:#f8f8f8; border-left:4px solid #c62828;'>{$safeRemarks}</blockquote>
                            <p>Please revise and resubmit the grades according to the remarks above.</p>
                            <p>— This is an automated message from the Grades Portal</p>
                        </div>
                    ";
                    sendEmailPHPMailer($info['instructor_email'], $subject, $body, $instructorName);
                } else {
                    $_SESSION['warning'] = 'Rejected, but instructor email not found.';
                }
            } else {
                $_SESSION['error'] = 'Error rejecting grades: ' . $conn->error;
            }

            $stmt->close();
        }

    } else {
        $_SESSION['error'] = 'Invalid action specified.';
    }

    $conn->close();

    // ---------------------------------------------------------------------
    // ✅ REDIRECT BACK (preserve filters)
    // ---------------------------------------------------------------------
    REDIRECT_BACK:

    // 1) If return_url is provided from the page, use it
    if (!empty($returnUrl)) {
        header('Location: ' . $returnUrl);
        exit();
    }

    // 2) Fallback: rebuild url with period + div_id + status
    $redirect = 'grade_approval.php?category=' . urlencode((string)$period);
    if (!is_null($divId)) $redirect .= '&div_id=' . urlencode((string)$divId);
    if (!empty($status)) $redirect .= '&status=' . urlencode((string)$status);

    header('Location: ' . $redirect);
    exit();

} else {
    $_SESSION['error'] = 'Invalid request.';
    header('location: grade_approval.php');
    exit();
}
