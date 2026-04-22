<?php
include 'includes/session.php';
include 'includes/audit_log.php';

date_default_timezone_set('Asia/Manila');

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
  require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/includes/phpmailer/PHPMailerAutoload.php')) {
  require __DIR__ . '/includes/phpmailer/PHPMailerAutoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function back($msg, $type='error'){
  $_SESSION[$type] = $msg;
  header("Location: coe_requests_admin.php?status=PENDING");
  exit;
}

function esc_html($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function isValidEmail($email){
  return ($email && filter_var($email, FILTER_VALIDATE_EMAIL));
}

function computeTurnaroundMetrics($requested_at, $processed_at = null){
  $result = ['hours'=>null, 'days'=>null];

  if(empty($requested_at)){
    return $result;
  }

  try{
    $start = new DateTime((string)$requested_at);
    $end   = !empty($processed_at) ? new DateTime((string)$processed_at) : new DateTime();

    $seconds = $end->getTimestamp() - $start->getTimestamp();
    if($seconds < 0) $seconds = 0;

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

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  back('Invalid request.');
}

$coe_id = isset($_POST['coe_id']) ? (int)$_POST['coe_id'] : 0;
$uid    = (int)($user['ua_id'] ?? 0);

if($coe_id <= 0){
  back('Invalid request.');
}

if($uid <= 0){
  back('Approver not detected.');
}

$checkTbl = $conn->query("SHOW TABLES LIKE 'tbl_coe_requests'");
if(!$checkTbl || $checkTbl->num_rows === 0){
  back('COE request table not found.');
}

$hasRequestedAt = hasColumn($conn, 'tbl_coe_requests', 'requested_at');
$hasApprovedBy = hasColumn($conn, 'tbl_coe_requests', 'approved_by');
$hasApprovedAt = hasColumn($conn, 'tbl_coe_requests', 'approved_at');
$hasTurnaroundHours = hasColumn($conn, 'tbl_coe_requests', 'turnaround_hours');
$hasTurnaroundDays = hasColumn($conn, 'tbl_coe_requests', 'turnaround_days');
$hasFilePath = hasColumn($conn, 'tbl_coe_requests', 'file_path');

$selectExtra = '';
if($hasRequestedAt) $selectExtra .= ", r.requested_at";
if($hasApprovedBy)  $selectExtra .= ", r.approved_by";
if($hasApprovedAt)  $selectExtra .= ", r.approved_at";
if($hasFilePath)    $selectExtra .= ", r.file_path";

$stmt = $conn->prepare("
  SELECT
    r.coe_id,
    r.emp_code,
    r.purpose,
    r.remarks,
    r.status
    {$selectExtra},
    e.emp_id,
    e.emp_first_name,
    e.emp_middle_name,
    e.emp_last_name,
    e.email,
    e.is_active
  FROM tbl_coe_requests r
  LEFT JOIN tbl_employee e ON e.emp_code = r.emp_code
  WHERE r.coe_id=? AND r.status='PENDING'
  LIMIT 1
");
if(!$stmt){
  back('Failed to load request.');
}
$stmt->bind_param("i", $coe_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$req){
  back('Request not found or already processed.');
}

if(strcasecmp(trim((string)($req['is_active'] ?? '')), 'Active') !== 0){
  back('Employee is not active.');
}

$emp_id   = (int)($req['emp_id'] ?? 0);
$emp_code = (string)($req['emp_code'] ?? '');
$email    = trim((string)($req['email'] ?? ''));

$fullName = trim(
  ($req['emp_first_name'] ?? '') . ' ' .
  ($req['emp_middle_name'] ?? '') . ' ' .
  ($req['emp_last_name'] ?? '')
);
$fullName = preg_replace('/\s+/', ' ', $fullName);

if($emp_id <= 0){
  back('Employee record not found.');
}

$requested_at = $hasRequestedAt ? ($req['requested_at'] ?? null) : null;
$processed_at = date('Y-m-d H:i:s');
$metrics = computeTurnaroundMetrics($requested_at, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

$setParts = ["status='APPROVED'"];
$params = [];
$types = '';

if($hasApprovedBy){
  $setParts[] = "approved_by=?";
  $params[] = $uid;
  $types .= 'i';
}
if($hasApprovedAt){
  $setParts[] = "approved_at=?";
  $params[] = $processed_at;
  $types .= 's';
}
if($hasTurnaroundHours){
  $setParts[] = "turnaround_hours=?";
  $params[] = $turnaround_hours;
  $types .= 'd';
}
if($hasTurnaroundDays){
  $setParts[] = "turnaround_days=?";
  $params[] = $turnaround_days;
  $types .= 'd';
}
// keep file_path null/unchanged since no file is being generated

$params[] = $coe_id;
$types .= 'i';

$sql = "UPDATE tbl_coe_requests SET ".implode(', ', $setParts)." WHERE coe_id=?";
$stmt = $conn->prepare($sql);
if(!$stmt){
  back('Failed to update COE request.');
}
$stmt->bind_param($types, ...$params);

if(!$stmt->execute()){
  $stmt->close();
  back('Failed to approve COE request.');
}
$stmt->close();

$subject = "Certificate of Employment Request Approved";
$emailSent = false;

if(class_exists('PHPMailer\PHPMailer\PHPMailer') && isValidEmail($email)){
  try{
    $mail = makeMailer();
    $mail->addAddress($email, $fullName);
    $mail->Subject = $subject;
    $mail->Body = "
      <p>Good day <strong>".esc_html($fullName)."</strong>,</p>
      <p>Your request for <strong>Certificate of Employment</strong> has been <strong>approved</strong>.</p>
      <p>Your document is now <strong>ready for pickup</strong> at the <strong>HR Office</strong>.</p>
      <p>Please claim it during office hours.</p>
      <p>Purpose: <strong>".esc_html($req['purpose'] ?? '-')."</strong></p>
      <p>Thank you.</p>
    ";
    $mail->AltBody = "Your request for Certificate of Employment has been approved and is ready for pickup at the HR Office.";
    $mail->send();
    $emailSent = true;

    logMail(
      $conn,
      'COE_REQUEST',
      'EMPLOYEE',
      $email,
      $subject,
      'SENT',
      null,
      [
        'coe_id' => $coe_id,
        'emp_code' => $emp_code,
        'employee_name' => $fullName,
        'notice_type' => 'READY_FOR_PICKUP',
        'purpose' => $req['purpose'] ?? ''
      ],
      $uid
    );
  } catch(Exception $e){
    logMail(
      $conn,
      'COE_REQUEST',
      'EMPLOYEE',
      $email,
      $subject,
      'FAILED',
      $e->getMessage(),
      [
        'coe_id' => $coe_id,
        'emp_code' => $emp_code,
        'employee_name' => $fullName,
        'notice_type' => 'READY_FOR_PICKUP',
        'purpose' => $req['purpose'] ?? ''
      ],
      $uid
    );
  }
} else {
  logMail(
    $conn,
    'COE_REQUEST',
    'EMPLOYEE',
    (string)$email,
    $subject,
    'FAILED',
    'Missing or invalid employee email, or PHPMailer not found',
    [
      'coe_id' => $coe_id,
      'emp_code' => $emp_code,
      'employee_name' => $fullName,
      'notice_type' => 'READY_FOR_PICKUP',
      'purpose' => $req['purpose'] ?? ''
    ],
    $uid
  );
}

$desc = "Approved COE request #{$coe_id} for {$emp_code}";
if($fullName !== '') $desc .= " ({$fullName})";
if($turnaround_hours !== null) $desc .= " | Turnaround: {$turnaround_hours} hrs";
$desc .= " | Ready for pickup at HR Office";
auditLog($conn, 'COE_REQUEST', 'APPROVE', (string)$coe_id, $desc);

if($emailSent){
  $_SESSION['success'] = "COE approved. Employee was notified to claim it at the HR Office.";
} else {
  $_SESSION['success'] = "COE approved, but email notification failed or employee email is missing.";
}

header("Location: coe_requests_admin.php?status=PENDING");
exit;
?>