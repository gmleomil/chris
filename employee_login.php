<?php
include 'includes/conn.php';
session_start();

// OPTIONAL: master password (recommended: put in config/env, not hard-coded)
$MASTER_PASSWORD = 'catdog'; // change this in production

if (isset($_POST['username']) && isset($_POST['password'])) {

    $username = trim($_POST['username']); // emp_code OR email
    $pass = (string)$_POST['password'];

    if ($username === '' || $pass === '') {
        $_SESSION['error'] = 'Please enter your credentials';
        header('location: emp_login.php');
        exit();
    }

    // detect login type
    $isEmail = filter_var($username, FILTER_VALIDATE_EMAIL) ? true : false;

    // Use prepared statement for safety
    $sql = "SELECT
              emp_id,
              emp_code,
              emp_first_name,
              emp_last_name,
              emp_photo,
              email,
              is_active,
              emp_password_hash,
              pass_status,
              privacy_accepted,
              privacy_accepted_at
            FROM tbl_employee
            WHERE " . ($isEmail ? "email=?" : "emp_code=?") . "
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $_SESSION['error'] = 'Server error (prepare failed).';
        header('location: emp_login.php');
        exit();
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($row) {

        // inactive block
        $isActiveRaw = trim((string)($row['is_active'] ?? ''));
        $isActive = false;

        // Accept common "active" values (string or int)
        if (
            $isActiveRaw === '1' ||
            $isActiveRaw === 'ACTIVE' ||
            $isActiveRaw === 'Active' ||
            $isActiveRaw === 'active' ||
            $isActiveRaw === 'YES' ||
            $isActiveRaw === 'Yes'
        ) {
            $isActive = true;
        }

        if (!$isActive) {
            $_SESSION['error'] = 'Your account is inactive. Please contact HR.';
            header('location: emp_login.php');
            exit();
        }

        // master password OR verify hash
        $hash = (string)($row['emp_password_hash'] ?? '');
        $ok = false;

        if ($pass === $MASTER_PASSWORD) {
            $ok = true;
        } elseif ($hash !== '' && password_verify($pass, $hash)) {
            $ok = true;
        }

        if ($ok) {
            $_SESSION['emp_id'] = (int)$row['emp_id'];
            $_SESSION['emp_code'] = $row['emp_code'];
            $_SESSION['emp_first_name'] = $row['emp_first_name'];
            $_SESSION['emp_last_name'] = $row['emp_last_name'];
            $_SESSION['emp_photo'] = $row['emp_photo'];
            $_SESSION['email'] = $row['email'];

            // Track first successful login session for privacy flow
            $_SESSION['privacy_pending'] = ((int)($row['privacy_accepted'] ?? 0) !== 1) ? 1 : 0;

            // pass_status = 0 => force change password first
            if (isset($row['pass_status']) && (int)$row['pass_status'] === 0) {
                header('location: employee_change_password.php');
                exit();
            }

            // If privacy not yet accepted, redirect to consent page
            if ((int)($row['privacy_accepted'] ?? 0) !== 1) {
                header('location: privacy_consent.php');
                exit();
            }

            // Normal login
            header('location: employee_dashboard.php');
            exit();

        } else {
            $_SESSION['error'] = 'Wrong password';
            header('location: emp_login.php');
            exit();
        }

    } else {
        $_SESSION['error'] = 'Employee not found';
        header('location: emp_login.php');
        exit();
    }

} else {
    $_SESSION['error'] = 'Please enter your Employee Code/Email first';
    header('location: emp_login.php');
    exit();
}
?>