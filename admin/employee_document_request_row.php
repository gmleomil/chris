<?php
include 'includes/session.php';

header('Content-Type: application/json');

function out($arr){
    echo json_encode($arr);
    exit();
}

function htext($v){
    return trim((string)$v);
}

if(!isset($_POST['req_id'])){
    out(['error' => 'Missing request ID.']);
}

$req_id = (int)$_POST['req_id'];
if($req_id <= 0){
    out(['error' => 'Invalid request ID.']);
}

$checkTable = $conn->query("SHOW TABLES LIKE 'tbl_employee_document_requests'");
if(!$checkTable || $checkTable->num_rows === 0){
    out(['error' => 'Document request table not found.']);
}

$sql = "
    SELECT
        r.*,
        dt.doc_type_name,
        dt.doc_type_desc,
        e.emp_first_name,
        e.emp_middle_name,
        e.emp_last_name,
        ua.ua_first_name,
        ua.ua_last_name
    FROM tbl_employee_document_requests r
    LEFT JOIN tbl_document_types dt ON dt.doc_type_id = r.doc_type_id
    LEFT JOIN tbl_employee e ON e.emp_id = r.emp_id
    LEFT JOIN tbl_user_account ua ON ua.ua_id = r.reviewed_by
    WHERE r.req_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if(!$stmt){
    out(['error' => 'Failed to prepare request lookup.']);
}

$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){
    out(['error' => 'Document request not found.']);
}

$status = strtoupper((string)($row['request_status'] ?? 'PENDING'));
if($status === 'PENDING'){
    $status_badge = "<span class='label label-warning'>PENDING</span>";
} elseif($status === 'APPROVED'){
    $status_badge = "<span class='label label-success'>APPROVED</span>";
} else {
    $status_badge = "<span class='label label-danger'>REJECTED</span>";
}

$emp_name = trim(
    htext($row['emp_last_name']).', '.
    htext($row['emp_first_name']).' '.
    htext($row['emp_middle_name'])
);

$turnaround_text = '-';
if($row['turnaround_hours'] !== null && $row['turnaround_hours'] !== ''){
    $turnaround_text = number_format((float)$row['turnaround_hours'], 2).' hrs';
    if($row['turnaround_days'] !== null && $row['turnaround_days'] !== ''){
        $turnaround_text .= ' / '.number_format((float)$row['turnaround_days'], 2).' days';
    }
}

$file_size_text = '-';
if(isset($row['file_size']) && (int)$row['file_size'] > 0){
    $file_size_text = number_format(((int)$row['file_size']) / 1024, 2) . ' KB';
}

// pending request files are expected here
$view_url = '';
if(!empty($row['file_name'])){
    $view_url = 'employee_document_request_view.php?req_id='.(int)$row['req_id'];
}

out([
    'req' => [
        'req_id'             => (int)$row['req_id'],
        'emp_id'             => (int)($row['emp_id'] ?? 0),
        'emp_code'           => $row['emp_code'] ?? '',
        'emp_name'           => $emp_name,
        'doc_type_id'        => (int)($row['doc_type_id'] ?? 0),
        'doc_type_name'      => $row['doc_type_name'] ?? '',
        'doc_type_desc'      => $row['doc_type_desc'] ?? '',
        'doc_number'         => $row['doc_number'] ?? '',
        'issue_date'         => $row['issue_date'] ?? '',
        'expiry_date'        => $row['expiry_date'] ?? '',
        'original_name'      => $row['original_name'] ?? '',
        'file_name'          => $row['file_name'] ?? '',
        'file_size'          => (int)($row['file_size'] ?? 0),
        'file_size_text'     => $file_size_text,
        'employee_remarks'   => $row['employee_remarks'] ?? '',
        'admin_remarks'      => $row['admin_remarks'] ?? '',
        'request_status'     => $status,
        'status_badge'       => $status_badge,
        'requested_at'       => $row['requested_at'] ?? '',
        'reviewed_at'        => $row['reviewed_at'] ?? '',
        'turnaround_text'    => $turnaround_text,
        'reviewed_by_name'   => trim(($row['ua_first_name'] ?? '').' '.($row['ua_last_name'] ?? '')),
        'view_url'           => $view_url
    ]
]);
?>