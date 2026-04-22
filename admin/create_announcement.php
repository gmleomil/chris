<?php
include 'includes/session.php';
require 'vendor/autoload.php'; // Include PHPMailer autoload file
use PHPMailer\PHPMailer\PHPMailer;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $announcement_title = $_POST['announcement_title'];
    $announcement_date = $_POST['announcement_date'];
    $announcement_content = $_POST['announcement_content'];

    // Insert the announcement into the database
    $sql = "INSERT INTO tbl_announcements (title, date, content) 
            VALUES ('$announcement_title', '$announcement_date', '$announcement_content')";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['success'] = "Announcement posted successfully!";
        
        // Fetch active email addresses of teachers
        $email_sql = "SELECT email FROM tbl_employee WHERE is_active = 'Active'";
        $email_result = $conn->query($email_sql);

        // Check if there are active emails available
        if ($email_result->num_rows > 0) {
            $mail = new PHPMailer(true); // Create a new PHPMailer instance
            $emailCount = 0; // Counter for the number of emails sent

            try {
                // Server settings for PHPMailer
                $mail->isSMTP();  // Send using SMTP
                $mail->Host = 'smtp.gmail.com';  // SMTP server (e.g., Gmail, your server, etc.)
                $mail->SMTPAuth = true;
                $mail->Username = 'cronasia.info@cfci.ph.education';  // SMTP username
                $mail->Password = 'hcak cmoq arbf duwe';  // SMTP password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Sender's email
                $mail->setFrom('cronasia.info@cfci.ph.education', 'Cronasia Information');
                $mail->Subject = "New Announcement: $announcement_title";

                // Body of the email
                $body = "<h3>New Announcement:</h3><p><strong>$announcement_title</strong></p><p>$announcement_content</p>";

                // Loop through all the active teachers' emails and send the announcement
                while ($row = $email_result->fetch_assoc()) {
                    $email = $row['email'];

                    // Validate email format before sending
                    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $mail->addAddress($email);  // Add each teacher's email address

                        // Set the email content
                        $mail->isHTML(true); // Set email format to HTML
                        $mail->Body = $body;

                        // Send the email
                        $mail->send();
                        $emailCount++; // Increment email sent counter

                        // Clear all addresses for the next email
                        $mail->clearAddresses();
                    }
                }

                // Success message including the number of emails sent
                $_SESSION['success'] .= " Emails sent to $emailCount teachers.";
            } catch (Exception $e) {
                // Handle PHPMailer errors
                $_SESSION['error'] = "Announcement posted, but there was an issue sending emails. Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            // No active email addresses found
            $_SESSION['error'] = "No active email addresses found to send the announcement.";
        }
    } else {
        $_SESSION['error'] = "Error posting announcement: " . $conn->error;
    }

    // Redirect to the announcement page
    header('Location: announcement.php');
    exit();
}
?>
