<?php
include 'includes/session.php';

// PHPMailer include (support common setups)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
  require __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/includes/phpmailer/PHPMailerAutoload.php')) {
  require __DIR__ . '/includes/phpmailer/PHPMailerAutoload.php';
} else {
  $_SESSION['error'] = "PHPMailer not found. Please install via composer or add PHPMailerAutoload.php.";
  header("Location: documents_expiry_dashboard.php");
  exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function isValidEmail($email){
  return ($email && filter_var($email, FILTER_VALIDATE_EMAIL));
}

function makeMailer(){
  $mail = new PHPMailer(true);

  // === YOUR SMTP CONFIG (GMAIL) ===
  $mail->isSMTP();
  $mail->Host = 'smtp.gmail.com';
  $mail->SMTPAuth = true;
  $mail->Username = 'cronasia.info@cfci.ph.education';
  $mail->Password = 'hcak cmoq arbf duwe'; // Gmail App Password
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
  $stmt->bind_param("sssssssi", $context, $rtype, $email, $subject, $status, $error, $meta_json, $sent_by);
  $stmt->execute();
  $stmt->close();
}

function buildTable($title, $rows){
  if(count($rows) === 0) return "<p><strong>{$title}:</strong> None</p>";
  $html = "<h3 style='margin:10px 0'>{$title} (".count($rows).")</h3>";
  $html .= "<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; width:100%'>";
  $html .= "<thead><tr>
      <th>Employee</th><th>BIO No.</th><th>Type</th><th>Doc No.</th><th>Expiry Date</th>
    </tr></thead><tbody>";
  foreach($rows as $r){
    $emp = htmlspecialchars($r['emp_last_name'].', '.$r['emp_first_name']);
    $bio = htmlspecialchars($r['emp_code']);
    $type = htmlspecialchars($r['doc_type_name']);
    $no = htmlspecialchars($r['doc_number'] ?? '');
    $ex = htmlspecialchars($r['expiry_date']);
    $html .= "<tr><td>{$emp}</td><td>{$bio}</td><td>{$type}</td><td>{$no}</td><td>{$ex}</td></tr>";
  }
  $html .= "</tbody></table>";
  return $html;
}

$send_to_hr       = isset($_POST['send_to_hr']) ? 1 : 0;
$send_to_employee = isset($_POST['send_to_employee']) ? 1 : 0;

$sent_by = isset($user['ua_id']) ? (int)$user['ua_id'] : (isset($_SESSION['admin']) ? (int)$_SESSION['admin'] : 0);

if($send_to_hr === 0 && $send_to_employee === 0){
  $_SESSION['error'] = "Please select at least one recipient option (HR and/or Employee).";
  header("Location: documents_expiry_dashboard.php");
  exit();
}

$today = date('Y-m-d');
$in30  = date('Y-m-d', strtotime('+30 days'));

// Get expiring docs
$expiring = [];
$stmt = $conn->prepare("
  SELECT d.doc_id, d.emp_id, e.emp_code, e.emp_first_name, e.emp_last_name, e.email,
         t.doc_type_name, d.doc_number, d.expiry_date
  FROM tbl_employee_documents d
  INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  WHERE e.is_active='Active'
    AND d.is_active=1
    AND t.is_active=1
    AND d.expiry_date IS NOT NULL
    AND d.expiry_date <> ''
    AND d.expiry_date >= ?
    AND d.expiry_date <= ?
  ORDER BY d.expiry_date ASC
");
$stmt->bind_param("ss", $today, $in30);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()) $expiring[] = $row;
$stmt->close();

// Get expired docs
$expired = [];
$stmt = $conn->prepare("
  SELECT d.doc_id, d.emp_id, e.emp_code, e.emp_first_name, e.emp_last_name, e.email,
         t.doc_type_name, d.doc_number, d.expiry_date
  FROM tbl_employee_documents d
  INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  WHERE e.is_active='Active'
    AND d.is_active=1
    AND t.is_active=1
    AND d.expiry_date IS NOT NULL
    AND d.expiry_date <> ''
    AND d.expiry_date < ?
  ORDER BY d.expiry_date ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()) $expired[] = $row;
$stmt->close();

$expCount = count($expiring);
$exdCount = count($expired);

if($expCount === 0 && $exdCount === 0){
  $_SESSION['success'] = "No expiring/expired documents found. No emails sent.";
  header("Location: documents_expiry_dashboard.php");
  exit();
}

$sentHR = 0;
$sentEmp = 0;
$fail = 0;

// -------------------
// 1) SEND TO HR (one email with full list)
// -------------------
if($send_to_hr === 1){
  $hrRecipients = [];
  $q = $conn->query("SELECT recipient_email, recipient_name
                     FROM tbl_hris_notification_recipients
                     WHERE is_active=1 AND recipient_type='HR'
                     ORDER BY recipient_email ASC");
  if($q){
    while($r = $q->fetch_assoc()) $hrRecipients[] = $r;
  }

  if(count($hrRecipients) === 0){
    $_SESSION['error'] = "No active HR recipients found. Please add recipients first.";
    header("Location: notification_recipients.php");
    exit();
  }

  $subject = "HRIS Document Expiry Alert: {$expCount} expiring / {$exdCount} expired";
  $body  = "<p>Good day,</p>";
  $body .= "<p>This is an automated HRIS notification for employee compliance documents.</p>";
  $body .= buildTable("Expiring within 30 days", $expiring);
  $body .= buildTable("Already expired", $expired);
  $body .= "<p style='margin-top:12px;'>Please login to HRIS to review and take action.</p>";

  try{
    $mail = makeMailer();
    foreach($hrRecipients as $r){
      if(isValidEmail($r['recipient_email'])){
        $mail->addAddress($r['recipient_email'], $r['recipient_name'] ?? '');
      }
    }
    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->AltBody = "HRIS expiry alert: {$expCount} expiring / {$exdCount} expired. Please login to HRIS to review.";

    $mail->send();
    $sentHR++;

    logMail($conn, 'DOC_EXPIRY', 'HR',
      implode(',', array_map(fn($x)=>$x['recipient_email'], $hrRecipients)),
      $subject, 'SENT', null,
      ['expiring'=>$expCount,'expired'=>$exdCount],
      $sent_by
    );
  }catch(Exception $e){
    $fail++;
    logMail($conn, 'DOC_EXPIRY', 'HR', 'MULTI', $subject, 'FAILED', $e->getMessage(),
      ['expiring'=>$expCount,'expired'=>$exdCount], $sent_by
    );
  }
}

// -------------------
// 2) SEND TO EMPLOYEES (per employee grouped)
// -------------------
if($send_to_employee === 1){
  $byEmp = [];

  foreach($expiring as $r){
    $byEmp[$r['emp_id']]['info'] = $r;
    $byEmp[$r['emp_id']]['expiring'][] = $r;
  }
  foreach($expired as $r){
    $byEmp[$r['emp_id']]['info'] = $r;
    $byEmp[$r['emp_id']]['expired'][] = $r;
  }

  foreach($byEmp as $empId => $pack){
    $email = $pack['info']['email'] ?? '';
    if(!isValidEmail($email)){
      $fail++;
      logMail($conn, 'DOC_EXPIRY', 'EMPLOYEE', (string)$email, 'HRIS Document Expiry Alert',
        'FAILED', 'Missing/invalid employee email',
        ['emp_id'=>$empId], $sent_by
      );
      continue;
    }

    $empName = trim(($pack['info']['emp_first_name'] ?? '').' '.($pack['info']['emp_last_name'] ?? ''));
    $bio = $pack['info']['emp_code'] ?? '';

    $subject = "HRIS Compliance Reminder: Document Expiry Notice";
    $body  = "<p>Good day <strong>".htmlspecialchars($empName)."</strong>,</p>";
    $body .= "<p>This is a reminder that some of your compliance/credential documents are expiring or already expired.</p>";
    $body .= "<p><strong>BIO No.:</strong> ".htmlspecialchars($bio)."</p>";

    $expRows = $pack['expiring'] ?? [];
    $exdRows = $pack['expired'] ?? [];

    $body .= buildTable("Expiring within 30 days", $expRows);
    $body .= buildTable("Already expired", $exdRows);
    $body .= "<p style='margin-top:12px;'>Please coordinate with HR for renewal/submission.</p>";

    try{
      $mail = makeMailer();
      $mail->addAddress($email, $empName);
      $mail->Subject = $subject;
      $mail->Body    = $body;
      $mail->AltBody = "HRIS Compliance Reminder. Please coordinate with HR for document renewal/submission.";
      $mail->send();
      $sentEmp++;

      logMail($conn, 'DOC_EXPIRY', 'EMPLOYEE', $email, $subject, 'SENT', null,
        ['emp_id'=>$empId,'expiring'=>count($expRows),'expired'=>count($exdRows)], $sent_by
      );
    }catch(Exception $e){
      $fail++;
      logMail($conn, 'DOC_EXPIRY', 'EMPLOYEE', $email, $subject, 'FAILED', $e->getMessage(),
        ['emp_id'=>$empId], $sent_by
      );
    }
  }
}

$_SESSION['success'] = "Email process complete. HR sent: {$sentHR}. Employees sent: {$sentEmp}. Failed: {$fail}.";
header("Location: documents_expiry_dashboard.php");
exit();
