<?php
include 'includes/conn.php';
session_start();

if (!isset($_SESSION['emp_id'])) {
    $_SESSION['error'] = 'Please log in first.';
    header('location: emp_login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['agree'])) {
    $_SESSION['error'] = 'You must agree to the Data Privacy Agreement to continue.';
    header('location: privacy_consent.php');
    exit();
}

$emp_id = (int)$_SESSION['emp_id'];
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

$stmt = $conn->prepare("
    UPDATE tbl_employee
    SET privacy_accepted = 1,
        privacy_accepted_at = NOW(),
        privacy_ip = ?
    WHERE emp_id = ?
    LIMIT 1
");

if (!$stmt) {
    $_SESSION['error'] = 'Server error (prepare failed).';
    header('location: privacy_consent.php');
    exit();
}

$stmt->bind_param("si", $ip, $emp_id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    $_SESSION['privacy_pending'] = 0;
    $_SESSION['success'] = 'Data Privacy Agreement accepted.';
    header('location: employee_dashboard.php');
    exit();
} else {
    $_SESSION['error'] = 'Unable to save your Data Privacy Agreement.';
    header('location: privacy_consent.php');
    exit();
}
?>