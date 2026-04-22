<?php
include 'includes/session.php';

// Inputs
$period   = isset($_POST['period'])   ? (int)$_POST['period']   : 0;
$division = isset($_POST['division']) ? (int)$_POST['division'] : 0;
$statusIn = isset($_POST['status'])   ? trim($_POST['status'])  : 'all';

// Allowed statuses -> numeric mapping for tgs.is_finalized
// Adjust numbers if your schema uses different codes.
$allowedStatuses = [
  'all'      => null,
  'Pending'  => 0,
  'Approved' => 1,
  'Rejected' => 2,
];

// Fallback to 'all' if unexpected value
if (!array_key_exists($statusIn, $allowedStatuses)) {
  $statusIn = 'all';
}

$output = '';

// Build base query
// Note: using aggregates to get 1 row per class; MAX(...) assumes the final row reflects current state.
// If you have a timestamp/ID column for "latest submission", switch to ORDER BY + GROUP_CONCAT or a subquery.
$sql = "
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
  GROUP BY tgs.sg_class_id, s.subject_code, instructor
";

// Apply HAVING for status if not 'all'
$params = [$period, $division];
$types  = "ii";

if ($allowedStatuses[$statusIn] !== null) {
  $sql .= " HAVING MAX(tgs.is_finalized) = ? ";
  $params[] = $allowedStatuses[$statusIn];
  $types   .= "i";
}

$sql .= " ORDER BY cs.class_schedule_code ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  echo '<tr><td colspan="6" class="text-center text-danger">Query error.</td></tr>';
  exit;
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo '<tr><td colspan="6" class="text-center text-muted">No records found.</td></tr>';
  $stmt->close();
  $conn->close();
  exit;
}

while ($row = $result->fetch_assoc()) {
  $statusNum = (int)$row['status'];

  // Badges (AdminLTE)
  if ($statusNum === 1) {
    $statusBadge = '<span class="badge bg-green">Approved</span>';
  } elseif ($statusNum === 2) {
    $statusBadge = '<span class="badge bg-red">Rejected</span>';
  } else {
    $statusBadge = '<span class="badge bg-yellow">Pending</span>';
  }

  $remarks   = $row['remarks'] ? htmlspecialchars($row['remarks']) : '-';

  // Show Approve if not currently approved (i.e., pending or rejected)
  $approveBtn = ($statusNum !== 1)
    ? "<button class='btn btn-success btn-sm approve btn-flat' data-id='" . (int)$row['class_schedule_id'] . "'><i class='fa fa-check'></i> Approve</button>"
    : "";

  // (Optional) Hide Reject if Approved — JS also handles this after load
  $rejectBtn = "<button class='btn btn-danger btn-sm reject btn-flat' data-id='" . (int)$row['class_schedule_id'] . "'><i class='fa fa-times'></i> Reject</button>";

  $output .= "<tr>
    <td>".htmlspecialchars($row['class_schedule_code'])."</td>
    <td>".htmlspecialchars($row['subject_code'])."</td>
    <td>".htmlspecialchars($row['instructor'])."</td>
    <td>{$statusBadge}</td>
    <td>{$remarks}</td>
    <td>
      <button class='btn btn-info btn-sm view btn-flat' data-id='".(int)$row['class_schedule_id']."'><i class='fa fa-eye'></i> View</button>
      {$approveBtn}
      {$rejectBtn}
    </td>
  </tr>";
}

echo $output;

$stmt->close();
$conn->close();
