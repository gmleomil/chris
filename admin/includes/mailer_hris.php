<?php
// admin/includes/mailer_hris.php

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
  require __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/phpmailer/PHPMailerAutoload.php')) {
  require __DIR__ . '/phpmailer/PHPMailerAutoload.php';
} else {
  throw new Exception("PHPMailer not found. Please install via composer or add includes/phpmailer/PHPMailerAutoload.php.");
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
  $mail->CharSet = 'UTF-8';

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