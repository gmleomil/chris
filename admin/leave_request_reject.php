<?php
include 'includes/session.php';
include 'includes/audit_log.php';

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function computeTurnaroundMetrics($requested_at, $processed_at = null){
  $result = ['hours'=>null,'days'=>null];

  if(empty($requested_at)) return $result;

  try{
    $start = new DateTime((string)$requested_at);
    $end   = !empty($processed_at) ? new DateTime((string)$processed_at) : new DateTime();

    $seconds = $end->getTimestamp() - $start->getTimestamp();
    if($seconds < 0) $seconds = 0;

    $result['hours'] = round($seconds / 3600, 2);
    $result['days']  = round($seconds / 86400, 2);
  }catch(Exception $e){
    $result['hours'] = null;
    $result['days']  = null;
  }

  return $result;
}

$leave_id = isset($_POST['leave_id']) ? (int)$_POST['leave_id'] : 0;
$reason = trim($_POST['rejection_reason'] ?? '');
$uid = (int)($user['ua_id'] ?? 0);

if($leave_id<=0 || $reason===''){
  $_SESSION['error'] = "Invalid rejection.";
  header("Location: leave_requests_admin.php?status=PENDING");
  exit;
}

$hasTurnaroundHours = hasColumn($conn, 'tbl_leave_request', 'turnaround_hours');
$hasTurnaroundDays  = hasColumn($conn, 'tbl_leave_request', 'turnaround_days');

// =====================================================
// FETCH REQUEST
// =====================================================
$stmtInfo = $conn->prepare("
  SELECT r.emp_code, r.date_from, r.date_to, r.created_at, t.leave_code
  FROM tbl_leave_request r
  JOIN tbl_leave_types t ON t.leave_type_id = r.leave_type_id
  WHERE r.leave_id=? LIMIT 1
");
$stmtInfo->bind_param("i", $leave_id);
$stmtInfo->execute();
$info = $stmtInfo->get_result()->fetch_assoc();
$stmtInfo->close();

if(!$info){
  $_SESSION['error'] = "Leave request not found.";
  header("Location: leave_requests_admin.php?status=PENDING");
  exit;
}

$emp_code   = $info['emp_code'];
$date_from  = $info['date_from'];
$date_to    = $info['date_to'];
$leave_code = $info['leave_code'];

// =====================================================
// EMPLOYEE NAME
// =====================================================
$empName = '';
$stmtEmp = $conn->prepare("
  SELECT emp_first_name, emp_middle_name, emp_last_name
  FROM tbl_employee
  WHERE emp_code=? LIMIT 1
");
$stmtEmp->bind_param("s", $emp_code);
$stmtEmp->execute();
$row = $stmtEmp->get_result()->fetch_assoc();
$stmtEmp->close();

if($row){
  $empName = trim(
    ($row['emp_first_name'] ?? '').' '.
    ($row['emp_middle_name'] ?? '').' '.
    ($row['emp_last_name'] ?? '')
  );
}

// =====================================================
// TURNAROUND
// =====================================================
$processed_at = date('Y-m-d H:i:s');
$metrics = computeTurnaroundMetrics($info['created_at'] ?? null, $processed_at);
$turnaround_hours = $metrics['hours'];
$turnaround_days  = $metrics['days'];

// =====================================================
// UPDATE
// =====================================================
if($hasTurnaroundHours && $hasTurnaroundDays){

  $stmt = $conn->prepare("
    UPDATE tbl_leave_request
    SET status='REJECTED',
        rejection_reason=?,
        approved_by=?,
        approved_at=?,
        turnaround_hours=?,
        turnaround_days=?
    WHERE leave_id=? AND status='PENDING'
  ");

  $stmt->bind_param("sisd di",
    $reason,
    $uid,
    $processed_at,
    $turnaround_hours,
    $turnaround_days,
    $leave_id
  );

}else{

  $stmt = $conn->prepare("
    UPDATE tbl_leave_request
    SET status='REJECTED',
        rejection_reason=?,
        approved_by=?,
        approved_at=?
    WHERE leave_id=? AND status='PENDING'
  ");

  $stmt->bind_param("sisi",
    $reason,
    $uid,
    $processed_at,
    $leave_id
  );
}

if($stmt->execute()){

  // ==========================
  // AUDIT LOG
  // ==========================
  $desc = "Rejected leave request #{$leave_id} for emp_code={$emp_code}";

  if($empName !== ''){
    $desc .= " ({$empName})";
  }

  $desc .= " | {$date_from} to {$date_to}";
  $desc .= " | Leave Type: {$leave_code}";
  $desc .= " | Approved At: {$processed_at}";

  if($turnaround_hours !== null){
    $desc .= " | Turnaround: {$turnaround_hours} hrs";
  }

  if($turnaround_days !== null){
    $desc .= " / {$turnaround_days} days";
  }

  $desc .= " | Reason: ".substr($reason,0,200);

  auditLog(
    $conn,
    'LEAVE_REQUEST',
    'REJECT',
    (string)$leave_id,
    $desc
  );

  $_SESSION['success'] = "Request rejected.";

}else{
  $_SESSION['error'] = "Reject failed: ".$conn->error;
}

$stmt->close();

header("Location: leave_requests_admin.php?status=PENDING");
exit;