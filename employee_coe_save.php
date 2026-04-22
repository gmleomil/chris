<?php
include 'includes/session.php';

date_default_timezone_set('Asia/Manila');

function back($msg, $type='error'){
  $_SESSION[$type] = $msg;
  header("Location: employee_coe.php");
  exit();
}

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

// ==========================
// SESSION CHECK
// ==========================
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  back("Invalid request.");
}

if(!isset($_POST['submit'])){
  back("Invalid submission.");
}

$emp_id   = (int)($_SESSION['emp_id'] ?? 0);
$emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));

if($emp_id <= 0 || $emp_code === ''){
  back("Missing employee session.");
}

// ==========================
// TABLE CHECK
// ==========================
$checkTbl = $conn->query("SHOW TABLES LIKE 'tbl_coe_requests'");
if(!$checkTbl || $checkTbl->num_rows === 0){
  back("COE request table is not yet created. Please contact HR/Admin.");
}

// ==========================
// INPUTS
// ==========================
$purpose = trim($_POST['purpose'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');

if($purpose === ''){
  back("Purpose is required.");
}

if(strlen($purpose) > 255){
  back("Purpose is too long.");
}

// remarks can be text, but still good to trim huge accidental paste
if(strlen($remarks) > 5000){
  back("Remarks is too long.");
}

// ==========================
// EMPLOYEE VALIDATION
// ==========================
$stmtEmp = $conn->prepare("
  SELECT emp_code, emp_first_name, emp_middle_name, emp_last_name, is_active
  FROM tbl_employee
  WHERE emp_id = ?
  LIMIT 1
");
if(!$stmtEmp){
  back("Server error: failed to load employee.");
}

$stmtEmp->bind_param("i", $emp_id);
$stmtEmp->execute();
$emp = $stmtEmp->get_result()->fetch_assoc();
$stmtEmp->close();

if(!$emp){
  back("Employee record not found.");
}

if(strcasecmp(trim((string)($emp['is_active'] ?? '')), 'Active') !== 0){
  back("Inactive employee account.");
}

$db_emp_code = (string)($emp['emp_code'] ?? '');
if($db_emp_code === '' || $db_emp_code !== $emp_code){
  back("Employee code mismatch. Please log in again.");
}

// ==========================
// PREVENT DUPLICATE PENDING
// ==========================
$stmtDup = $conn->prepare("
  SELECT coe_id
  FROM tbl_coe_requests
  WHERE emp_code = ?
    AND status = 'PENDING'
  LIMIT 1
");
if(!$stmtDup){
  back("Server error: failed to validate existing requests.");
}
$stmtDup->bind_param("s", $emp_code);
$stmtDup->execute();
$dup = $stmtDup->get_result()->fetch_assoc();
$stmtDup->close();

if($dup){
  back("You already have a pending COE request. Please wait for HR/Admin to process it.");
}

// ==========================
// OPTIONAL COLUMN SUPPORT
// ==========================
$hasRequestedAt      = hasColumn($conn, 'tbl_coe_requests', 'requested_at');
$hasApprovedBy       = hasColumn($conn, 'tbl_coe_requests', 'approved_by');
$hasApprovedAt       = hasColumn($conn, 'tbl_coe_requests', 'approved_at');
$hasTurnaroundHours  = hasColumn($conn, 'tbl_coe_requests', 'turnaround_hours');
$hasTurnaroundDays   = hasColumn($conn, 'tbl_coe_requests', 'turnaround_days');
$hasFilePath         = hasColumn($conn, 'tbl_coe_requests', 'file_path');

// ==========================
// INSERT REQUEST
// ==========================
// Minimal expected fields: emp_code, purpose, remarks, status
// We dynamically include optional columns if present.
$columns = ['emp_code', 'purpose', 'remarks', 'status'];
$values  = ['?', '?', '?', "'PENDING'"];
$params  = [$emp_code, $purpose, $remarks];
$types   = "sss";

if($hasRequestedAt){
  $columns[] = 'requested_at';
  $values[]  = 'NOW()';
}

if($hasApprovedBy){
  $columns[] = 'approved_by';
  $values[]  = 'NULL';
}
if($hasApprovedAt){
  $columns[] = 'approved_at';
  $values[]  = 'NULL';
}
if($hasTurnaroundHours){
  $columns[] = 'turnaround_hours';
  $values[]  = 'NULL';
}
if($hasTurnaroundDays){
  $columns[] = 'turnaround_days';
  $values[]  = 'NULL';
}
if($hasFilePath){
  $columns[] = 'file_path';
  $values[]  = 'NULL';
}

$sql = "
  INSERT INTO tbl_coe_requests
  (".implode(", ", $columns).")
  VALUES
  (".implode(", ", $values).")
";

$stmt = $conn->prepare($sql);
if(!$stmt){
  back("Server error: failed to prepare COE request.");
}

$stmt->bind_param($types, ...$params);

if(!$stmt->execute()){
  $err = $stmt->error ?: $conn->error;
  $stmt->close();
  back("Failed to submit COE request: ".$err);
}

$stmt->close();

$_SESSION['success'] = "COE request submitted successfully.";
header("Location: employee_coe.php");
exit();
?>