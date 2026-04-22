<?php
include 'includes/session.php';
header('Content-Type: application/json');

if(!isset($_POST['id'])){
  echo json_encode([]);
  exit;
}
$id = (int)$_POST['id'];

$sql = "SELECT dsg_id, dsg_name, dsg_code, is_active, created_at
        FROM tbl_designations
        WHERE dsg_id=?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){ echo json_encode([]); exit; }

$row['dsg_id'] = (int)$row['dsg_id'];
$row['is_active'] = (int)$row['is_active'];
$row['dsg_code'] = $row['dsg_code'] ?? '';

echo json_encode($row);
exit;
