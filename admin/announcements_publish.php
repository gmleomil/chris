<?php
include 'includes/session.php';
include 'includes/timezone.php';

$ann_id = (int)($_GET['id'] ?? 0);
if($ann_id<=0){
  $_SESSION['error']="Invalid announcement.";
  header("Location: announcements.php"); exit;
}

$sent_by = (int)($user['ua_id'] ?? 0);

// Load announcement
$st = $conn->prepare("SELECT * FROM tbl_announcements WHERE ann_id=? LIMIT 1");
$st->bind_param("i",$ann_id);
$st->execute();
$ann = $st->get_result()->fetch_assoc();
$st->close();

if(!$ann){
  $_SESSION['error']="Announcement not found.";
  header("Location: announcements.php"); exit;
}
if(($ann['ann_status'] ?? '') !== 'DRAFT'){
  $_SESSION['error']="Announcement already published.";
  header("Location: announcements.php"); exit;
}

// Helper: detect active employees column style
function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}
function activeWhere($conn){
  if(hasColumn($conn,'tbl_employee','is_active')){
    return "(is_active=1 OR is_active='1' OR is_active='Active' OR is_active='Yes')";
  }
  if(hasColumn($conn,'tbl_employee','emp_status')){
    return "emp_status='Active'";
  }
  return "1=1"; // fallback
}

// Determine recipients:
// If tbl_announcement_recipients has rows => SELECTED
// else => ALL active employees
$recipients = [];
$isSelected = false;

$qr = $conn->prepare("
  SELECT r.emp_id, e.email, e.emp_first_name, e.emp_last_name, e.emp_code
  FROM tbl_announcement_recipients r
  JOIN tbl_employee e ON e.emp_id=r.emp_id
  WHERE r.ann_id=?
");
$qr->bind_param("i",$ann_id);
$qr->execute();
$rs = $qr->get_result();
while($r=$rs->fetch_assoc()) $recipients[] = $r;
$qr->close();

if(count($recipients) > 0){
  $isSelected = true;
} else {
  $where = activeWhere($conn);
  $qall = $conn->query("
    SELECT emp_id, email, emp_first_name, emp_last_name, emp_code
    FROM tbl_employee
    WHERE {$where} AND email<>'' AND email IS NOT NULL
    ORDER BY emp_last_name, emp_first_name
  ");
  if($qall){ while($r=$qall->fetch_assoc()) $recipients[]=$r; }
}

// Publish first
$conn->begin_transaction();
try{
  $up = $conn->prepare("UPDATE tbl_announcements SET ann_status='PUBLISHED' WHERE ann_id=? LIMIT 1");
  $up->bind_param("i",$ann_id);
  $up->execute();
  $up->close();
  $conn->commit();
}catch(Exception $e){
  $conn->rollback();
  $_SESSION['error'] = "Failed to publish announcement.";
  header("Location: announcements.php"); exit;
}

// Email blast (optional)
$sent=0; $failed=0; $skipped=0;

if((int)($ann['ann_is_email'] ?? 0) === 1){
  try{
    require_once __DIR__ . '/includes/mailer_hris.php';
  }catch(Exception $e){
    $_SESSION['error'] = "Published, but email not sent: ".$e->getMessage();
    header("Location: announcements.php"); exit;
  }

  $subject = "[C-HRIS Announcement] " . ($ann['ann_title'] ?? '');

  $safeTitle = htmlspecialchars($ann['ann_title'] ?? '', ENT_QUOTES, 'UTF-8');
  $safeBody  = nl2br(htmlspecialchars($ann['ann_body'] ?? '', ENT_QUOTES, 'UTF-8'));
  $priority  = htmlspecialchars($ann['ann_priority'] ?? 'NORMAL', ENT_QUOTES, 'UTF-8');

  $bodyHtml  = "<p>Good day,</p>";
  $bodyHtml .= "<p><strong>Announcement:</strong> {$safeTitle}</p>";
  $bodyHtml .= "<p><strong>Priority:</strong> {$priority}</p>";
  $bodyHtml .= "<hr>";
  $bodyHtml .= "<div style='font-family:Arial,sans-serif;font-size:14px;line-height:1.6'>{$safeBody}</div>";
  $bodyHtml .= "<hr>";
  $bodyHtml .= "<p style='font-size:12px;color:#666'>This is an automated message from C-HRIS.</p>";

  $attachmentFile = null;
  if(!empty($ann['attachment_path'])){
    $candidate = __DIR__ . '/' . ltrim($ann['attachment_path'], '/');
    if(is_file($candidate)) $attachmentFile = $candidate;
  }

  $i = 0;
  foreach($recipients as $emp){
    $email = trim($emp['email'] ?? '');
    $empId = (int)($emp['emp_id'] ?? 0);

    if(!isValidEmail($email)){
      $skipped++;
      logMail($conn, 'ANNOUNCEMENT', 'EMPLOYEE', (string)$email, $subject, 'FAILED',
        'Missing/invalid employee email',
        ['ann_id'=>$ann_id,'emp_id'=>$empId,'mode'=>$isSelected?'SELECTED':'ALL'],
        $sent_by
      );
      continue;
    }

    $empName = trim(($emp['emp_first_name'] ?? '').' '.($emp['emp_last_name'] ?? ''));
    $empCode = (string)($emp['emp_code'] ?? '');

    try{
      $mail = makeMailer();
      $mail->addAddress($email, $empName);
      $mail->Subject = $subject;
      $mail->Body    = $bodyHtml;
      $mail->AltBody = "C-HRIS Announcement: ".($ann['ann_title'] ?? '')."\n\n".($ann['ann_body'] ?? '');

      if($attachmentFile){
        $mail->addAttachment($attachmentFile);
      }

      $mail->send();
      $sent++;

      logMail($conn, 'ANNOUNCEMENT', 'EMPLOYEE', $email, $subject, 'SENT', null,
        ['ann_id'=>$ann_id,'emp_id'=>$empId,'emp_code'=>$empCode,'mode'=>$isSelected?'SELECTED':'ALL'],
        $sent_by
      );
    }catch(Exception $e){
      $failed++;
      logMail($conn, 'ANNOUNCEMENT', 'EMPLOYEE', $email, $subject, 'FAILED', $e->getMessage(),
        ['ann_id'=>$ann_id,'emp_id'=>$empId,'emp_code'=>$empCode,'mode'=>$isSelected?'SELECTED':'ALL'],
        $sent_by
      );
    }

    $i++;
    if($i % 25 === 0){
      usleep(300000); // 0.3s pause every 25 emails
    }
  }
}

$modeLabel = $isSelected ? "SELECTED employees" : "ALL employees";
if((int)($ann['ann_is_email'] ?? 0) === 1){
  $_SESSION['success'] = "Published ({$modeLabel}). Email sent: {$sent}. Failed: {$failed}. Skipped: {$skipped}.";
} else {
  $_SESSION['success'] = "Published ({$modeLabel}). (Email option OFF)";
}

header("Location: announcements.php");
exit;