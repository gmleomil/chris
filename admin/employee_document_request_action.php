<?php
include 'includes/session.php';
include 'includes/request_audit_log.php';
include 'includes/audit_log.php';

date_default_timezone_set('Asia/Manila');

function back($msg, $type='error'){
    $_SESSION[$type] = $msg;
    header('Location: employee_document_requests.php');
    exit();
}

function clean($v){
    return trim((string)$v);
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    back('Invalid request method.');
}

$req_id = isset($_POST['req_id']) ? (int)$_POST['req_id'] : 0;
$action = strtolower(clean($_POST['action'] ?? ''));
$admin_remarks = clean($_POST['admin_remarks'] ?? '');

if($req_id <= 0){
    back('Invalid request ID.');
}
if(!in_array($action, ['approve','reject'], true)){
    back('Invalid action.');
}

$hasReq = $conn->query("SHOW TABLES LIKE 'tbl_employee_document_requests'");
if(!$hasReq || $hasReq->num_rows === 0){
    back('Document request table not found.');
}

$hasDocs = $conn->query("SHOW TABLES LIKE 'tbl_employee_documents'");
if(!$hasDocs || $hasDocs->num_rows === 0){
    back('Employee documents table not found.');
}

$hasAuditReq = $conn->query("SHOW TABLES LIKE 'tbl_request_audit_logs'");
$requestAuditExists = ($hasAuditReq && $hasAuditReq->num_rows > 0);

// Load request + type + employee
$stmt = $conn->prepare("
    SELECT
        r.*,
        t.doc_type_name,
        e.emp_first_name,
        e.emp_middle_name,
        e.emp_last_name,
        e.is_active
    FROM tbl_employee_document_requests r
    LEFT JOIN tbl_document_types t ON t.doc_type_id = r.doc_type_id
    LEFT JOIN tbl_employee e ON e.emp_id = r.emp_id
    WHERE r.req_id = ?
    LIMIT 1
");
if(!$stmt){
    back('Failed to prepare request lookup.');
}
$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();
$req = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$req){
    back('Document request not found.');
}

if(($req['request_status'] ?? '') !== 'PENDING'){
    back('This document request has already been processed.');
}

$emp_id = (int)($req['emp_id'] ?? 0);
$emp_code = (int)($req['emp_code'] ?? 0);
$doc_type_id = (int)($req['doc_type_id'] ?? 0);

if($emp_id <= 0 || $doc_type_id <= 0){
    back('Invalid request record.');
}

$empName = trim(
    ($req['emp_first_name'] ?? '').' '.
    ($req['emp_middle_name'] ?? '').' '.
    ($req['emp_last_name'] ?? '')
);
$docTypeName = trim((string)($req['doc_type_name'] ?? 'Document'));

$reviewed_by = (int)($user['ua_id'] ?? 0);
if($reviewed_by <= 0){
    back('Invalid admin session.');
}

$reviewerName = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));
if($reviewerName === ''){
    $reviewerName = 'Admin';
}

$requested_at = $req['requested_at'] ?? null;
$processed_at = date('Y-m-d H:i:s');
$metrics = compute_turnaround_metrics($requested_at, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

$conn->begin_transaction();

try {
    if($action === 'approve'){

        $requestFileName = trim((string)($req['file_name'] ?? ''));
        $original_name   = trim((string)($req['original_name'] ?? 'document.pdf'));
        $file_size       = (int)($req['file_size'] ?? 0);
        $file_hash       = trim((string)($req['file_hash'] ?? ''));

        if($requestFileName === ''){
            throw new Exception('Request file is missing.');
        }

        // Source = pending requests folder
        $requestDir = __DIR__ . '/uploads/employee_docs_requests/';
        $sourcePath = $requestDir . $requestFileName;

        if(!is_dir($requestDir)){
            throw new Exception('Request upload folder not found.');
        }
        if(!file_exists($sourcePath)){
            throw new Exception('Requested file not found in pending uploads.');
        }

        // Destination = official employee docs folder
        $officialDir = __DIR__ . '/uploads/employee_docs/';
        if(!is_dir($officialDir)){
            if(!mkdir($officialDir, 0755, true)){
                throw new Exception('Failed to create official document folder.');
            }
        }
        if(!is_writable($officialDir)){
            throw new Exception('Official document folder is not writable.');
        }

        // Build official filename
        $officialHashPart = $file_hash !== '' ? substr($file_hash, 0, 12) : substr(sha1($requestFileName . microtime(true)), 0, 12);
        $officialFileName = 'EMP'.$emp_id.'_TYPE'.$doc_type_id.'_'.date('Ymd_His').'_'.$officialHashPart.'.pdf';
        $officialPath = $officialDir . $officialFileName;

        // Copy file into official folder
        if(!copy($sourcePath, $officialPath)){
            throw new Exception('Failed to copy file into official documents folder.');
        }

        // Deactivate previous active docs of same type
        $stmtDeactivate = $conn->prepare("
            UPDATE tbl_employee_documents
            SET is_active = 0
            WHERE emp_id = ?
              AND doc_type_id = ?
              AND is_active = 1
        ");
        if(!$stmtDeactivate){
            throw new Exception('Failed to prepare old document deactivation.');
        }
        $stmtDeactivate->bind_param("ii", $emp_id, $doc_type_id);
        if(!$stmtDeactivate->execute()){
            $stmtDeactivate->close();
            throw new Exception('Failed to deactivate previous active documents.');
        }
        $stmtDeactivate->close();

        // Insert into official table using OFFICIAL filename
        $stmtInsert = $conn->prepare("
            INSERT INTO tbl_employee_documents
                (emp_id, doc_type_id, doc_number, issue_date, expiry_date,
                 file_name, original_name, file_size, file_hash, uploaded_by, is_active)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        if(!$stmtInsert){
            throw new Exception('Failed to prepare official document insert.');
        }

        $doc_number  = ($req['doc_number'] !== '') ? $req['doc_number'] : null;
        $issue_date  = ($req['issue_date'] !== '') ? $req['issue_date'] : null;
        $expiry_date = ($req['expiry_date'] !== '') ? $req['expiry_date'] : null;
        $hashForDb   = ($file_hash !== '') ? $file_hash : null;

        $stmtInsert->bind_param(
            "iisssssisi",
            $emp_id,
            $doc_type_id,
            $doc_number,
            $issue_date,
            $expiry_date,
            $officialFileName,
            $original_name,
            $file_size,
            $hashForDb,
            $reviewed_by
        );

        if(!$stmtInsert->execute()){
            $stmtInsert->close();
            if(file_exists($officialPath)){ @unlink($officialPath); }
            throw new Exception('Failed to insert approved document.');
        }
        $official_doc_id = (int)$stmtInsert->insert_id;
        $stmtInsert->close();

        $finalRemarks = ($admin_remarks !== '') ? $admin_remarks : 'Employee document request approved.';

        $stmtReq = $conn->prepare("
            UPDATE tbl_employee_document_requests
            SET request_status = 'APPROVED',
                admin_remarks = ?,
                reviewed_at = ?,
                reviewed_by = ?,
                turnaround_hours = ?,
                turnaround_days = ?
            WHERE req_id = ?
            LIMIT 1
        ");
        if(!$stmtReq){
            if(file_exists($officialPath)){ @unlink($officialPath); }
            throw new Exception('Failed to prepare request approval update.');
        }
        $stmtReq->bind_param(
            "ssiddi",
            $finalRemarks,
            $processed_at,
            $reviewed_by,
            $turnaround_hours,
            $turnaround_days,
            $req_id
        );
        if(!$stmtReq->execute()){
            $stmtReq->close();
            if(file_exists($officialPath)){ @unlink($officialPath); }
            throw new Exception('Failed to update document request status.');
        }
        $stmtReq->close();

        if($requestAuditExists){
            write_request_audit_log($conn, [
                'module_name'          => 'Employee Document Request',
                'request_type'         => 'DOCUMENT_UPLOAD',
                'request_id'           => $req_id,
                'emp_id'               => $emp_id,
                'emp_code'             => $emp_code,
                'actor_type'           => 'ADMIN',
                'actor_id'             => $reviewed_by,
                'actor_name'           => $reviewerName,
                'action_taken'         => 'APPROVED',
                'action_details'       => $finalRemarks,
                'request_submitted_at' => $requested_at,
                'request_processed_at' => $processed_at,
                'turnaround_hours'     => $turnaround_hours,
                'turnaround_days'      => $turnaround_days
            ]);
        }

        $desc = "Approved employee document request #{$req_id} for {$docTypeName}";
        if($empName !== '') $desc .= " | Employee: {$empName}";
        if($empCode > 0) $desc .= " | BIO: {$empCode}";
        if(!empty($req['doc_number'])) $desc .= " | Doc No: ".$req['doc_number'];
        $desc .= " | Official doc_id={$official_doc_id} | File: {$officialFileName}";
        auditLog($conn, 'EMPLOYEE_DOCUMENT_REQUESTS', 'APPROVE', (string)$req_id, $desc);

        $conn->commit();
        $_SESSION['success'] = 'Document request approved successfully.';
        header('Location: employee_document_requests.php');
        exit();
    }

    if($action === 'reject'){
        $finalRemarks = ($admin_remarks !== '') ? $admin_remarks : 'Employee document request rejected.';

        $stmtReq = $conn->prepare("
            UPDATE tbl_employee_document_requests
            SET request_status = 'REJECTED',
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
            "ssiddi",
            $finalRemarks,
            $processed_at,
            $reviewed_by,
            $turnaround_hours,
            $turnaround_days,
            $req_id
        );
        if(!$stmtReq->execute()){
            $stmtReq->close();
            throw new Exception('Failed to update document request status.');
        }
        $stmtReq->close();

        if($requestAuditExists){
            write_request_audit_log($conn, [
                'module_name'          => 'Employee Document Request',
                'request_type'         => 'DOCUMENT_UPLOAD',
                'request_id'           => $req_id,
                'emp_id'               => $emp_id,
                'emp_code'             => $emp_code,
                'actor_type'           => 'ADMIN',
                'actor_id'             => $reviewed_by,
                'actor_name'           => $reviewerName,
                'action_taken'         => 'REJECTED',
                'action_details'       => $finalRemarks,
                'request_submitted_at' => $requested_at,
                'request_processed_at' => $processed_at,
                'turnaround_hours'     => $turnaround_hours,
                'turnaround_days'      => $turnaround_days
            ]);
        }

        $desc = "Rejected employee document request #{$req_id} for {$docTypeName}";
        if($empName !== '') $desc .= " | Employee: {$empName}";
        if($empCode > 0) $desc .= " | BIO: {$empCode}";
        if(!empty($req['doc_number'])) $desc .= " | Doc No: ".$req['doc_number'];
        auditLog($conn, 'EMPLOYEE_DOCUMENT_REQUESTS', 'REJECT', (string)$req_id, $desc);

        $conn->commit();
        $_SESSION['success'] = 'Document request rejected successfully.';
        header('Location: employee_document_requests.php');
        exit();
    }

    throw new Exception('Unhandled action.');

} catch (Exception $e) {
    $conn->rollback();
    back($e->getMessage());
}
?>