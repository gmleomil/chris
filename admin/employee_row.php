<?php
include 'includes/session.php';

header('Content-Type: application/json');

if (!isset($_POST['id'])) {
  echo json_encode([]);
  exit;
}

$id = (int)$_POST['id'];

$sql = "SELECT
          e.emp_id,
          e.emp_code,
          e.emp_first_name,
          e.emp_middle_name,
          e.emp_last_name,

          e.emp_photo,  -- ✅ ADD THIS (correct column)

          e.emp_gender,
          e.birthdate,
          e.place_of_birth,
          e.is_active,
          e.civil_status,

          e.emp_address,
          e.email,
          e.contact_no,

          e.is_tesda,
          e.tesda_cert,

          e.position_id,
          e.employment_date,

          e.emp_sss,
          e.emp_philhealth,
          e.emp_pagibig,
          e.emp_tin,

          e.emp_g_name,
          e.emp_g_address,
          e.emp_g_occu,
          e.emp_g_contact,

          e.required_subject_load,
          e.emp_status,
          e.emp_designation,
          e.dsg_id,

          e.degree_attained,

          e.elem_school_attended,
          e.elem_year_graduated,
          e.elem_awards_attained,

          e.sec_school_attended,
          e.sec_year_graduated,
          e.sec_awards_attained,

          e.ter_school_attended,
          e.ter_year_graduated,
          e.ter_awards_attained,

          e.postgrad_school_attended,
          e.postgrad_year_graduated,
          e.postgrad_awards_attained,

          e.eligibility_acquired,
          e.license_number,
          e.license_valid_until,
          e.license_rating,

          p.position_name,
          d.dsg_name
        FROM tbl_employee e
        LEFT JOIN tbl_positions p ON p.position_id = e.position_id
        LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
        WHERE e.emp_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  echo json_encode([
    "error" => true,
    "message" => "Prepare failed",
    "mysql_error" => $conn->error
  ]);
  exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;

$stmt->close();

if (!$row) {
  echo json_encode([]);
  exit;
}

// Normalize dropdown fields
$row['position_id'] = isset($row['position_id']) && $row['position_id'] !== null ? (int)$row['position_id'] : 0;
$row['dsg_id'] = isset($row['dsg_id']) && $row['dsg_id'] !== null ? (int)$row['dsg_id'] : "";

// ✅ Normalize photo (avoid null issues in JS)
$row['emp_photo'] = isset($row['emp_photo']) ? trim((string)$row['emp_photo']) : "";

// Return JSON
echo json_encode($row);
exit;
?>
