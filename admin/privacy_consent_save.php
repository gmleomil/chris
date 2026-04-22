<?php
include 'includes/conn.php';
session_start();

if(!isset($_SESSION['admin'])){
    header('location: index.php');
    exit();
}

if(!isset($_POST['agree'])){
    $_SESSION['error'] = 'You must agree to continue.';
    header('location: privacy_consent.php');
    exit();
}

$admin_id = (int)$_SESSION['admin'];
$ip = $_SERVER['REMOTE_ADDR'];

$stmt = $conn->prepare("
    UPDATE tbl_user_account
    SET 
        privacy_accepted = 1,
        privacy_accepted_at = NOW(),
        privacy_ip = ?
    WHERE ua_id = ?
");

if($stmt){
    $stmt->bind_param("si", $ip, $admin_id);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['success'] = 'Privacy agreement accepted.';
header('location: home.php');
exit();
?>