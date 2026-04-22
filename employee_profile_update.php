<?php
include 'includes/conn.php';
include 'includes/request_audit_log.php';
session_start();

date_default_timezone_set('Asia/Manila');

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = 'Please login first.';
  header('Location: emp_login.php');
  exit();
}

if(!isset($_POST['save'])){
  $_SESSION['error'] = 'Invalid request.';
  header('Location: employee_profile.php');
  exit();
}

function back($msg, $type='error'){
  $_SESSION[$type] = $msg;
  header('Location: employee_profile.php');
  exit();
}

function clean($v){
  return trim((string)$v);
}

// CSRF check
$token = $_POST['csrf_token'] ?? '';
if(empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)){
  back('Security check failed. Please try again.');
}

if(empty($_POST['confirm_info'])){
  back('Please confirm that the information is accurate before submitting.');
}

$emp_id = (int)$_SESSION['emp_id'];

// Check if request table exists
$checkTbl = $conn->query("SHOW TABLES LIKE 'tbl_employee_update_requests'");
if(!$checkTbl || $checkTbl->num_rows === 0){
  back('Update request table is not yet created. Please contact the administrator.');
}

// Check if audit log table exists
$checkAuditTbl = $conn->query("SHOW TABLES LIKE 'tbl_request_audit_logs'");
$auditTableExists = ($checkAuditTbl && $checkAuditTbl->num_rows > 0);

// Prevent duplicate pending request
$stmtPending = $conn->prepare("
  SELECT req_id
  FROM tbl_employee_update_requests
  WHERE emp_id = ? AND request_status = 'PENDING'
  LIMIT 1
");
if($stmtPending){
  $stmtPending->bind_param("i", $emp_id);
  $stmtPending->execute();
  $resPending = $stmtPending->get_result();
  if($resPending && $resPending->num_rows > 0){
    $stmtPending->close();
    back('You already have a pending profile update request. Please wait for admin review.');
  }
  $stmtPending->close();
}

// Get employee info
$stmtEmp = $conn->prepare("
  SELECT emp_id, emp_code, emp_first_name, emp_last_name
  FROM tbl_employee
  WHERE emp_id = ?
  LIMIT 1
");
if(!$stmtEmp){
  back('Server error: unable to load employee record.');
}
$stmtEmp->bind_param("i", $emp_id);
$stmtEmp->execute();
$resEmp = $stmtEmp->get_result();
if(!$resEmp || $resEmp->num_rows === 0){
  $stmtEmp->close();
  back('Employee record not found.');
}
$empRow = $resEmp->fetch_assoc();
$stmtEmp->close();

$emp_code = (int)$empRow['emp_code'];
$current_emp_name = trim(($empRow['emp_first_name'] ?? '').' '.($empRow['emp_last_name'] ?? ''));

// Sanitize submitted fields
$emp_first_name   = clean($_POST['emp_first_name'] ?? '');
$emp_middle_name  = clean($_POST['emp_middle_name'] ?? '');
$emp_last_name    = clean($_POST['emp_last_name'] ?? '');
$emp_gender       = clean($_POST['emp_gender'] ?? '');
$birthdate        = clean($_POST['birthdate'] ?? '');
$place_of_birth   = clean($_POST['place_of_birth'] ?? '');
$civil_status     = clean($_POST['civil_status'] ?? '');
$emp_address      = clean($_POST['emp_address'] ?? '');
$email            = clean($_POST['email'] ?? '');
$contact_no       = clean($_POST['contact_no'] ?? '');
$school_graduated = clean($_POST['school_graduated'] ?? '');
$year_graduated   = clean($_POST['year_graduated'] ?? '');
$degree_attained  = clean($_POST['degree_attained'] ?? '');

$elem_school_attended     = clean($_POST['elem_school_attended'] ?? '');
$elem_year_graduated      = clean($_POST['elem_year_graduated'] ?? '');
$elem_awards_attained     = clean($_POST['elem_awards_attained'] ?? '');

$sec_school_attended      = clean($_POST['sec_school_attended'] ?? '');
$sec_year_graduated       = clean($_POST['sec_year_graduated'] ?? '');
$sec_awards_attained      = clean($_POST['sec_awards_attained'] ?? '');

$ter_school_attended      = clean($_POST['ter_school_attended'] ?? '');
$ter_year_graduated       = clean($_POST['ter_year_graduated'] ?? '');
$ter_awards_attained      = clean($_POST['ter_awards_attained'] ?? '');

$postgrad_school_attended = clean($_POST['postgrad_school_attended'] ?? '');
$postgrad_year_graduated  = clean($_POST['postgrad_year_graduated'] ?? '');
$postgrad_awards_attained = clean($_POST['postgrad_awards_attained'] ?? '');

$eligibility_acquired     = clean($_POST['eligibility_acquired'] ?? '');
$license_number           = clean($_POST['license_number'] ?? '');
$license_valid_until      = clean($_POST['license_valid_until'] ?? '');
$license_rating           = clean($_POST['license_rating'] ?? '');

$emp_g_name       = clean($_POST['emp_g_name'] ?? '');
$emp_g_address    = clean($_POST['emp_g_address'] ?? '');
$emp_g_occu       = clean($_POST['emp_g_occu'] ?? '');
$emp_g_contact    = clean($_POST['emp_g_contact'] ?? '');

$is_tesda         = clean($_POST['is_tesda'] ?? '');
$tesda_cert       = clean($_POST['tesda_cert'] ?? '');
$emp_sss          = clean($_POST['emp_sss'] ?? '');
$emp_philhealth   = clean($_POST['emp_philhealth'] ?? '');
$emp_pagibig      = clean($_POST['emp_pagibig'] ?? '');
$emp_tin          = clean($_POST['emp_tin'] ?? '');

// Basic validations
if($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)){
  back('Invalid email format.');
}

if($birthdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)){
  back('Invalid birthdate format.');
}

if($license_valid_until !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $license_valid_until)){
  back('Invalid license valid until date.');
}

$allowedGender = ['', 'Male', 'Female'];
if(!in_array($emp_gender, $allowedGender, true)){
  back('Invalid gender selected.');
}

$allowedCivilStatus = ['', 'Single', 'Married', 'Widowed', 'Separated'];
if(!in_array($civil_status, $allowedCivilStatus, true)){
  back('Invalid civil status selected.');
}

$allowedTesda = ['', 'Yes', 'No'];
if(!in_array($is_tesda, $allowedTesda, true)){
  back('Invalid TESDA value selected.');
}

// Length validations
if(strlen($emp_first_name) > 50) back('First name is too long.');
if(strlen($emp_middle_name) > 50) back('Middle name is too long.');
if(strlen($emp_last_name) > 50) back('Last name is too long.');
if(strlen($emp_gender) > 50) back('Gender is too long.');
if(strlen($place_of_birth) > 150) back('Place of birth is too long.');
if(strlen($civil_status) > 50) back('Civil status is too long.');
if(strlen($emp_address) > 150) back('Address is too long.');
if(strlen($email) > 50) back('Email is too long.');
if(strlen($contact_no) > 50) back('Contact number is too long.');
if(strlen($school_graduated) > 150) back('School graduated is too long.');
if(strlen($year_graduated) > 50) back('Year graduated is too long.');

if(strlen($elem_school_attended) > 150) back('Elementary school attended is too long.');
if(strlen($elem_year_graduated) > 20) back('Elementary year graduated is too long.');
if(strlen($elem_awards_attained) > 255) back('Elementary awards attained is too long.');

if(strlen($sec_school_attended) > 150) back('Secondary school attended is too long.');
if(strlen($sec_year_graduated) > 20) back('Secondary year graduated is too long.');
if(strlen($sec_awards_attained) > 255) back('Secondary awards attained is too long.');

if(strlen($ter_school_attended) > 150) back('Tertiary school attended is too long.');
if(strlen($ter_year_graduated) > 20) back('Tertiary year graduated is too long.');
if(strlen($ter_awards_attained) > 255) back('Tertiary awards attained is too long.');

if(strlen($postgrad_school_attended) > 150) back('Postgraduate school attended is too long.');
if(strlen($postgrad_year_graduated) > 20) back('Postgraduate year graduated is too long.');
if(strlen($postgrad_awards_attained) > 255) back('Postgraduate awards attained is too long.');

if(strlen($eligibility_acquired) > 255) back('Eligibility acquired is too long.');
if(strlen($license_number) > 100) back('License number is too long.');
if(strlen($license_rating) > 50) back('License rating is too long.');

if(strlen($emp_g_name) > 255) back('Guardian name is too long.');
if(strlen($emp_g_address) > 255) back('Guardian address is too long.');
if(strlen($emp_g_occu) > 255) back('Guardian occupation is too long.');
if(strlen($emp_g_contact) > 100) back('Guardian contact is too long.');

if(strlen($is_tesda) > 50) back('TESDA value is too long.');
if(strlen($tesda_cert) > 50) back('TESDA certificate is too long.');
if(strlen($emp_sss) > 100) back('SSS is too long.');
if(strlen($emp_philhealth) > 100) back('PhilHealth is too long.');
if(strlen($emp_pagibig) > 100) back('Pag-IBIG is too long.');
if(strlen($emp_tin) > 100) back('TIN is too long.');

$sql = "
  INSERT INTO tbl_employee_update_requests (
    emp_id,
    emp_code,
    emp_first_name,
    emp_middle_name,
    emp_last_name,
    emp_gender,
    birthdate,
    place_of_birth,
    civil_status,
    emp_address,
    email,
    contact_no,
    school_graduated,
    year_graduated,
    degree_attained,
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
    emp_g_name,
    emp_g_address,
    emp_g_occu,
    emp_g_contact,
    is_tesda,
    tesda_cert,
    emp_sss,
    emp_philhealth,
    emp_pagibig,
    emp_tin,
    request_status,
    employee_remarks,
    requested_at
  ) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', ?, NOW()
  )
";

$stmt = $conn->prepare($sql);
if(!$stmt){
  back('Server error: failed to prepare update request.');
}

$employee_remarks = 'Employee submitted profile update request.';
$types = "ii" . str_repeat("s", 40);

$stmt->bind_param(
  $types,
  $emp_id,
  $emp_code,
  $emp_first_name,
  $emp_middle_name,
  $emp_last_name,
  $emp_gender,
  $birthdate,
  $place_of_birth,
  $civil_status,
  $emp_address,
  $email,
  $contact_no,
  $school_graduated,
  $year_graduated,
  $degree_attained,
  $elem_school_attended,
  $elem_year_graduated,
  $elem_awards_attained,
  $sec_school_attended,
  $sec_year_graduated,
  $sec_awards_attained,
  $ter_school_attended,
  $ter_year_graduated,
  $ter_awards_attained,
  $postgrad_school_attended,
  $postgrad_year_graduated,
  $postgrad_awards_attained,
  $eligibility_acquired,
  $license_number,
  $license_valid_until,
  $license_rating,
  $emp_g_name,
  $emp_g_address,
  $emp_g_occu,
  $emp_g_contact,
  $is_tesda,
  $tesda_cert,
  $emp_sss,
  $emp_philhealth,
  $emp_pagibig,
  $emp_tin,
  $employee_remarks
);

if($stmt->execute()){
  $request_id = (int)$stmt->insert_id;
  $submitted_at = date('Y-m-d H:i:s');

  if($auditTableExists){
    $actor_name = trim($emp_first_name.' '.$emp_last_name);
    if($actor_name === ''){
      $actor_name = $current_emp_name !== '' ? $current_emp_name : ('Employee #'.$emp_id);
    }

    write_request_audit_log($conn, [
      'module_name'          => 'Employee Profile Update',
      'request_type'         => 'PROFILE_UPDATE',
      'request_id'           => $request_id,
      'emp_id'               => $emp_id,
      'emp_code'             => $emp_code,
      'actor_type'           => 'EMPLOYEE',
      'actor_id'             => $emp_id,
      'actor_name'           => $actor_name,
      'action_taken'         => 'SUBMITTED',
      'action_details'       => 'Employee submitted profile update request for admin approval.',
      'request_submitted_at' => $submitted_at,
      'request_processed_at' => null,
      'turnaround_hours'     => null,
      'turnaround_days'      => null
    ]);
  }

  $_SESSION['success'] = 'Your profile update request was submitted successfully and is now pending admin approval.';
} else {
  $_SESSION['error'] = 'Failed to submit update request.';
}

$stmt->close();

header('Location: employee_profile.php');
exit();