<?php
/**
 * HRIS SMTP Configuration
 * Cronasia Foundation College, Inc.
 * Used by PHPMailer for email notifications
 */

// ===============================
// SMTP SERVER CONFIGURATION
// ===============================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls'); // Use 'tls' for Gmail (STARTTLS)
define('SMTP_AUTH', true);

// ===============================
// SMTP AUTHENTICATION
// ===============================
define('SMTP_USERNAME', 'cronasia.info@cfci.ph.education');
define('SMTP_PASSWORD', 'hcak cmoq arbf duwe'); // Gmail App Password

// ===============================
// SENDER INFORMATION
// ===============================
define('MAIL_FROM_EMAIL', 'cronasia.info@cfci.ph.education');
define('MAIL_FROM_NAME', 'Cronasia Information');

// ===============================
// OPTIONAL SETTINGS
// ===============================
// Set to true only if you want to see debug output
define('SMTP_DEBUG_MODE', false); // true = show debug info
define('SMTP_TIMEOUT', 30);       // seconds

// ===============================
// MAILER FACTORY FUNCTION
// ===============================
function hrisMailer(){

    // Make sure PHPMailer is loaded
    if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    } else {
        // Fallback if not namespaced
        $mail = new PHPMailer(true);
    }

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = SMTP_AUTH;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port       = SMTP_PORT;
    $mail->Timeout    = SMTP_TIMEOUT;

    if (SMTP_DEBUG_MODE) {
        $mail->SMTPDebug = 2;
    } else {
        $mail->SMTPDebug = 0;
    }

    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    return $mail;
}
