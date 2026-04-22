<?php
include 'includes/session.php';
//include 'checkaccount.php';

// =========================================================
// SOA-BASED BALANCE COMPUTATION (same logic as soa.php)
// - Uses view: student_assessment_total
// - Old accounts: SUM(Total Balance) for all periods except current
// - Installment rule:
//    * Require DP=2000. If DP<2000, remaining goes to PRELIM due.
//    * Then split equally into 4 parts
//    * THEN deduct/allocate payments (excluding DP) to dues in order:
//        Prelim -> Midterm -> Semifinal -> Final
// =========================================================
function fetchRowOrDefaults($conn, $sql, $defaults = [])
{
  $res = $conn->query($sql);
  if (!$res) return $defaults;
  $row = $res->fetch_assoc();
  if (!$row) return $defaults;
  return array_merge($defaults, $row);
}
function n($v)
{
  return is_numeric($v) ? (float)$v : 0.0;
}

function computeSoaBalances($conn, $stuid, $periodid)
{
  $periodid = (int)$periodid;

  // Current period SOA from view
  $soa = fetchRowOrDefaults(
    $conn,
    "SELECT
        (`Total Paid` + `Down Payment`) AS paid_total,
        `Down Payment`                 AS down_payment,
        `Total Balance`                AS total_balance,
        `Discount`                     AS discount
     FROM student_assessment_total
     WHERE spab_stud_id = '" . $conn->real_escape_string($stuid) . "'
       AND spab_period_id = $periodid
     LIMIT 1",
    [
      'paid_total' => 0,
      'down_payment' => 0,
      'total_balance' => 0,
      'discount' => 0
    ]
  );

  // Old accounts = sum Total Balance excluding current period (from same view)
  $oldRow = fetchRowOrDefaults(
    $conn,
    "SELECT COALESCE(SUM(`Total Balance`),0) AS old_accounts
     FROM student_assessment_total
     WHERE spab_stud_id = '" . $conn->real_escape_string($stuid) . "'
       AND spab_period_id <> $periodid",
    ['old_accounts' => 0]
  );

  $oldacc = n($oldRow['old_accounts']);
  $downpay = n($soa['down_payment']);
  $paid_total = n($soa['paid_total']);
  $totalpaid = max(0, $paid_total - $downpay); // payments excluding DP
  $currentPeriodBalance = n($soa['total_balance']);

  // Current balance includes old accounts + current period balance
  $currentbal = $oldacc + $currentPeriodBalance;
  if ($currentbal < 0) $currentbal = 0;

  // -------------------------
  // INSTALLMENT PLAN (before payments) then deduct payments
  // -------------------------
  $requiredDown = 2000.00;
  $remainingDown = max(0, $requiredDown - $downpay);

  // Build plan BEFORE payments: add back payments excluding DP
  $totalDueBeforePayments = $currentbal + $totalpaid;
  if ($totalDueBeforePayments < 0) $totalDueBeforePayments = 0;

  // remainingDown goes to prelim, rest split equally
  $balanceForEqualSplit = max(0, $totalDueBeforePayments - $remainingDown);
  $equal = round($balanceForEqualSplit / 4, 2);

  $target_prelim    = round($equal + $remainingDown, 2);
  $target_midterm   = $equal;
  $target_semifinal = $equal;
  $target_final     = $equal;

  // Rounding fix so targets total exactly totalDueBeforePayments
  $sumTargets = $target_prelim + $target_midterm + $target_semifinal + $target_final;
  $diff = round($totalDueBeforePayments - $sumTargets, 2);
  $target_final = round($target_final + $diff, 2);

  // Apply payments sequentially
  $pay = $totalpaid;

  // Prelim
  if ($pay >= $target_prelim) { $pay -= $target_prelim; $bal_prelim = 0; }
  else { $bal_prelim = max(0, $target_prelim - $pay); $pay = 0; }

  // Midterm
  if ($pay >= $target_midterm) { $pay -= $target_midterm; $bal_midterm = 0; }
  else { $bal_midterm = max(0, $target_midterm - $pay); $pay = 0; }

  // Semifinal
  if ($pay >= $target_semifinal) { $pay -= $target_semifinal; $bal_semifinal = 0; }
  else { $bal_semifinal = max(0, $target_semifinal - $pay); $pay = 0; }

  // Final
  if ($pay >= $target_final) { $pay -= $target_final; $bal_final = 0; }
  else { $bal_final = max(0, $target_final - $pay); $pay = 0; }

  return [
    'oldacc' => $oldacc,
    'currentbal' => $currentbal,
    'downpay' => $downpay,
    'totalpaid' => $totalpaid,
    'due_prelim' => $bal_prelim,
    'due_midterm' => $bal_midterm,
    'due_semifinal' => $bal_semifinal,
    'due_final' => $bal_final,
  ];
}

// =========================================================
// Fetch the current active exam division
// =========================================================
$sqlDiv = "SELECT * FROM tbl_period_div WHERE status = 1 ORDER BY id DESC LIMIT 1";
$qDiv = $conn->query($sqlDiv);
$divRow = $qDiv ? $qDiv->fetch_assoc() : null;

$currentdiv = $divRow ? (int)$divRow['id'] : 1;
$examstart  = $divRow['exam_start'] ?? null;
$examend    = $divRow['exam_end'] ?? null;

// =========================================================
// Get current academic period (Active)
// =========================================================
$periodsql = "SELECT period_id, CONCAT(period_name,' - ',period_semester) AS period
             FROM tbl_period
             WHERE period_status = 'Active'
             LIMIT 1";
$periodquery = $conn->query($periodsql);
$periodrow = $periodquery ? $periodquery->fetch_assoc() : null;

$periodid = $periodrow ? (int)$periodrow['period_id'] : 0;

// If you rely on enrollment-based period instead of "Active", you can swap this.
// But since your old code uses Active, we keep it consistent.

// =========================================================
// MAIN CHECK
// =========================================================
if (!isset($_POST['check'])) {
  $_SESSION['error'] = 'Invalid request.';
  header('location: permitopen.php');
  exit();
}

$exam_id  = isset($_POST['exam_id']) ? (int)$_POST['exam_id'] : 0;
$ornumber = trim($_POST['ornumber'] ?? '');

// Basic sanity
if ($exam_id <= 0 || $periodid <= 0) {
  $_SESSION['error'] = 'Invalid exam or academic period.';
  header('location: permitopen.php');
  exit();
}

// Student id from session (same variable name used in your file)
$stuid = $student['s_id_no'] ?? '';
if ($stuid === '') {
  $_SESSION['error'] = 'Student session invalid.';
  header('location: permitopen.php');
  exit();
}

// Scholarship list (your existing ids)
$scholar = [2,3,5,6,7,8,11,12,13,14,16,18,19,20,21,22,23,24,25,28,29,30,31,32,33,34,35,36,37,38,39,42,43,44];

// Fetch student's data
$sqlStud = "SELECT s_id_no, s_scholarship, promi_status
            FROM tbl_student
            WHERE s_id_no = '" . $conn->real_escape_string($stuid) . "'
            LIMIT 1";
$qStud = $conn->query($sqlStud);
$data = $qStud ? $qStud->fetch_assoc() : null;

if (!$data) {
  $_SESSION['error'] = 'Student record not found.';
  header('location: permitopen.php');
  exit();
}

$scholarship = (int)($data['s_scholarship'] ?? 0);
$promi_status = (int)($data['promi_status'] ?? 0);

// Compute SOA-based balances (this is the important part)
$soaBal = computeSoaBalances($conn, $stuid, $periodid);

$currentbal = $soaBal['currentbal'];
$balance_prelim = $soaBal['due_prelim'];
$balance_midterm = $soaBal['due_midterm'];
$balance_semifinal = $soaBal['due_semifinal'];
$balance_final = $soaBal['due_final'];

// Determine due for the CURRENT exam division
switch ($currentdiv) {
  case 1: $dueForDiv = $balance_prelim; break;   // Prelim
  case 2: $dueForDiv = $balance_midterm; break;  // Midterm
  case 3: $dueForDiv = $balance_semifinal; break;// Semifinal
  case 4: $dueForDiv = $balance_final; break;    // Final
  default: $dueForDiv = $balance_prelim; break;
}

// =========================================================
// PERMIT GENERATION (same flow as your original, but SOA-based)
// =========================================================

// Helper to insert permit + set eval_id then redirect
function generatePermitAndRedirect($conn, $stuid, $exam_id, $periodid)
{
  $stuidEsc = $conn->real_escape_string($stuid);

  $sqls = "SELECT permit_no FROM tbl_permit WHERE div_id = $exam_id ORDER BY permit_no DESC LIMIT 1";
  $querys = $conn->query($sqls);
  $students = $querys ? $querys->fetch_assoc() : null;

  $permitno = ($students && isset($students['permit_no'])) ? ((int)$students['permit_no'] + 1) : 1;

  $sqlIns = "INSERT INTO tbl_permit(student_id, permit_no, div_id, period_id)
             VALUES ('$stuidEsc', $permitno, $exam_id, $periodid)";
  $conn->query($sqlIns);

  $sqlUpd = "UPDATE tbl_student SET eval_id = 1 WHERE s_id_no = '$stuidEsc'";
  $conn->query($sqlUpd);

  header('location: permit.php?did=' . $exam_id);
  exit();
}

// RULE 1: If overall current balance is basically cleared
if ($currentbal <= 1) {
  generatePermitAndRedirect($conn, $stuid, $exam_id, $periodid);
}

// RULE 2: Promo students allowed regardless
if ($promi_status === 1) {
  generatePermitAndRedirect($conn, $stuid, $exam_id, $periodid);
}

// RULE 3: Scholarship students: allow if their DUE for the current division is <= 900
if (in_array($scholarship, $scholar, true)) {
  if ($dueForDiv <= 900) {
    generatePermitAndRedirect($conn, $stuid, $exam_id, $periodid);
  }

  $_SESSION['error'] = 'Insufficient payment for this exam period. Amount due: ₱' . number_format($dueForDiv, 2);
  header('location: permitopen.php');
  exit();
}

// RULE 4: Non-scholar: require due for division to be 0 (or near 0)
// (This is the main “paid this exam installment” check)
if ($dueForDiv <= 1) {
  generatePermitAndRedirect($conn, $stuid, $exam_id, $periodid);
}

// If you still want to validate OR number against some table, add it here.
// For now, we keep behavior: fail if due not satisfied.
$_SESSION['error'] = 'Insufficient payment for this exam period. Amount due: ₱' . number_format($dueForDiv, 2);
header('location: permitopen.php');
exit();
?>
