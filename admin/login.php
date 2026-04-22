<?php
session_start();
include 'includes/conn.php';

if(isset($_POST['login'])){

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if($username === '' || $password === ''){
        $_SESSION['error'] = 'Input admin credentials first';
        header('location: index.php');
        exit();
    }

    $stmt = $conn->prepare("
        SELECT
            ua_id,
            ua_user_name,
            ua_password,
            ua_log_status,
            privacy_accepted
        FROM tbl_user_account
        WHERE ua_user_name = ?
          AND ua_log_status = 'Active'
        LIMIT 1
    ");

    if(!$stmt){
        $_SESSION['error'] = 'Server error (prepare failed).';
        header('location: index.php');
        exit();
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if(!$row){
        $_SESSION['error'] = 'Cannot find account with the username or account not active.';
        header('location: index.php');
        exit();
    }

    // Current system appears to use plain-text password comparison
    if($password === (string)$row['ua_password']){

        $_SESSION['admin'] = (int)$row['ua_id'];
        $_SESSION['privacy_pending_admin'] = ((int)($row['privacy_accepted'] ?? 0) !== 1) ? 1 : 0;

        if((int)($row['privacy_accepted'] ?? 0) !== 1){
            header('location: privacy_consent.php');
            exit();
        }

        header('location: home.php');
        exit();

    } else {
        $_SESSION['error'] = 'Incorrect password';
        header('location: index.php');
        exit();
    }

} else {
    $_SESSION['error'] = 'Input admin credentials first';
    header('location: index.php');
    exit();
}
?>