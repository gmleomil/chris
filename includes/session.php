<?php
// IMPORTANT: session ini settings must be set BEFORE session_start()
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

// Optional (enable only if using HTTPS)
// ini_set('session.cookie_secure', 1);

session_start();

include __DIR__ . '/conn.php';

$user = null;

if (isset($_SESSION['emp_id'])) {
    $emp_id = (int)$_SESSION['emp_id'];

    $stmt = $conn->prepare("
        SELECT
            emp_id,
            emp_code,
            emp_first_name,
            emp_middle_name,
            emp_last_name,
            emp_photo,
            email,
            contact_no,
            is_active,
            emp_status,
            employment_date,
            position_id,

            -- personal information
            emp_gender,
            birthdate,
            place_of_birth,
            civil_status,
            emp_address,
            emp_designation,
            dsg_id,

            -- school / degree
            school_graduated,
            year_graduated,
            degree_attained,

            -- guardian / emergency
            emp_g_name,
            emp_g_address,
            emp_g_occu,
            emp_g_contact,

            -- educational background
            elem_school_attended,
            elem_year_graduated,
            elem_awards_attained,

            sec_school_attended,
            sec_year_graduated,
            sec_awards_attained,

            ter_school_attended,
            ter_year_graduated,
            ter_awards_attained,

            postgrad_school_attended,
            postgrad_year_graduated,
            postgrad_awards_attained,

            eligibility_acquired,
            license_number,
            license_valid_until,
            license_rating,

            -- government / tesda
            is_tesda,
            tesda_cert,
            emp_sss,
            emp_philhealth,
            emp_pagibig,
            emp_tin,

            -- privacy fields
            privacy_accepted,
            privacy_accepted_at,
            privacy_ip
        FROM tbl_employee
        WHERE emp_id = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("i", $emp_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res ? $res->fetch_assoc() : null;
        $stmt->close();
    }

    // If account not found → force logout
    if (!$user) {
        session_unset();
        session_destroy();
        header('Location: emp_login.php');
        exit();
    }

    // Active flag supports: 1 / Active / Yes
    $isActiveRaw = trim((string)($user['is_active'] ?? ''));
    $isActive = in_array(strtolower($isActiveRaw), ['1', 'active', 'yes'], true);

    if (!$isActive) {
        session_unset();
        session_destroy();
        $_SESSION = [];
        header('Location: emp_login.php');
        exit();
    }

    // Refresh commonly-used session values
    $_SESSION['emp_code']              = $user['emp_code'] ?? '';
    $_SESSION['emp_first_name']        = $user['emp_first_name'] ?? '';
    $_SESSION['emp_last_name']         = $user['emp_last_name'] ?? '';
    $_SESSION['emp_photo']             = $user['emp_photo'] ?? null;
    $_SESSION['email']                 = $user['email'] ?? '';
    $_SESSION['contact_no']            = $user['contact_no'] ?? '';
    $_SESSION['emp_status']            = $user['emp_status'] ?? '';
    $_SESSION['privacy_accepted']      = (int)($user['privacy_accepted'] ?? 0);

    // Optional additional session values if needed elsewhere
    $_SESSION['emp_gender']            = $user['emp_gender'] ?? '';
    $_SESSION['birthdate']             = $user['birthdate'] ?? '';
    $_SESSION['place_of_birth']        = $user['place_of_birth'] ?? '';
    $_SESSION['civil_status']          = $user['civil_status'] ?? '';
    $_SESSION['emp_address']           = $user['emp_address'] ?? '';
    $_SESSION['school_graduated']      = $user['school_graduated'] ?? '';
    $_SESSION['year_graduated']        = $user['year_graduated'] ?? '';
    $_SESSION['degree_attained']       = $user['degree_attained'] ?? '';
    $_SESSION['emp_g_name']            = $user['emp_g_name'] ?? '';
    $_SESSION['emp_g_address']         = $user['emp_g_address'] ?? '';
    $_SESSION['emp_g_occu']            = $user['emp_g_occu'] ?? '';
    $_SESSION['emp_g_contact']         = $user['emp_g_contact'] ?? '';
    $_SESSION['is_tesda']              = $user['is_tesda'] ?? '';
    $_SESSION['tesda_cert']            = $user['tesda_cert'] ?? '';
    $_SESSION['emp_sss']               = $user['emp_sss'] ?? '';
    $_SESSION['emp_philhealth']        = $user['emp_philhealth'] ?? '';
    $_SESSION['emp_pagibig']           = $user['emp_pagibig'] ?? '';
    $_SESSION['emp_tin']               = $user['emp_tin'] ?? '';

    // -----------------------------------
    // CENTRALIZED EMPLOYEE PRIVACY GUARD
    // -----------------------------------
    $currentPage = basename($_SERVER['PHP_SELF']);

    $allowedPages = [
        'emp_login.php',
        'employee_login.php',
        'privacy_policy.php',
        'privacy_consent.php',
        'privacy_consent_save.php',
        'employee_change_password.php',
        'employee_change.php',
        'logout.php'
    ];

    $privacyAccepted = (int)($user['privacy_accepted'] ?? 0);

    if ($privacyAccepted !== 1 && !in_array($currentPage, $allowedPages, true)) {
        $_SESSION['error'] = 'Please accept the Data Privacy Agreement first.';
        header('Location: privacy_consent.php');
        exit();
    }
}
?>