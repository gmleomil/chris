<?php
include 'includes/session.php';
include 'includes/leave_helpers.php';
include 'includes/audit_log.php';

// =====================================================
// PHPMailer include
// =====================================================
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
  require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/includes/phpmailer/PHPMailerAutoload.php')) {
  require __DIR__ . '/includes/phpmailer/PHPMailerAutoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// =====================================================
// HELPERS
// =====================================================
function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function isValidEmail($email){
  return ($email && filter_var($email, FILTER_VALIDATE_EMAIL));
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function computeTurnaroundMetrics($requested_at, $processed_at = null){
  $result = [
    'hours' => null,
    'days'  => null
  ];

  if(empty($requested_at)){
    return $result;
  }

  try{
    $start = new DateTime((string)$requested_at);
    $end   = !empty($processed_at) ? new DateTime((string)$processed_at) : new DateTime();

    $seconds = $end->getTimestamp() - $start->getTimestamp();
    if($seconds < 0){
      $seconds = 0;
    }

    $result['hours'] = round($seconds / 3600, 2);
    $result['days']  = round($seconds / 86400, 2);
  }catch(Exception $e){
    $result['hours'] = null;
    $result['days']  = null;
  }

  return $result;
}

function makeMailer(){
  $mail = new PHPMailer(true);

  $mail->isSMTP();
  $mail->Host = 'smtp.gmail.com';
  $mail->SMTPAuth = true;
  $mail->Username = 'cronasia.info@cfci.ph.education';
  $mail->Password = 'hcak cmoq arbf duwe';
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
  $mail->Port = 587;

  $mail->setFrom('cronasia.info@cfci.ph.education', 'Cronasia Information');
  $mail->isHTML(true);

  return $mail;
}

function logMail($conn, $context, $rtype, $email, $subject, $status, $error, $meta, $sent_by){
  $meta_json = $meta ? json_encode($meta) : null;
  $stmt = $conn->prepare("INSERT INTO tbl_hris_email_logs
    (mail_context, recipient_type, recipient_email, subject, status, error_message, meta_json, sent_by)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
  if($stmt){
    $stmt->bind_param("sssssssi", $context, $rtype, $email, $subject, $status, $error, $meta_json, $sent_by);
    $stmt->execute();
    $stmt->close();
  }
}

// =====================================================
// INPUT GUARDS
// =====================================================
$leave_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($leave_id <= 0){
  $_SESSION['error'] = "Invalid leave request.";
  header("Location: leave_requests_admin.php");
  exit;
}

$uid = (int)($user['ua_id'] ?? 0);
if($uid <= 0){
  $_SESSION['error'] = "Approver not detected (ua_id missing).";
  header("Location: leave_requests_admin.php");
  exit;
}

$hasTurnaroundHours = hasColumn($conn, 'tbl_leave_request', 'turnaround_hours');
$hasTurnaroundDays  = hasColumn($conn, 'tbl_leave_request', 'turnaround_days');

// =====================================================
// FETCH REQUEST
// =====================================================
$stmt = $conn->prepare("
  SELECT r.*, t.leave_code, t.leave_name, t.is_unlimited
  FROM tbl_leave_request r
  JOIN tbl_leave_types t ON t.leave_type_id = r.leave_type_id
  WHERE r.leave_id = ? LIMIT 1
");
$stmt->bind_param("i", $leave_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$req){
  $_SESSION['error'] = "Request not found.";
  header("Location: leave_requests_admin.php");
  exit;
}
if($req['status'] !== 'PENDING'){
  $_SESSION['error'] = "Request is not pending.";
  header("Location: leave_requests_admin.php");
  exit;
}

$emp_code      = (string)$req['emp_code'];
$leave_type_id = (int)$req['leave_type_id'];
$date_from     = (string)$req['date_from'];
$date_to       = (string)$req['date_to'];
$time_from     = (string)($req['time_from'] ?? '');
$time_to       = (string)($req['time_to'] ?? '');
$reason        = (string)($req['reason'] ?? '');
$is_unlimited  = (int)$req['is_unlimited'];
$is_wop        = ((int)($req['leave_without_pay'] ?? 0) === 1);
$leave_name    = (string)($req['leave_name'] ?? $req['leave_code'] ?? 'Leave');

// =====================================================
// GET EMPLOYEE INFO
// =====================================================
$empName = '';
$empEmail = '';

$stmtEmp = $conn->prepare("
  SELECT emp_first_name, emp_middle_name, emp_last_name, email
  FROM tbl_employee
  WHERE emp_code = ? LIMIT 1
");
$stmtEmp->bind_param("s", $emp_code);
$stmtEmp->execute();
$empRow = $stmtEmp->get_result()->fetch_assoc();
$stmtEmp->close();

if($empRow){
  $empName = trim(
    ($empRow['emp_first_name'] ?? '').' '.
    ($empRow['emp_middle_name'] ?? '').' '.
    ($empRow['emp_last_name'] ?? '')
  );
  $empName = preg_replace('/\s+/', ' ', $empName);
  $empEmail = trim((string)($empRow['email'] ?? ''));
}

if($empName === ''){
  $empName = $emp_code;
}

// =====================================================
// RECOMPUTE WORKING DAYS
// =====================================================
$days = computeWorkingDays($conn, $emp_code, $date_from, $date_to);
$year = (int)date('Y', strtotime($date_from));

$processed_at = date('Y-m-d H:i:s');
$metrics = computeTurnaroundMetrics($req['created_at'] ?? null, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

$conn->begin_transaction();

try{

  if(!$is_wop && !$is_unlimited){

    $stmtC = $conn->prepare("
      SELECT credit_id, total_credits, used_credits, remaining_credits
      FROM tbl_leave_credits
      WHERE emp_code=? AND leave_type_id=? AND year_applicable=?
      LIMIT 1
    ");
    $stmtC->bind_param("sii", $emp_code, $leave_type_id, $year);
    $stmtC->execute();
    $credit = $stmtC->get_result()->fetch_assoc();
    $stmtC->close();

    if(!$credit){
      throw new Exception("No credits found for this employee/type/year.");
    }

    $remaining = (float)$credit['remaining_credits'];
    if($days > $remaining){
      throw new Exception("Insufficient leave credits.");
    }

    $newUsed = (float)$credit['used_credits'] + $days;
    $newRemaining = max(0, (float)$credit['total_credits'] - $newUsed);

    $stmtU = $conn->prepare("
      UPDATE tbl_leave_credits
      SET used_credits=?, remaining_credits=?
      WHERE credit_id=?
    ");
    $cid = (int)$credit['credit_id'];
    $stmtU->bind_param("ddi", $newUsed, $newRemaining, $cid);
    $stmtU->execute();
    $stmtU->close();

    $stmtH = $conn->prepare("
      INSERT INTO tbl_leave_credit_history
      (emp_code, leave_type_id, year_applicable, change_type, days_changed, remarks)
      VALUES (?,?,?,?,?,?)
    ");
    $ctype = "DEDUCT";
    $remarks = "Approved leave request #{$leave_id}";
    $stmtH->bind_param("siisds", $emp_code, $leave_type_id, $year, $ctype, $days, $remarks);
    $stmtH->execute();
    $stmtH->close();
  }

  // approve request
  if($hasTurnaroundHours && $hasTurnaroundDays){
    $stmtA = $conn->prepare("
      UPDATE tbl_leave_request
      SET status='APPROVED',
          total_days=?,
          approved_by=?,
          approved_at=?,
          turnaround_hours=?,
          turnaround_days=?
      WHERE leave_id=?
    ");
    $stmtA->bind_param("disddi", $days, $uid, $processed_at, $turnaround_hours, $turnaround_days, $leave_id);
  } else {
    $stmtA = $conn->prepare("
      UPDATE tbl_leave_request
      SET status='APPROVED',
          total_days=?,
          approved_by=?,
          approved_at=?
      WHERE leave_id=?
    ");
    $stmtA->bind_param("disi", $days, $uid, $processed_at, $leave_id);
  }

  $stmtA->execute();
  $stmtA->close();

  $conn->commit();

  // ==========================
  // AUDIT LOG
  // ==========================
  $desc = "Approved leave request #{$leave_id} for emp_code={$emp_code}";
  if($empName !== '') $desc .= " ({$empName})";

  $desc .= " | {$date_from} to {$date_to}";
  $desc .= " | Days: {$days}";
  $desc .= " | Leave Type: ".$req['leave_code'];
  $desc .= " | Approved At: {$processed_at}";
  if($turnaround_hours !== null) $desc .= " | Turnaround: {$turnaround_hours} hrs";
  if($turnaround_days !== null) $desc .= " / {$turnaround_days} days";

  if($is_wop){
    $desc .= " | WITHOUT PAY";
  } elseif(!$is_unlimited){
    $desc .= " | Credits deducted";
  } else {
    $desc .= " | Unlimited leave";
  }

  auditLog($conn, 'LEAVE_REQUEST', 'APPROVE', (string)$leave_id, $desc);

  // ==========================
  // SEND APPROVAL EMAIL TO EMPLOYEE
  // ==========================
  if(class_exists('PHPMailer\PHPMailer\PHPMailer')){
    $subject = "Leave Request Approved - {$leave_name}";
    $emailStatusText = $is_wop ? "APPROVED (WITHOUT PAY)" : "APPROVED";

    if(isValidEmail($empEmail)){
      $body  = "<p>Good day <strong>".h($empName)."</strong>,</p>";
      $body .= "<p>Your leave request has been <strong>approved</strong>.</p>";
      $body .= "<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; width:100%; max-width:800px;'>";
      $body .= "<tr><td style='width:220px;'><strong>Leave Request No.</strong></td><td>".h($leave_id)."</td></tr>";
      $body .= "<tr><td><strong>Employee Code</strong></td><td>".h($emp_code)."</td></tr>";
      $body .= "<tr><td><strong>Leave Type</strong></td><td>".h($leave_name)."</td></tr>";
      $body .= "<tr><td><strong>Date From</strong></td><td>".h($date_from)."</td></tr>";
      $body .= "<tr><td><strong>Time From</strong></td><td>".h($time_from !== '' ? $time_from : '-')."</td></tr>";
      $body .= "<tr><td><strong>Date To</strong></td><td>".h($date_to)."</td></tr>";
      $body .= "<tr><td><strong>Time To</strong></td><td>".h($time_to !== '' ? $time_to : '-')."</td></tr>";
      $body .= "<tr><td><strong>Approved Days</strong></td><td>".h($days)."</td></tr>";
      $body .= "<tr><td><strong>Status</strong></td><td>".h($emailStatusText)."</td></tr>";
      $body .= "<tr><td><strong>Approved At</strong></td><td>".h($processed_at)."</td></tr>";
      if($turnaround_hours !== null){
        $body .= "<tr><td><strong>Turnaround</strong></td><td>".h($turnaround_hours)." hrs";
        if($turnaround_days !== null){
          $body .= " / ".h($turnaround_days)." days";
        }
        $body .= "</td></tr>";
      }
      $body .= "<tr><td><strong>Reason</strong></td><td>".nl2br(h($reason !== '' ? $reason : '-'))."</td></tr>";
      $body .= "</table>";

      if($is_wop){
        $body .= "<p style='margin-top:12px;'><strong>Note:</strong> This leave was approved as <strong>WITHOUT PAY</strong>.</p>";
      } elseif(!$is_unlimited){
        $body .= "<p style='margin-top:12px;'>Your leave credits were deducted based on the approved working days.</p>";
      }

      $body .= "<p style='margin-top:12px;'>Please coordinate with HR if you have any questions.</p>";

      try{
        $mail = makeMailer();
        $mail->addAddress($empEmail, $empName);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = "Your leave request #{$leave_id} has been approved. Leave Type: {$leave_name}. Date From: {$date_from}. Date To: {$date_to}. Approved Days: {$days}. Status: {$emailStatusText}. Approved At: {$processed_at}.";

        $mail->send();

        logMail(
          $conn,
          'LEAVE_APPROVAL',
          'EMPLOYEE',
          $empEmail,
          $subject,
          'SENT',
          null,
          [
            'leave_id'         => $leave_id,
            'emp_code'         => $emp_code,
            'employee_name'    => $empName,
            'leave_type'       => $leave_name,
            'date_from'        => $date_from,
            'date_to'          => $date_to,
            'approved_days'    => $days,
            'status'           => $emailStatusText,
            'approved_at'      => $processed_at,
            'turnaround_hours' => $turnaround_hours,
            'turnaround_days'  => $turnaround_days
          ],
          $uid
        );
      } catch(Exception $e){
        logMail(
          $conn,
          'LEAVE_APPROVAL',
          'EMPLOYEE',
          $empEmail,
          $subject,
          'FAILED',
          $e->getMessage(),
          [
            'leave_id'         => $leave_id,
            'emp_code'         => $emp_code,
            'employee_name'    => $empName,
            'leave_type'       => $leave_name,
            'date_from'        => $date_from,
            'date_to'          => $date_to,
            'approved_days'    => $days,
            'status'           => $emailStatusText,
            'approved_at'      => $processed_at,
            'turnaround_hours' => $turnaround_hours,
            'turnaround_days'  => $turnaround_days
          ],
          $uid
        );
      }
    } else {
      logMail(
        $conn,
        'LEAVE_APPROVAL',
        'EMPLOYEE',
        (string)$empEmail,
        $subject,
        'FAILED',
        'Missing or invalid employee email',
        [
          'leave_id'      => $leave_id,
          'emp_code'      => $emp_code,
          'employee_name' => $empName
        ],
        $uid
      );
    }
  } else {
    logMail(
      $conn,
      'LEAVE_APPROVAL',
      'EMPLOYEE',
      (string)$empEmail,
      'Leave Request Approved',
      'FAILED',
      'PHPMailer not found',
      [
        'leave_id'      => $leave_id,
        'emp_code'      => $emp_code,
        'employee_name' => $empName
      ],
      $uid
    );
  }

  if($is_wop){
    $_SESSION['success'] = "Leave request approved as WITHOUT PAY.";
  } else {
    $_SESSION['success'] = "Leave request approved.";
  }

  header("Location: leave_requests_admin.php?status=PENDING");
  exit;

}catch(Exception $ex){
  $conn->rollback();
  $_SESSION['error'] = "Approval failed: ".$ex->getMessage();
  header("Location: leave_requests_admin.php?status=PENDING");
  exit;
}