<?php
include 'includes/session.php';
include 'includes/request_audit_log.php';

date_default_timezone_set('Asia/Manila');

function back($msg, $type='error'){
    $_SESSION[$type] = $msg;
    header('Location: attendance_osd.php');
    exit();
}

function clean($v){
    return trim((string)$v);
}

function hasColumn($conn, $table, $column){
    $t = str_replace('`','``',$table);
    $c = $conn->real_escape_string($column);
    $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return ($q && $q->num_rows > 0);
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    back('Invalid request method.');
}

$osd_id = isset($_POST['osd_id']) ? (int)$_POST['osd_id'] : 0;
$action = strtolower(clean($_POST['action'] ?? ''));

if($osd_id <= 0){
    back('Invalid OSD ID.');
}

if(!in_array($action, ['approve', 'reject'], true)){
    back('Invalid action.');
}

$checkTable = $conn->query("SHOW TABLES LIKE 'tbl_attendance_osd'");
if(!$checkTable || $checkTable->num_rows === 0){
    back('OSD table not found.');
}

$hasRequestedByEmpId = hasColumn($conn, 'tbl_attendance_osd', 'requested_by_emp_id');
$hasEmployeeRemarks  = hasColumn($conn, 'tbl_attendance_osd', 'employee_remarks');
$hasTurnaroundHours  = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_hours');
$hasTurnaroundDays   = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_days');

$checkAuditTbl = $conn->query("SHOW TABLES LIKE 'tbl_request_audit_logs'");
$requestAuditExists = ($checkAuditTbl && $checkAuditTbl->num_rows > 0);

// load OSD row
$selectCols = "
    o.osd_id,
    o.emp_code,
    o.date_from,
    o.date_to,
    o.osd_type,
    o.location,
    o.remarks,
    o.status,
    o.created_at,
    o.approved_at
";

if($hasRequestedByEmpId){
    $selectCols .= ", o.requested_by_emp_id";
}
if($hasEmployeeRemarks){
    $selectCols .= ", o.employee_remarks";
}

$sql = "
    SELECT {$selectCols},
           e.emp_id,
           e.emp_first_name,
           e.emp_middle_name,
           e.emp_last_name
    FROM tbl_attendance_osd o
    LEFT JOIN tbl_employee e ON e.emp_code = o.emp_code
    WHERE o.osd_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if(!$stmt){
    back('Failed to prepare OSD lookup.');
}
$stmt->bind_param("i", $osd_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){
    back('OSD record not found.');
}

$currentStatus = trim((string)($row['status'] ?? ''));
if($currentStatus !== 'PENDING'){
    back('Only pending OSD requests can be processed.');
}

$approved_by = (int)($user['ua_id'] ?? 0);
if($approved_by <= 0){
    back('Invalid admin session.');
}

$reviewerName = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));
if($reviewerName === ''){
    $reviewerName = 'Admin';
}

$emp_id = (int)($row['emp_id'] ?? 0);
$emp_code = (string)($row['emp_code'] ?? '');
$empName = trim(
    ($row['emp_first_name'] ?? '').' '.
    ($row['emp_middle_name'] ?? '').' '.
    ($row['emp_last_name'] ?? '')
);

$processed_at = date('Y-m-d H:i:s');
$requested_at = $row['created_at'] ?? $processed_at;
$metrics = compute_turnaround_metrics($requested_at, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

$newStatus = ($action === 'approve') ? 'APPROVED' : 'REJECTED';

$conn->begin_transaction();

try {
    if($hasTurnaroundHours && $hasTurnaroundDays){
        $stmtUpd = $conn->prepare("
            UPDATE tbl_attendance_osd
            SET status = ?,
                approved_by = ?,
                approved_at = ?,
                turnaround_hours = ?,
                turnaround_days = ?
            WHERE osd_id = ?
            LIMIT 1
        ");
        if(!$stmtUpd){
            throw new Exception('Failed to prepare OSD update.');
        }

        $stmtUpd->bind_param(
            "sisddi",
            $newStatus,
            $approved_by,
            $processed_at,
            $turnaround_hours,
            $turnaround_days,
            $osd_id
        );
    } else {
        $stmtUpd = $conn->prepare("
            UPDATE tbl_attendance_osd
            SET status = ?,
                approved_by = ?,
                approved_at = ?
            WHERE osd_id = ?
            LIMIT 1
        ");
        if(!$stmtUpd){
            throw new Exception('Failed to prepare OSD update.');
        }

        $stmtUpd->bind_param(
            "sisi",
            $newStatus,
            $approved_by,
            $processed_at,
            $osd_id
        );
    }

    if(!$stmtUpd->execute()){
        $stmtUpd->close();
        throw new Exception('Failed to update OSD record.');
    }
    $stmtUpd->close();

    if($requestAuditExists){
        $details = ($action === 'approve') ? 'Approved OSD request' : 'Rejected OSD request';
        $details .= " | Date From: ".($row['date_from'] ?? '');
        $details .= " | Date To: ".($row['date_to'] ?? '');
        if(!empty($row['osd_type'])) $details .= " | Type: ".$row['osd_type'];
        if(!empty($row['location'])) $details .= " | Location: ".$row['location'];

        write_request_audit_log($conn, [
            'module_name'          => 'Attendance OSD',
            'request_type'         => 'OSD_REQUEST',
            'request_id'           => $osd_id,
            'emp_id'               => $emp_id > 0 ? $emp_id : null,
            'emp_code'             => is_numeric($emp_code) ? (int)$emp_code : null,
            'actor_type'           => 'ADMIN',
            'actor_id'             => $approved_by,
            'actor_name'           => $reviewerName,
            'action_taken'         => strtoupper($action) === 'APPROVE' ? 'APPROVED' : 'REJECTED',
            'action_details'       => $details,
            'request_submitted_at' => $requested_at,
            'request_processed_at' => $processed_at,
            'turnaround_hours'     => $turnaround_hours,
            'turnaround_days'      => $turnaround_days
        ]);
    }

    $conn->commit();

    if($action === 'approve'){
        back('OSD request approved successfully.', 'success');
    } else {
        back('OSD request rejected successfully.', 'success');
    }

} catch (Exception $e){
    $conn->rollback();
    back($e->getMessage());
}
?>