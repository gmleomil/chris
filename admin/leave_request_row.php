<?php
include 'includes/session.php';
header('Content-Type: application/json');

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if($id <= 0){
  echo json_encode(['status'=>false,'message'=>'Invalid ID']);
  exit;
}

$sql = "
  SELECT
    r.leave_id,
    r.emp_code,
    CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
    e.emp_status,
    r.date_from, r.time_from,
    r.date_to, r.time_to,
    r.total_days,
    r.reason,
    r.other_leave_specify,
    r.leave_without_pay,
    r.early_departure,
    r.arrange_classes_notified,
    r.arrange_classworks_left,
    r.arrange_location_of_classwork,
    r.supervisor_name,
    r.status,
    r.created_at,
    r.approved_by,
    r.approved_at,
    r.rejection_reason,
    t.leave_code,
    t.leave_name
  FROM tbl_leave_request r
  JOIN tbl_employee e ON e.emp_code = r.emp_code
  JOIN tbl_leave_types t ON t.leave_type_id = r.leave_type_id
  WHERE r.leave_id = ?
  LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  echo json_encode(['status'=>false,'message'=>'Not found']);
  exit;
}

echo json_encode(['status'=>true,'data'=>$row]);
