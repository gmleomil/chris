<?php
include 'includes/session.php';
header('Content-Type: application/json');

$emp_code = trim($_POST['emp_code'] ?? '');
$year = (int)($_POST['year'] ?? 0);

if($emp_code === '' || $year <= 0){
  echo json_encode(['status'=>false,'message'=>'Invalid request']);
  exit;
}

$sql = "
  SELECT
    t.leave_code, t.leave_name, t.is_unlimited,
    c.total_credits, c.used_credits, c.remaining_credits
  FROM tbl_leave_types t
  LEFT JOIN tbl_leave_credits c
    ON c.leave_type_id=t.leave_type_id
   AND c.emp_code=?
   AND c.year_applicable=?
  WHERE t.is_active=1
  ORDER BY t.leave_name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $emp_code, $year);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while($r = $res->fetch_assoc()){
  $data[] = $r;
}
$stmt->close();

echo json_encode(['status'=>true,'data'=>$data]);
