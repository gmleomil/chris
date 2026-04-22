<?php
include 'includes/session.php';
header('Content-Type: application/json');

if(!isset($_POST['id'])){
  echo json_encode([]);
  exit;
}

$id = (int)$_POST['id'];

$sql = "SELECT position_id, position_name, position_level, is_active, created_at
        FROM tbl_positions
        WHERE position_id=?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if(!$row){ echo json_encode([]); exit; }

$row['position_id'] = (int)$row['position_id'];
$row['position_level'] = (int)$row['position_level'];
$row['is_active'] = (int)$row['is_active'];

echo json_encode($row);
exit;
