<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json');

function hasTable($conn, $table){
  $t = $conn->real_escape_string($table);
  $q = $conn->query("SHOW TABLES LIKE '{$t}'");
  return ($q && $q->num_rows > 0);
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function detectDateColumn($conn, $table, array $candidates){
  foreach($candidates as $c){
    if(hasColumn($conn, $table, $c)) return $c;
  }
  return null;
}

function getPendingModuleStats($conn, $table, $statusCol, $pendingValue, array $dateCandidates){
  $out = [
    'count' => 0,
    'overdue' => 0
  ];

  if(!hasTable($conn, $table) || !hasColumn($conn, $table, $statusCol)){
    return $out;
  }

  $dateCol = detectDateColumn($conn, $table, $dateCandidates);

  $sql = "SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$statusCol}`=?";
  $stmt = $conn->prepare($sql);
  if($stmt){
    $stmt->bind_param("s", $pendingValue);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $out['count'] = (int)($row['c'] ?? 0);
    $stmt->close();
  }

  if($dateCol){
    $sql = "SELECT COUNT(*) AS c
            FROM `{$table}`
            WHERE `{$statusCol}`=?
              AND `{$dateCol}` IS NOT NULL
              AND `{$dateCol}` <= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $stmt = $conn->prepare($sql);
    if($stmt){
      $stmt->bind_param("s", $pendingValue);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $out['overdue'] = (int)($row['c'] ?? 0);
      $stmt->close();
    }
  }

  return $out;
}

$upd = getPendingModuleStats($conn, 'tbl_employee_update_requests', 'request_status', 'PENDING', ['requested_at','created_at','request_date']);
$doc = getPendingModuleStats($conn, 'tbl_employee_document_requests', 'request_status', 'PENDING', ['requested_at','created_at']);
$osd = getPendingModuleStats($conn, 'tbl_attendance_osd', 'status', 'PENDING', ['created_at']);
$lev = getPendingModuleStats($conn, 'tbl_leave_request', 'status', 'PENDING', ['created_at']);
$coe = getPendingModuleStats($conn, 'tbl_coe_requests', 'status', 'PENDING', ['requested_at','created_at']);

$total = $upd['count'] + $doc['count'] + $osd['count'] + $lev['count'] + $coe['count'];
$overdue = $upd['overdue'] + $doc['overdue'] + $osd['overdue'] + $lev['overdue'] + $coe['overdue'];

echo json_encode([
  'ok' => true,
  'total' => $total,
  'overdue_total' => $overdue,
  'modules' => [
    [
      'label' => 'Employee Update Requests',
      'count' => $upd['count'],
      'overdue' => $upd['overdue'],
      'url' => 'employee_update_requests.php'
    ],
    [
      'label' => 'Employee Document Requests',
      'count' => $doc['count'],
      'overdue' => $doc['overdue'],
      'url' => 'employee_document_requests.php'
    ],
    [
      'label' => 'OSD Requests',
      'count' => $osd['count'],
      'overdue' => $osd['overdue'],
      'url' => 'attendance_osd.php?status=PENDING'
    ],
    [
      'label' => 'Leave Requests',
      'count' => $lev['count'],
      'overdue' => $lev['overdue'],
      'url' => 'leave_requests_admin.php?status=PENDING'
    ],
    [
      'label' => 'COE Requests',
      'count' => $coe['count'],
      'overdue' => $coe['overdue'],
      'url' => 'coe_requests_admin.php?status=PENDING'
    ]
  ]
], JSON_UNESCAPED_SLASHES);