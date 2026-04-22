<?php
include 'includes/session.php';
header('Content-Type: application/json');

// DataTables parameters
$draw   = isset($_POST['draw']) ? (int)$_POST['draw'] : 0;
$start  = isset($_POST['start']) ? (int)$_POST['start'] : 0;
$length = isset($_POST['length']) ? (int)$_POST['length'] : 10;

$orderCol = isset($_POST['order'][0]['column']) ? (int)$_POST['order'][0]['column'] : 0;
$orderDir = isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc' ? 'DESC' : 'ASC';

$searchValue = '';
if (isset($_POST['search']['value'])) {
  $searchValue = trim($_POST['search']['value']);
}

// Filters
$period   = isset($_POST['period']) ? (int)$_POST['period'] : 0;
$division = isset($_POST['division']) ? (int)$_POST['division'] : 0;
$statusIn = isset($_POST['status']) ? trim($_POST['status']) : 'all';

// Status mapping (same as your old file)
$allowedStatuses = [
  'all'      => null,
  'Pending'  => 0,
  'Approved' => 1,
  'Rejected' => 2,
];

if (!array_key_exists($statusIn, $allowedStatuses)) {
  $statusIn = 'all';
}

// If required filters are missing, return empty
if ($period <= 0 || $division <= 0) {
  echo json_encode([
    "draw" => $draw,
    "recordsTotal" => 0,
    "recordsFiltered" => 0,
    "data" => []
  ]);
  exit;
}

/**
 * BASE query (matches your old grade_table_fetch.php)
 * One row per class using aggregates.
 */
$baseSelect = "
  SELECT
      cs.class_schedule_id,
      cs.class_schedule_code,
      s.subject_code,
      MAX(tgs.is_finalized) AS status,
      MAX(tgs.remarks)      AS remarks,
      CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS instructor
  FROM tbl_grade_submissions tgs
  JOIN tbl_class_schedule cs ON tgs.sg_class_id = cs.class_schedule_id
  JOIN tbl_subject s         ON cs.cssubject_id = s.subject_id
  JOIN tbl_employee e        ON cs.csemp_id = e.emp_id
  WHERE tgs.sg_period_id = ?
    AND tgs.div_id = ?
";

// WHERE search (on groupable fields)
$whereSearch = "";
$params = [$period, $division];
$types  = "ii";

if ($searchValue !== "") {
  $whereSearch = " AND (
      cs.class_schedule_code LIKE ?
      OR s.subject_code LIKE ?
      OR e.emp_last_name LIKE ?
      OR e.emp_first_name LIKE ?
    ) ";
  $like = "%{$searchValue}%";
  array_push($params, $like, $like, $like, $like);
  $types .= "ssss";
}

// GROUP BY same as old
$groupBy = " GROUP BY tgs.sg_class_id, s.subject_code, instructor ";

// HAVING filters (status + remark search)
$having = "";
$havingParams = [];
$havingTypes  = "";

if ($allowedStatuses[$statusIn] !== null) {
  $having .= ($having ? " AND " : " HAVING ") . " MAX(tgs.is_finalized) = ? ";
  $havingParams[] = $allowedStatuses[$statusIn];
  $havingTypes   .= "i";
}

// If search includes 'approved/pending/rejected', apply to status as well
if ($searchValue !== "") {
  $sv = strtolower($searchValue);
  if ($sv === "approved" || $sv === "pending" || $sv === "rejected") {
    $map = ($sv === "approved") ? 1 : (($sv === "rejected") ? 2 : 0);
    $having .= ($having ? " AND " : " HAVING ") . " MAX(tgs.is_finalized) = ? ";
    $havingParams[] = $map;
    $havingTypes   .= "i";
  } else {
    // search remarks (aggregate)
    $having .= ($having ? " AND " : " HAVING ") . " (COALESCE(MAX(tgs.remarks),'') LIKE ?) ";
    $havingParams[] = "%{$searchValue}%";
    $havingTypes   .= "s";
  }
}

// ORDER columns mapping (DataTables columns)
$orderMap = [
  0 => "cs.class_schedule_code",
  1 => "s.subject_code",
  2 => "instructor",
  3 => "status",
  4 => "remarks"
];
$orderBy = isset($orderMap[$orderCol]) ? $orderMap[$orderCol] : "cs.class_schedule_code";
$orderSql = " ORDER BY {$orderBy} {$orderDir} ";

/**
 * COUNT TOTAL (no search, no remarks-search having)
 * but WITH optional status filter
 */
$countParams = [$period, $division];
$countTypes  = "ii";

$countHaving = "";
if ($allowedStatuses[$statusIn] !== null) {
  $countHaving = " HAVING MAX(tgs.is_finalized) = ? ";
  $countParams[] = $allowedStatuses[$statusIn];
  $countTypes   .= "i";
}

$countTotalSql = "
  SELECT COUNT(*) AS cnt FROM (
    {$baseSelect}
    {$groupBy}
    {$countHaving}
  ) x
";

$stmt = $conn->prepare($countTotalSql);
if (!$stmt) {
  echo json_encode(["draw"=>$draw,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]);
  exit;
}
$stmt->bind_param($countTypes, ...$countParams);
$stmt->execute();
$recordsTotal = (int)$stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

/**
 * COUNT FILTERED (with search + having)
 */
$countFilteredSql = "
  SELECT COUNT(*) AS cnt FROM (
    {$baseSelect}
    {$whereSearch}
    {$groupBy}
    {$having}
  ) y
";

$filteredParams = array_merge($params, $havingParams);
$filteredTypes  = $types . $havingTypes;

$stmt = $conn->prepare($countFilteredSql);
if (!$stmt) {
  echo json_encode(["draw"=>$draw,"recordsTotal"=>$recordsTotal,"recordsFiltered"=>0,"data"=>[]]);
  exit;
}
$stmt->bind_param($filteredTypes, ...$filteredParams);
$stmt->execute();
$recordsFiltered = (int)$stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

/**
 * DATA PAGE
 */
$dataSql = "
  {$baseSelect}
  {$whereSearch}
  {$groupBy}
  {$having}
  {$orderSql}
  LIMIT ? OFFSET ?
";

$pageParams = array_merge($filteredParams, [$length, $start]);
$pageTypes  = $filteredTypes . "ii";

$stmt = $conn->prepare($dataSql);
if (!$stmt) {
  echo json_encode(["draw"=>$draw,"recordsTotal"=>$recordsTotal,"recordsFiltered"=>$recordsFiltered,"data"=>[]]);
  exit;
}
$stmt->bind_param($pageTypes, ...$pageParams);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
  $statusNum = (int)$row['status'];

  if ($statusNum === 1) {
    $statusBadge = '<span class="badge bg-green">Approved</span>';
  } elseif ($statusNum === 2) {
    $statusBadge = '<span class="badge bg-red">Rejected</span>';
  } else {
    $statusBadge = '<span class="badge bg-yellow">Pending</span>';
  }

  $remarks = ($row['remarks'] !== null && $row['remarks'] !== '') ? htmlspecialchars($row['remarks']) : '-';

  $id = (int)$row['class_schedule_id'];

  $approveBtn = ($statusNum !== 1)
    ? "<button class='btn btn-success btn-sm approve btn-flat' data-id='{$id}'><i class='fa fa-check'></i> Approve</button>"
    : "";

  $rejectBtn  = "<button class='btn btn-danger btn-sm reject btn-flat' data-id='{$id}'><i class='fa fa-times'></i> Reject</button>";

  $actions = "
    <button class='btn btn-info btn-sm view btn-flat' data-id='{$id}'><i class='fa fa-eye'></i> View</button>
    {$approveBtn}
    {$rejectBtn}
  ";

  // DataTables expects array per row (same column order as table)
  $data[] = [
    htmlspecialchars($row['class_schedule_code']),
    htmlspecialchars($row['subject_code']),
    htmlspecialchars($row['instructor']),
    $statusBadge,
    $remarks,
    $actions
  ];
}
$stmt->close();
$conn->close();

echo json_encode([
  "draw" => $draw,
  "recordsTotal" => $recordsTotal,
  "recordsFiltered" => $recordsFiltered,
  "data" => $data
]);
