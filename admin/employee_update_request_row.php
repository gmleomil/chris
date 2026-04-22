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

$checkTable = $conn->query("SHOW TABLES LIKE 'tbl_employee_update_requests'");
if(!$checkTable || $checkTable->num_rows === 0){
    out(['error' => 'Request table not found.']);
}

$sql = "
    SELECT
        r.*,
        e.emp_first_name AS cur_emp_first_name,
        e.emp_middle_name AS cur_emp_middle_name,
        e.emp_last_name AS cur_emp_last_name,
        e.emp_gender AS cur_emp_gender,
        e.birthdate AS cur_birthdate,
        e.place_of_birth AS cur_place_of_birth,
        e.civil_status AS cur_civil_status,
        e.emp_address AS cur_emp_address,
        e.email AS cur_email,
        e.contact_no AS cur_contact_no,

        e.school_graduated AS cur_school_graduated,
        e.year_graduated AS cur_year_graduated,
        e.degree_attained AS cur_degree_attained,

        e.elem_school_attended AS cur_elem_school_attended,
        e.elem_year_graduated AS cur_elem_year_graduated,
        e.elem_awards_attained AS cur_elem_awards_attained,

        e.sec_school_attended AS cur_sec_school_attended,
        e.sec_year_graduated AS cur_sec_year_graduated,
        e.sec_awards_attained AS cur_sec_awards_attained,

        e.ter_school_attended AS cur_ter_school_attended,
        e.ter_year_graduated AS cur_ter_year_graduated,
        e.ter_awards_attained AS cur_ter_awards_attained,

        e.postgrad_school_attended AS cur_postgrad_school_attended,
        e.postgrad_year_graduated AS cur_postgrad_year_graduated,
        e.postgrad_awards_attained AS cur_postgrad_awards_attained,

        e.eligibility_acquired AS cur_eligibility_acquired,
        e.license_number AS cur_license_number,
        e.license_valid_until AS cur_license_valid_until,
        e.license_rating AS cur_license_rating,

        e.emp_g_name AS cur_emp_g_name,
        e.emp_g_address AS cur_emp_g_address,
        e.emp_g_occu AS cur_emp_g_occu,
        e.emp_g_contact AS cur_emp_g_contact,

        e.is_tesda AS cur_is_tesda,
        e.tesda_cert AS cur_tesda_cert,
        e.emp_sss AS cur_emp_sss,
        e.emp_philhealth AS cur_emp_philhealth,
        e.emp_pagibig AS cur_emp_pagibig,
        e.emp_tin AS cur_emp_tin,

        ua.ua_first_name,
        ua.ua_last_name
    FROM tbl_employee_update_requests r
    LEFT JOIN tbl_employee e ON e.emp_id = r.emp_id
    LEFT JOIN tbl_user_account ua ON ua.ua_id = r.reviewed_by
    WHERE r.req_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if(!$stmt){
    out(['error' => 'Failed to prepare request query.']);
}

$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){
    out(['error' => 'Request not found.']);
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
    htext($row['cur_emp_last_name']).', '.
    htext($row['cur_emp_first_name']).' '.
    htext($row['cur_emp_middle_name'])
);

$turnaround_text = '-';
if($row['turnaround_hours'] !== null && $row['turnaround_hours'] !== ''){
    $turnaround_text = number_format((float)$row['turnaround_hours'], 2).' hrs';
    if($row['turnaround_days'] !== null && $row['turnaround_days'] !== ''){
        $turnaround_text .= ' / '.number_format((float)$row['turnaround_days'], 2).' days';
    }
}

$request = [
    'emp_first_name'            => $row['emp_first_name'] ?? '',
    'emp_middle_name'           => $row['emp_middle_name'] ?? '',
    'emp_last_name'             => $row['emp_last_name'] ?? '',
    'emp_gender'                => $row['emp_gender'] ?? '',
    'birthdate'                 => $row['birthdate'] ?? '',
    'place_of_birth'            => $row['place_of_birth'] ?? '',
    'civil_status'              => $row['civil_status'] ?? '',
    'emp_address'               => $row['emp_address'] ?? '',
    'email'                     => $row['email'] ?? '',
    'contact_no'                => $row['contact_no'] ?? '',

    'school_graduated'          => $row['school_graduated'] ?? '',
    'year_graduated'            => $row['year_graduated'] ?? '',
    'degree_attained'           => $row['degree_attained'] ?? '',

    'elem_school_attended'      => $row['elem_school_attended'] ?? '',
    'elem_year_graduated'       => $row['elem_year_graduated'] ?? '',
    'elem_awards_attained'      => $row['elem_awards_attained'] ?? '',

    'sec_school_attended'       => $row['sec_school_attended'] ?? '',
    'sec_year_graduated'        => $row['sec_year_graduated'] ?? '',
    'sec_awards_attained'       => $row['sec_awards_attained'] ?? '',

    'ter_school_attended'       => $row['ter_school_attended'] ?? '',
    'ter_year_graduated'        => $row['ter_year_graduated'] ?? '',
    'ter_awards_attained'       => $row['ter_awards_attained'] ?? '',

    'postgrad_school_attended'  => $row['postgrad_school_attended'] ?? '',
    'postgrad_year_graduated'   => $row['postgrad_year_graduated'] ?? '',
    'postgrad_awards_attained'  => $row['postgrad_awards_attained'] ?? '',

    'eligibility_acquired'      => $row['eligibility_acquired'] ?? '',
    'license_number'            => $row['license_number'] ?? '',
    'license_valid_until'       => $row['license_valid_until'] ?? '',
    'license_rating'            => $row['license_rating'] ?? '',

    'emp_g_name'                => $row['emp_g_name'] ?? '',
    'emp_g_address'             => $row['emp_g_address'] ?? '',
    'emp_g_occu'                => $row['emp_g_occu'] ?? '',
    'emp_g_contact'             => $row['emp_g_contact'] ?? '',

    'is_tesda'                  => $row['is_tesda'] ?? '',
    'tesda_cert'                => $row['tesda_cert'] ?? '',
    'emp_sss'                   => $row['emp_sss'] ?? '',
    'emp_philhealth'            => $row['emp_philhealth'] ?? '',
    'emp_pagibig'               => $row['emp_pagibig'] ?? '',
    'emp_tin'                   => $row['emp_tin'] ?? '',
];

$current = [
    'emp_first_name'            => $row['cur_emp_first_name'] ?? '',
    'emp_middle_name'           => $row['cur_emp_middle_name'] ?? '',
    'emp_last_name'             => $row['cur_emp_last_name'] ?? '',
    'emp_gender'                => $row['cur_emp_gender'] ?? '',
    'birthdate'                 => $row['cur_birthdate'] ?? '',
    'place_of_birth'            => $row['cur_place_of_birth'] ?? '',
    'civil_status'              => $row['cur_civil_status'] ?? '',
    'emp_address'               => $row['cur_emp_address'] ?? '',
    'email'                     => $row['cur_email'] ?? '',
    'contact_no'                => $row['cur_contact_no'] ?? '',

    'school_graduated'          => $row['cur_school_graduated'] ?? '',
    'year_graduated'            => $row['cur_year_graduated'] ?? '',
    'degree_attained'           => $row['cur_degree_attained'] ?? '',

    'elem_school_attended'      => $row['cur_elem_school_attended'] ?? '',
    'elem_year_graduated'       => $row['cur_elem_year_graduated'] ?? '',
    'elem_awards_attained'      => $row['cur_elem_awards_attained'] ?? '',

    'sec_school_attended'       => $row['cur_sec_school_attended'] ?? '',
    'sec_year_graduated'        => $row['cur_sec_year_graduated'] ?? '',
    'sec_awards_attained'       => $row['cur_sec_awards_attained'] ?? '',

    'ter_school_attended'       => $row['cur_ter_school_attended'] ?? '',
    'ter_year_graduated'        => $row['cur_ter_year_graduated'] ?? '',
    'ter_awards_attained'       => $row['cur_ter_awards_attained'] ?? '',

    'postgrad_school_attended'  => $row['cur_postgrad_school_attended'] ?? '',
    'postgrad_year_graduated'   => $row['cur_postgrad_year_graduated'] ?? '',
    'postgrad_awards_attained'  => $row['cur_postgrad_awards_attained'] ?? '',

    'eligibility_acquired'      => $row['cur_eligibility_acquired'] ?? '',
    'license_number'            => $row['cur_license_number'] ?? '',
    'license_valid_until'       => $row['cur_license_valid_until'] ?? '',
    'license_rating'            => $row['cur_license_rating'] ?? '',

    'emp_g_name'                => $row['cur_emp_g_name'] ?? '',
    'emp_g_address'             => $row['cur_emp_g_address'] ?? '',
    'emp_g_occu'                => $row['cur_emp_g_occu'] ?? '',
    'emp_g_contact'             => $row['cur_emp_g_contact'] ?? '',

    'is_tesda'                  => $row['cur_is_tesda'] ?? '',
    'tesda_cert'                => $row['cur_tesda_cert'] ?? '',
    'emp_sss'                   => $row['cur_emp_sss'] ?? '',
    'emp_philhealth'            => $row['cur_emp_philhealth'] ?? '',
    'emp_pagibig'               => $row['cur_emp_pagibig'] ?? '',
    'emp_tin'                   => $row['cur_emp_tin'] ?? '',
];

out([
    'req' => [
        'req_id'           => (int)$row['req_id'],
        'emp_id'           => (int)$row['emp_id'],
        'emp_code'         => $row['emp_code'] ?? '',
        'emp_name'         => $emp_name,
        'request_status'   => $status,
        'status_badge'     => $status_badge,
        'requested_at'     => $row['requested_at'] ?? '',
        'reviewed_at'      => $row['reviewed_at'] ?? '',
        'turnaround_text'  => $turnaround_text,
        'admin_remarks'    => $row['admin_remarks'] ?? '',
        'reviewed_by_name' => trim(($row['ua_first_name'] ?? '').' '.($row['ua_last_name'] ?? ''))
    ],
    'current' => $current,
    'request' => $request
]);