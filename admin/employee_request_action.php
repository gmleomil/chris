<?php
include 'includes/session.php';
include 'includes/request_audit_log.php';

date_default_timezone_set('Asia/Manila');

function back($msg, $type = 'error'){
    $_SESSION[$type] = $msg;
    header('Location: employee_update_requests.php');
    exit();
}

function clean($v){
    return trim((string)$v);
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    back('Invalid request method.');
}

$req_id = isset($_POST['req_id']) ? (int)$_POST['req_id'] : 0;
$action = isset($_POST['action']) ? strtolower(clean($_POST['action'])) : '';
$admin_remarks = clean($_POST['admin_remarks'] ?? '');

if($req_id <= 0){
    back('Invalid request ID.');
}

if(!in_array($action, ['approve', 'reject'], true)){
    back('Invalid action.');
}

// Check tables
$checkReqTbl = $conn->query("SHOW TABLES LIKE 'tbl_employee_update_requests'");
if(!$checkReqTbl || $checkReqTbl->num_rows === 0){
    back('Employee update request table not found.');
}

$checkEmpTbl = $conn->query("SHOW TABLES LIKE 'tbl_employee'");
if(!$checkEmpTbl || $checkEmpTbl->num_rows === 0){
    back('Employee table not found.');
}

$checkAuditTbl = $conn->query("SHOW TABLES LIKE 'tbl_request_audit_logs'");
$auditTableExists = ($checkAuditTbl && $checkAuditTbl->num_rows > 0);

// Load request
$sql = "
    SELECT *
    FROM tbl_employee_update_requests
    WHERE req_id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sql);
if(!$stmt){
    back('Failed to prepare request lookup.');
}
$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();
$req = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$req){
    back('Request not found.');
}

if(($req['request_status'] ?? '') !== 'PENDING'){
    back('This request has already been processed.');
}

$emp_id = (int)($req['emp_id'] ?? 0);
$emp_code = (int)($req['emp_code'] ?? 0);

if($emp_id <= 0){
    back('Invalid employee reference in request.');
}

// Make sure employee still exists
$stmtEmp = $conn->prepare("
    SELECT emp_id, emp_first_name, emp_last_name
    FROM tbl_employee
    WHERE emp_id = ?
    LIMIT 1
");
if(!$stmtEmp){
    back('Failed to prepare employee lookup.');
}
$stmtEmp->bind_param("i", $emp_id);
$stmtEmp->execute();
$resEmp = $stmtEmp->get_result();
$emp = $resEmp ? $resEmp->fetch_assoc() : null;
$stmtEmp->close();

if(!$emp){
    back('Employee record not found.');
}

$processed_at = date('Y-m-d H:i:s');
$requested_at = $req['requested_at'] ?? null;
$metrics = compute_turnaround_metrics($requested_at, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

$reviewed_by = (int)($user['ua_id'] ?? 0);
$reviewer_name = trim(($user['ua_first_name'] ?? '') . ' ' . ($user['ua_last_name'] ?? ''));
if($reviewer_name === ''){
    $reviewer_name = 'Admin';
}

$conn->begin_transaction();

try {

    if($action === 'approve'){

        $sqlUpdateEmployee = "
            UPDATE tbl_employee SET
                emp_first_name = ?,
                emp_middle_name = ?,
                emp_last_name = ?,
                emp_gender = ?,
                birthdate = ?,
                place_of_birth = ?,
                civil_status = ?,
                emp_address = ?,
                email = ?,
                contact_no = ?,
                school_graduated = ?,
                year_graduated = ?,
                degree_attained = ?,
                elem_school_attended = ?,
                elem_year_graduated = ?,
                elem_awards_attained = ?,
                sec_school_attended = ?,
                sec_year_graduated = ?,
                sec_awards_attained = ?,
                ter_school_attended = ?,
                ter_year_graduated = ?,
                ter_awards_attained = ?,
                postgrad_school_attended = ?,
                postgrad_year_graduated = ?,
                postgrad_awards_attained = ?,
                eligibility_acquired = ?,
                license_number = ?,
                license_valid_until = ?,
                license_rating = ?,
                emp_g_name = ?,
                emp_g_address = ?,
                emp_g_occu = ?,
                emp_g_contact = ?,
                is_tesda = ?,
                tesda_cert = ?,
                emp_sss = ?,
                emp_philhealth = ?,
                emp_pagibig = ?,
                emp_tin = ?
            WHERE emp_id = ?
            LIMIT 1
        ";

        $stmtUpdateEmployee = $conn->prepare($sqlUpdateEmployee);
        if(!$stmtUpdateEmployee){
            throw new Exception('Failed to prepare employee update.');
        }

        $types = str_repeat('s', 39) . 'i';

        $stmtUpdateEmployee->bind_param(
            $types,
            $req['emp_first_name'],
            $req['emp_middle_name'],
            $req['emp_last_name'],
            $req['emp_gender'],
            $req['birthdate'],
            $req['place_of_birth'],
            $req['civil_status'],
            $req['emp_address'],
            $req['email'],
            $req['contact_no'],
            $req['school_graduated'],
            $req['year_graduated'],
            $req['degree_attained'],
            $req['elem_school_attended'],
            $req['elem_year_graduated'],
            $req['elem_awards_attained'],
            $req['sec_school_attended'],
            $req['sec_year_graduated'],
            $req['sec_awards_attained'],
            $req['ter_school_attended'],
            $req['ter_year_graduated'],
            $req['ter_awards_attained'],
            $req['postgrad_school_attended'],
            $req['postgrad_year_graduated'],
            $req['postgrad_awards_attained'],
            $req['eligibility_acquired'],
            $req['license_number'],
            $req['license_valid_until'],
            $req['license_rating'],
            $req['emp_g_name'],
            $req['emp_g_address'],
            $req['emp_g_occu'],
            $req['emp_g_contact'],
            $req['is_tesda'],
            $req['tesda_cert'],
            $req['emp_sss'],
            $req['emp_philhealth'],
            $req['emp_pagibig'],
            $req['emp_tin'],
            $emp_id
        );

        if(!$stmtUpdateEmployee->execute()){
            $stmtUpdateEmployee->close();
            throw new Exception('Failed to update employee master record.');
        }
        $stmtUpdateEmployee->close();

        $status = 'APPROVED';
        $defaultRemarks = 'Employee information update request approved.';
        $finalRemarks = ($admin_remarks !== '') ? $admin_remarks : $defaultRemarks;

        $stmtReq = $conn->prepare("
            UPDATE tbl_employee_update_requests
            SET request_status = ?,
                admin_remarks = ?,
                reviewed_at = ?,
                reviewed_by = ?,
                turnaround_hours = ?,
                turnaround_days = ?
            WHERE req_id = ?
            LIMIT 1
        ");
        if(!$stmtReq){
            throw new Exception('Failed to prepare request approval update.');
        }

        $stmtReq->bind_param(
            "sssiddi",
            $status,
            $finalRemarks,
            $processed_at,
            $reviewed_by,
            $turnaround_hours,
            $turnaround_days,
            $req_id
        );

        if(!$stmtReq->execute()){
            $stmtReq->close();
            throw new Exception('Failed to update request status.');
        }
        $stmtReq->close();

        if($auditTableExists){
            write_request_audit_log($conn, [
                'module_name'          => 'Employee Profile Update',
                'request_type'         => 'PROFILE_UPDATE',
                'request_id'           => $req_id,
                'emp_id'               => $emp_id,
                'emp_code'             => $emp_code,
                'actor_type'           => 'ADMIN',
                'actor_id'             => $reviewed_by,
                'actor_name'           => $reviewer_name,
                'action_taken'         => 'APPROVED',
                'action_details'       => $finalRemarks,
                'request_submitted_at' => $requested_at,
                'request_processed_at' => $processed_at,
                'turnaround_hours'     => $turnaround_hours,
                'turnaround_days'      => $turnaround_days
            ]);
        }

        $conn->commit();
        $_SESSION['success'] = 'Employee information request approved successfully.';
        header('Location: employee_update_requests.php');
        exit();
    }

    if($action === 'reject'){
        $status = 'REJECTED';
        $defaultRemarks = 'Employee information update request rejected.';
        $finalRemarks = ($admin_remarks !== '') ? $admin_remarks : $defaultRemarks;

        $stmtReq = $conn->prepare("
            UPDATE tbl_employee_update_requests
            SET request_status = ?,
                admin_remarks = ?,
                reviewed_at = ?,
                reviewed_by = ?,
                turnaround_hours = ?,
                turnaround_days = ?
            WHERE req_id = ?
            LIMIT 1
        ");
        if(!$stmtReq){
            throw new Exception('Failed to prepare request rejection update.');
        }

        $stmtReq->bind_param(
            "sssiddi",
            $status,
            $finalRemarks,
            $processed_at,
            $reviewed_by,
            $turnaround_hours,
            $turnaround_days,
            $req_id
        );

        if(!$stmtReq->execute()){
            $stmtReq->close();
            throw new Exception('Failed to update request status.');
        }
        $stmtReq->close();

        if($auditTableExists){
            write_request_audit_log($conn, [
                'module_name'          => 'Employee Profile Update',
                'request_type'         => 'PROFILE_UPDATE',
                'request_id'           => $req_id,
                'emp_id'               => $emp_id,
                'emp_code'             => $emp_code,
                'actor_type'           => 'ADMIN',
                'actor_id'             => $reviewed_by,
                'actor_name'           => $reviewer_name,
                'action_taken'         => 'REJECTED',
                'action_details'       => $finalRemarks,
                'request_submitted_at' => $requested_at,
                'request_processed_at' => $processed_at,
                'turnaround_hours'     => $turnaround_hours,
                'turnaround_days'      => $turnaround_days
            ]);
        }

        $conn->commit();
        $_SESSION['success'] = 'Employee information request rejected successfully.';
        header('Location: employee_update_requests.php');
        exit();
    }

    throw new Exception('Unhandled action.');

} catch (Exception $e) {
    $conn->rollback();
    back($e->getMessage());
}
?>