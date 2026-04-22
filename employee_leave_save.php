<?php
include 'includes/conn.php';
session_start();

// =====================================================
// PHPMailer include
// =====================================================
if (file_exists(__DIR__ . '/admin/vendor/autoload.php')) {
  require __DIR__ . '/admin/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/admin/includes/phpmailer/PHPMailerAutoload.php')) {
  require __DIR__ . '/admin/includes/phpmailer/PHPMailerAutoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// =====================================================
// BASIC GUARDS
// =====================================================
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: index.php");
  exit();
}

if(!isset($_POST['submit'])){
  $_SESSION['error'] = "Invalid request.";
  header("Location: employee_leave.php");
  exit();
}

// CSRF
$token = $_POST['csrf_token'] ?? '';
if(empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)){
  $_SESSION['error'] = "Security check failed. Please try again.";
  header("Location: employee_leave_apply.php");
  exit();
}

// =====================================================
// HELPERS
// =====================================================
function validDate($d){
  return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
}

function validTimeHM($t){
  return ($t === null || $t === '' || (bool)preg_match('/^\d{2}:\d{2}$/', (string)$t));
}

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function isValidEmail($email){
  return ($email && filter_var($email, FILTER_VALIDATE_EMAIL));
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

  $sql = "INSERT INTO tbl_hris_email_logs
          (mail_context, recipient_type, recipient_email, subject, status, error_message, meta_json, sent_by)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
  $stmt = $conn->prepare($sql);
  if($stmt){
    $stmt->bind_param("sssssssi", $context, $rtype, $email, $subject, $status, $error, $meta_json, $sent_by);
    $stmt->execute();
    $stmt->close();
  }
}

function fetchHrRecipients($conn){
  $rows = [];
  $sql = "SELECT recipient_email, recipient_name
          FROM tbl_hris_notification_recipients
          WHERE is_active=1 AND recipient_type='HR'
          ORDER BY recipient_email ASC";
  $q = $conn->query($sql);
  if($q){
    while($r = $q->fetch_assoc()){
      if(!empty($r['recipient_email'])){
        $rows[] = $r;
      }
    }
  }
  return $rows;
}

function timeToMinutes($t){
  if($t === null || $t === '') return null;
  if(!preg_match('/^(\d{2}):(\d{2})$/', $t, $m)) return null;
  return ((int)$m[1] * 60) + (int)$m[2];
}

function dateRangeIncludesSunday($date_from, $date_to){
  $start = DateTime::createFromFormat('Y-m-d', $date_from);
  $end   = DateTime::createFromFormat('Y-m-d', $date_to);
  if(!$start || !$end) return false;

  $start->setTime(0,0,0);
  $end->setTime(0,0,0);

  while($start <= $end){
    if((int)$start->format('w') === 0){
      return true;
    }
    $start->modify('+1 day');
  }
  return false;
}

function computeWorkingDaysInclusive($date_from, $date_to){
  $df = DateTime::createFromFormat('Y-m-d', $date_from);
  $dt = DateTime::createFromFormat('Y-m-d', $date_to);
  if(!$df || !$dt) return 0;

  $df->setTime(0,0,0);
  $dt->setTime(0,0,0);

  if($dt < $df) return 0;

  $days = 0;
  while($df <= $dt){
    if((int)$df->format('w') !== 0){ // exclude Sunday
      $days++;
    }
    $df->modify('+1 day');
  }

  return (float)$days;
}

function overlapsApprovedLeave($conn, $emp_code, $date_from, $date_to, $time_from, $time_to){
  $sql = "
    SELECT
      leave_id,
      date_from,
      time_from,
      date_to,
      time_to
    FROM tbl_leave_request
    WHERE emp_code = ?
      AND status = 'APPROVED'
      AND NOT (
        date_to < ?
        OR date_from > ?
      )
    LIMIT 100
  ";

  $stmt = $conn->prepare($sql);
  if(!$stmt){
    return ['has_overlap' => false, 'error' => 'Failed to prepare overlap check.'];
  }

  $stmt->bind_param("sss", $emp_code, $date_from, $date_to);
  $stmt->execute();
  $res = $stmt->get_result();

  $newStartDate = $date_from;
  $newEndDate   = $date_to;
  $newStartTime = $time_from ?: '08:00';
  $newEndTime   = $time_to ?: '17:00';

  while($res && ($r = $res->fetch_assoc())){
    $oldStartDate = $r['date_from'];
    $oldEndDate   = $r['date_to'];
    $oldStartTime = ($r['time_from'] ?: '08:00');
    $oldEndTime   = ($r['time_to'] ?: '17:00');

    // If date ranges overlap, do detailed same-day time checks when needed
    if($newStartDate === $newEndDate && $oldStartDate === $oldEndDate && $newStartDate === $oldStartDate){
      $ns = timeToMinutes($newStartTime);
      $ne = timeToMinutes($newEndTime);
      $os = timeToMinutes($oldStartTime);
      $oe = timeToMinutes($oldEndTime);

      if($ns === null || $ne === null || $os === null || $oe === null){
        $stmt->close();
        return ['has_overlap' => true, 'leave_id' => (int)$r['leave_id']];
      }

      if(!($ne <= $os || $ns >= $oe)){
        $stmt->close();
        return ['has_overlap' => true, 'leave_id' => (int)$r['leave_id']];
      }
    } else {
      // For multi-day overlaps, block directly
      $stmt->close();
      return ['has_overlap' => true, 'leave_id' => (int)$r['leave_id']];
    }
  }

  $stmt->close();
  return ['has_overlap' => false];
}

// =====================================================
// INPUTS
// =====================================================
$emp_id   = (int)($_SESSION['emp_id'] ?? 0);
$emp_code = (string)($_SESSION['emp_code'] ?? '');

if($emp_code === ''){
  $_SESSION['error'] = "Missing employee code session.";
  header("Location: employee_leave_apply.php");
  exit();
}

$leave_type_id = (int)($_POST['leave_type_id'] ?? 0);
$date_from = trim($_POST['date_from'] ?? '');
$time_from = trim($_POST['time_from'] ?? '');
$date_to   = trim($_POST['date_to'] ?? '');
$time_to   = trim($_POST['time_to'] ?? '');

$reason = trim($_POST['reason'] ?? '');
$other_leave_specify = trim($_POST['other_leave_specify'] ?? '');

$leave_without_pay = isset($_POST['leave_without_pay']) ? 1 : 0;
$early_departure   = isset($_POST['early_departure']) ? 1 : 0;

$arrange_classes_notified       = isset($_POST['arrange_classes_notified']) ? 1 : 0;
$arrange_classworks_left        = isset($_POST['arrange_classworks_left']) ? 1 : 0;
$arrange_location_of_classwork  = trim($_POST['arrange_location_of_classwork'] ?? '');

$supervisor_name = trim($_POST['supervisor_name'] ?? '');

// =====================================================
// VALIDATION
// =====================================================
if($leave_type_id <= 0 || !validDate($date_from) || !validDate($date_to)){
  $_SESSION['error'] = "Please complete required fields.";
  header("Location: employee_leave_apply.php");
  exit();
}

if(strtotime($date_to) < strtotime($date_from)){
  $_SESSION['error'] = "Date To cannot be earlier than Date From.";
  header("Location: employee_leave_apply.php");
  exit();
}

$time_from = ($time_from === '') ? null : $time_from;
$time_to   = ($time_to === '') ? null : $time_to;

if(!validTimeHM($time_from) || !validTimeHM($time_to)){
  $_SESSION['error'] = "Invalid time format.";
  header("Location: employee_leave_apply.php");
  exit();
}

// Working hours: 08:00 to 17:00
$workStart = 8 * 60;
$workEnd   = 17 * 60;

if($time_from !== null){
  $tfm = timeToMinutes($time_from);
  if($tfm === null || $tfm < $workStart || $tfm > $workEnd){
    $_SESSION['error'] = "Time From must be within working hours only (08:00 to 17:00).";
    header("Location: employee_leave_apply.php");
    exit();
  }
}

if($time_to !== null){
  $ttm = timeToMinutes($time_to);
  if($ttm === null || $ttm < $workStart || $ttm > $workEnd){
    $_SESSION['error'] = "Time To must be within working hours only (08:00 to 17:00).";
    header("Location: employee_leave_apply.php");
    exit();
  }
}

// If same day and both times are provided, ensure time_to >= time_from
if($date_from === $date_to && $time_from !== null && $time_to !== null){
  if(timeToMinutes($time_to) < timeToMinutes($time_from)){
    $_SESSION['error'] = "For the same date, Time To cannot be earlier than Time From.";
    header("Location: employee_leave_apply.php");
    exit();
  }
}

// Block Sundays anywhere in the range
if(dateRangeIncludesSunday($date_from, $date_to)){
  $_SESSION['error'] = "Leave request cannot include Sundays.";
  header("Location: employee_leave_apply.php");
  exit();
}

// compute working days only
$total_days = computeWorkingDaysInclusive($date_from, $date_to);
if($total_days <= 0){
  $_SESSION['error'] = "Selected leave period has no valid working day.";
  header("Location: employee_leave_apply.php");
  exit();
}

// overlap against APPROVED leave regardless of leave type
$overlap = overlapsApprovedLeave($conn, $emp_code, $date_from, $date_to, $time_from, $time_to);
if(!empty($overlap['error'])){
  $_SESSION['error'] = $overlap['error'];
  header("Location: employee_leave_apply.php");
  exit();
}
if(!empty($overlap['has_overlap'])){
  $_SESSION['error'] = "Leave request overlaps with an existing approved leave request.";
  header("Location: employee_leave_apply.php");
  exit();
}

// applicable year based on date_from
$year_applicable = (int)date('Y', strtotime($date_from));

// =====================================================
// LOAD LEAVE TYPE
// =====================================================
$stmt = $conn->prepare("
  SELECT is_unlimited, max_days, leave_name
  FROM tbl_leave_types
  WHERE leave_type_id=? AND is_active=1
  LIMIT 1
");
if(!$stmt){
  $_SESSION['error'] = "Server error: leave type lookup failed.";
  header("Location: employee_leave_apply.php");
  exit();
}
$stmt->bind_param("i", $leave_type_id);
$stmt->execute();
$type = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$type){
  $_SESSION['error'] = "Selected leave type is not available.";
  header("Location: employee_leave_apply.php");
  exit();
}

$is_unlimited = (int)($type['is_unlimited'] ?? 0);
$leave_name   = (string)($type['leave_name'] ?? 'Leave');

// max_days validation if configured
if($type['max_days'] !== null && $type['max_days'] !== ''){
  $max_days = (float)$type['max_days'];
  if($max_days > 0 && $total_days > $max_days){
    $_SESSION['error'] = "Requested leave exceeds the maximum allowed days for this leave type.";
    header("Location: employee_leave_apply.php");
    exit();
  }
}

// =====================================================
// CHECK LEAVE CREDITS IF NOT UNLIMITED
// =====================================================
if($is_unlimited !== 1){
  $cstmt = $conn->prepare("
    SELECT total_credits, used_credits, remaining_credits
    FROM tbl_leave_credits
    WHERE emp_code=? AND leave_type_id=? AND year_applicable=?
    LIMIT 1
  ");
  if(!$cstmt){
    $_SESSION['error'] = "Server error: leave credits lookup failed.";
    header("Location: employee_leave_apply.php");
    exit();
  }

  $cstmt->bind_param("sii", $emp_code, $leave_type_id, $year_applicable);
  $cstmt->execute();
  $credit = $cstmt->get_result()->fetch_assoc();
  $cstmt->close();

  $remaining = 0.0;
  if($credit && $credit['remaining_credits'] !== null){
    $remaining = (float)$credit['remaining_credits'];
  }

  if($total_days > $remaining){
    $_SESSION['error'] =
      "Leave request not saved. Requested {$total_days} day(s) exceeds your remaining credits ({$remaining}) for {$year_applicable}.";
    header("Location: employee_leave_apply.php");
    exit();
  }
}

// =====================================================
// GET EMPLOYEE INFO FOR EMAIL
// =====================================================
$employee_name  = $emp_code;
$employee_email = '';

$empstmt = $conn->prepare("
  SELECT emp_first_name, emp_middle_name, emp_last_name, email
  FROM tbl_employee
  WHERE emp_code=?
  LIMIT 1
");
if($empstmt){
  $empstmt->bind_param("s", $emp_code);
  $empstmt->execute();
  $emp = $empstmt->get_result()->fetch_assoc();
  $empstmt->close();

  if($emp){
    $full = trim(
      ($emp['emp_first_name'] ?? '') . ' ' .
      ($emp['emp_middle_name'] ?? '') . ' ' .
      ($emp['emp_last_name'] ?? '')
    );
    if($full !== ''){
      $employee_name = preg_replace('/\s+/', ' ', $full);
    }
    $employee_email = (string)($emp['email'] ?? '');
  }
}

// =====================================================
// INSERT LEAVE REQUEST
// =====================================================
$istmt = $conn->prepare("
  INSERT INTO tbl_leave_request
  (emp_code, leave_type_id, date_from, time_from, date_to, time_to, total_days,
   reason, other_leave_specify,
   leave_without_pay, early_departure,
   arrange_classes_notified, arrange_classworks_left, arrange_location_of_classwork,
   supervisor_name, status)
  VALUES
  (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')
");
if(!$istmt){
  $_SESSION['error'] = "Server error: failed to save leave request.";
  header("Location: employee_leave_apply.php");
  exit();
}

$istmt->bind_param(
  "sissssdssiiiiss",
  $emp_code,
  $leave_type_id,
  $date_from,
  $time_from,
  $date_to,
  $time_to,
  $total_days,
  $reason,
  $other_leave_specify,
  $leave_without_pay,
  $early_departure,
  $arrange_classes_notified,
  $arrange_classworks_left,
  $arrange_location_of_classwork,
  $supervisor_name
);

if($istmt->execute()){
  $leave_id = (int)$conn->insert_id;
  $istmt->close();

  // ===================================================
  // SEND EMAIL TO HR
  // ===================================================
  $sent_by = $emp_id;
  $hrRecipients = fetchHrRecipients($conn);

  if(count($hrRecipients) > 0 && class_exists('PHPMailer\PHPMailer\PHPMailer')){
    $subject = "New Leave Request Submitted - {$employee_name}";
    $body  = "<p>Good day,</p>";
    $body .= "<p>A new leave request has been submitted in the HRIS.</p>";
    $body .= "<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; width:100%; max-width:800px;'>";
    $body .= "<tr><td style='width:220px;'><strong>Employee</strong></td><td>".h($employee_name)."</td></tr>";
    $body .= "<tr><td><strong>Employee Code</strong></td><td>".h($emp_code)."</td></tr>";
    $body .= "<tr><td><strong>Leave Type</strong></td><td>".h($leave_name)."</td></tr>";
    $body .= "<tr><td><strong>Date From</strong></td><td>".h($date_from)."</td></tr>";
    $body .= "<tr><td><strong>Time From</strong></td><td>".h($time_from ?? '-')."</td></tr>";
    $body .= "<tr><td><strong>Date To</strong></td><td>".h($date_to)."</td></tr>";
    $body .= "<tr><td><strong>Time To</strong></td><td>".h($time_to ?? '-')."</td></tr>";
    $body .= "<tr><td><strong>Total Working Days</strong></td><td>".h($total_days)."</td></tr>";
    $body .= "<tr><td><strong>Leave Without Pay</strong></td><td>".($leave_without_pay ? 'Yes' : 'No')."</td></tr>";
    $body .= "<tr><td><strong>Early Departure</strong></td><td>".($early_departure ? 'Yes' : 'No')."</td></tr>";
    $body .= "<tr><td><strong>Arrange Classes Notified</strong></td><td>".($arrange_classes_notified ? 'Yes' : 'No')."</td></tr>";
    $body .= "<tr><td><strong>Arrange Classworks Left</strong></td><td>".($arrange_classworks_left ? 'Yes' : 'No')."</td></tr>";
    $body .= "<tr><td><strong>Location of Classwork</strong></td><td>".h($arrange_location_of_classwork !== '' ? $arrange_location_of_classwork : '-')."</td></tr>";
    $body .= "<tr><td><strong>Supervisor Name</strong></td><td>".h($supervisor_name !== '' ? $supervisor_name : '-')."</td></tr>";
    $body .= "<tr><td><strong>Other Leave Specify</strong></td><td>".h($other_leave_specify !== '' ? $other_leave_specify : '-')."</td></tr>";
    $body .= "<tr><td><strong>Reason</strong></td><td>".nl2br(h($reason !== '' ? $reason : '-'))."</td></tr>";
    $body .= "<tr><td><strong>Status</strong></td><td>PENDING</td></tr>";
    $body .= "</table>";
    $body .= "<p style='margin-top:12px;'>Please login to HRIS to review and process this request.</p>";

    $recipientEmails = [];
    foreach($hrRecipients as $r){
      if(isValidEmail($r['recipient_email'])){
        $recipientEmails[] = $r['recipient_email'];
      }
    }

    if(count($recipientEmails) > 0){
      try{
        $mail = makeMailer();

        foreach($hrRecipients as $r){
          if(isValidEmail($r['recipient_email'])){
            $mail->addAddress($r['recipient_email'], $r['recipient_name'] ?? '');
          }
        }

        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = "A new leave request has been submitted by {$employee_name} ({$emp_code}). Leave Type: {$leave_name}. Date From: {$date_from}. Date To: {$date_to}. Total Working Days: {$total_days}. Status: PENDING.";

        $mail->send();

        logMail(
          $conn,
          'LEAVE_REQUEST',
          'HR',
          implode(',', $recipientEmails),
          $subject,
          'SENT',
          null,
          [
            'leave_id'       => $leave_id,
            'emp_code'       => $emp_code,
            'employee_name'  => $employee_name,
            'leave_type_id'  => $leave_type_id,
            'leave_type'     => $leave_name,
            'date_from'      => $date_from,
            'date_to'        => $date_to,
            'total_days'     => $total_days
          ],
          $sent_by
        );
      }catch(Exception $e){
        logMail(
          $conn,
          'LEAVE_REQUEST',
          'HR',
          implode(',', $recipientEmails),
          $subject,
          'FAILED',
          $e->getMessage(),
          [
            'leave_id'       => $leave_id,
            'emp_code'       => $emp_code,
            'employee_name'  => $employee_name,
            'leave_type_id'  => $leave_type_id,
            'leave_type'     => $leave_name,
            'date_from'      => $date_from,
            'date_to'        => $date_to,
            'total_days'     => $total_days
          ],
          $sent_by
        );
      }
    } else {
      logMail(
        $conn,
        'LEAVE_REQUEST',
        'HR',
        '',
        'New Leave Request Submitted',
        'FAILED',
        'No valid active HR recipient emails found',
        [
          'leave_id'       => $leave_id,
          'emp_code'       => $emp_code,
          'employee_name'  => $employee_name
        ],
        $sent_by
      );
    }
  } else {
    logMail(
      $conn,
      'LEAVE_REQUEST',
      'HR',
      '',
      'New Leave Request Submitted',
      'FAILED',
      (count($hrRecipients) === 0 ? 'No active HR recipients found' : 'PHPMailer not found'),
      [
        'emp_code'      => $emp_code,
        'employee_name' => $employee_name
      ],
      $emp_id
    );
  }

  $_SESSION['success'] = "Leave request submitted successfully.";
  header("Location: employee_leave.php?filter=PENDING");
  exit();
}

$istmt->close();
$_SESSION['error'] = "Failed to submit leave request.";
header("Location: employee_leave_apply.php");
exit();