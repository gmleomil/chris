<?php
include 'includes/session.php';
include 'includes/audit_log.php';

date_default_timezone_set('Asia/Manila');

if (!function_exists('back')) {
  function back($msg, $type='error'){
    $_SESSION[$type] = $msg;
    header("Location: attendance_corrections.php");
    exit;
  }
}

if (!function_exists('isValidDate')) {
  function isValidDate($d){
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
  }
}

if (!function_exists('empNameByCode')) {
  function empNameByCode($conn, $emp_code){
    $name = '';
    $stmt = $conn->prepare("
      SELECT emp_first_name, emp_middle_name, emp_last_name
      FROM tbl_employee
      WHERE emp_code = ?
      LIMIT 1
    ");
    if(!$stmt) return $name;

    $stmt->bind_param("s", $emp_code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if(!$row) return $name;

    $name = trim(
      ($row['emp_last_name'] ?? '') . ', ' .
      ($row['emp_first_name'] ?? '') .
      (($row['emp_middle_name'] ?? '') !== '' ? ' '.substr($row['emp_middle_name'], 0, 1).'.' : '')
    );

    return trim($name, ' ,');
  }
}

if (!function_exists('recomputeDailyFor')) {
  function recomputeDailyFor($conn, $emp_code, $att_date){
    // only Active employees
    $stmt = $conn->prepare("
      SELECT 1
      FROM tbl_employee
      WHERE emp_code = ?
        AND is_active = 'Active'
      LIMIT 1
    ");
    $stmt->bind_param("s", $emp_code);
    $stmt->execute();
    $ok = $stmt->get_result()->fetch_row();
    $stmt->close();

    if(!$ok) return;

    // Upsert time_in/time_out from RAW (ignore voided)
    $sqlA = "
      INSERT INTO tbl_attendance_daily (emp_code, att_date, time_in, time_out, computed_at)
      SELECT
        r.emp_code,
        DATE(r.punch_time) AS att_date,
        MIN(r.punch_time) AS time_in,
        MAX(r.punch_time) AS time_out,
        NOW()
      FROM tbl_attendance_raw r
      WHERE r.emp_code = ?
        AND DATE(r.punch_time) = ?
        AND r.is_voided = 0
      GROUP BY r.emp_code, DATE(r.punch_time)
      ON DUPLICATE KEY UPDATE
        time_in = VALUES(time_in),
        time_out = VALUES(time_out),
        computed_at = VALUES(computed_at)
    ";
    $stmtA = $conn->prepare($sqlA);
    $stmtA->bind_param("ss", $emp_code, $att_date);
    $stmtA->execute();
    $stmtA->close();

    // Update metrics
    $sqlB = "
      UPDATE tbl_attendance_daily d
      JOIN tbl_employee e ON e.emp_code = d.emp_code
      SET
        d.late_minutes = GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_in), d.time_in)),
        d.undertime_minutes = GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_out, CONCAT(d.att_date,' ',d.sched_out))),
        d.overtime_minutes = GREATEST(0, TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ',d.sched_out), d.time_out)),
        d.work_minutes = GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_in, d.time_out)),
        d.computed_at = NOW()
      WHERE d.emp_code = ?
        AND d.att_date = ?
        AND e.is_active = 'Active'
        AND d.is_locked = 0
        AND d.time_in IS NOT NULL
        AND d.time_out IS NOT NULL
    ";
    $stmtB = $conn->prepare($sqlB);
    $stmtB->bind_param("ss", $emp_code, $att_date);
    $stmtB->execute();
    $stmtB->close();
  }
}

if (!function_exists('insertManualPunch')) {
  function insertManualPunch($conn, $emp_code, $dt, $punch_type, $corr_id){
    if(!$dt) return;

    // avoid duplicates
    $stmtX = $conn->prepare("
      SELECT raw_id
      FROM tbl_attendance_raw
      WHERE emp_code = ?
        AND punch_time = ?
        AND is_voided = 0
      LIMIT 1
    ");
    $stmtX->bind_param("ss", $emp_code, $dt);
    $stmtX->execute();
    $exists = $stmtX->get_result()->fetch_assoc();
    $stmtX->close();

    if($exists) return;

    $payload = json_encode([
      'corr_id' => (int)$corr_id,
      'note'    => 'Manual punch from correction approval'
    ], JSON_UNESCAPED_SLASHES);

    $device_id   = null;
    $verify_mode = null;
    $work_code   = null;
    $source      = 'MANUAL';

    $sql = "
      INSERT INTO tbl_attendance_raw
        (device_id, emp_code, punch_time, punch_type, verify_mode, work_code, source, payload)
      VALUES
        (?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssss", $device_id, $emp_code, $dt, $punch_type, $verify_mode, $work_code, $source, $payload);
    $stmt->execute();
    $stmt->close();
  }
}

// -------------------------
// Main controller
// -------------------------
$action = $_POST['action'] ?? '';
$ua_id = (int)($_SESSION['admin'] ?? 0);

if($ua_id <= 0){
  back("Invalid session.");
}

if($action === 'create'){
  $emp_code = trim($_POST['emp_code'] ?? '');
  $att_date = trim($_POST['att_date'] ?? '');
  $reason   = trim($_POST['reason'] ?? '');

  $tin  = trim($_POST['requested_time_in'] ?? '');
  $tout = trim($_POST['requested_time_out'] ?? '');

  // datetime-local comes as YYYY-MM-DDTHH:MM
  $tin  = $tin  ? str_replace('T', ' ', $tin).":00" : null;
  $tout = $tout ? str_replace('T', ' ', $tout).":00" : null;

  if($emp_code === '' || !isValidDate($att_date) || $reason === ''){
    back("Please complete Employee, Attendance Date, and Reason.");
  }

  // must exist + Active
  $stmt = $conn->prepare("
    SELECT 1
    FROM tbl_employee
    WHERE emp_code = ?
      AND is_active = 'Active'
    LIMIT 1
  ");
  $stmt->bind_param("s", $emp_code);
  $stmt->execute();
  $ok = $stmt->get_result()->fetch_row();
  $stmt->close();

  if(!$ok){
    back("Employee not found or not Active.");
  }

  $stmt = $conn->prepare("
    INSERT INTO tbl_attendance_correction
      (emp_code, att_date, requested_time_in, requested_time_out, reason, status, requested_by)
    VALUES
      (?, ?, ?, ?, ?, 'PENDING', ?)
  ");
  $stmt->bind_param("sssssi", $emp_code, $att_date, $tin, $tout, $reason, $ua_id);

  if(!$stmt->execute()){
    $stmt->close();
    back("Failed to create correction: ".$conn->error);
  }

  $corr_id_new = $conn->insert_id;
  $stmt->close();

  // audit log
  $empName = empNameByCode($conn, $emp_code);
  $desc = "Created attendance correction (corr_id={$corr_id_new}) for emp_code={$emp_code}";
  if($empName !== '') $desc .= " ({$empName})";
  $desc .= " | Date: {$att_date}";
  if($tin)  $desc .= " | Req In: {$tin}";
  if($tout) $desc .= " | Req Out: {$tout}";
  $desc .= " | Reason: ".substr($reason, 0, 200);

  auditLog($conn, 'ATTENDANCE_CORRECTIONS', 'CREATE', (string)$corr_id_new, $desc);

  back("Correction request submitted.", "success");
}

// Approve / Reject require corr_id
$corr_id = isset($_POST['corr_id']) ? (int)$_POST['corr_id'] : 0;
if($corr_id <= 0){
  back("Missing correction id.");
}

$stmt = $conn->prepare("
  SELECT *
  FROM tbl_attendance_correction
  WHERE corr_id = ?
  LIMIT 1
");
$stmt->bind_param("i", $corr_id);
$stmt->execute();
$corr = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$corr){
  back("Correction not found.");
}

if($corr['status'] !== 'PENDING'){
  back("This correction is already {$corr['status']}.");
}

if($action === 'reject'){
  $stmt = $conn->prepare("
    UPDATE tbl_attendance_correction
    SET status='REJECTED', approved_by=?, approved_at=NOW()
    WHERE corr_id=?
  ");
  $stmt->bind_param("ii", $ua_id, $corr_id);
  $stmt->execute();
  $stmt->close();

  // audit log
  $empName = empNameByCode($conn, $corr['emp_code']);
  $desc = "Rejected attendance correction (corr_id={$corr_id}) for emp_code={$corr['emp_code']}";
  if($empName !== '') $desc .= " ({$empName})";
  $desc .= " | Date: {$corr['att_date']}";

  auditLog($conn, 'ATTENDANCE_CORRECTIONS', 'REJECT', (string)$corr_id, $desc);

  back("Correction rejected.", "success");
}

if($action === 'approve'){
  $emp_code = $corr['emp_code'];
  $att_date = $corr['att_date'];
  $req_in   = $corr['requested_time_in'];
  $req_out  = $corr['requested_time_out'];

  // optional voiding
  $void_existing = isset($_POST['void_existing']) ? 1 : 0;
  $void_reason = trim($_POST['void_reason'] ?? '');
  if($void_existing && $void_reason === ''){
    $void_reason = "Voided due to approved correction";
  }

  // approve first
  $stmt = $conn->prepare("
    UPDATE tbl_attendance_correction
    SET status='APPROVED', approved_by=?, approved_at=NOW()
    WHERE corr_id=?
  ");
  $stmt->bind_param("ii", $ua_id, $corr_id);
  $stmt->execute();
  $stmt->close();

  // Void existing punches for that date (optional)
  if($void_existing){
    $stmtV = $conn->prepare("
      UPDATE tbl_attendance_raw
      SET is_voided=1, void_reason=?, voided_by=?, voided_at=NOW()
      WHERE emp_code=?
        AND DATE(punch_time)=?
        AND is_voided=0
        AND source <> 'MANUAL'
    ");
    $stmtV->bind_param("siss", $void_reason, $ua_id, $emp_code, $att_date);
    $stmtV->execute();
    $stmtV->close();
  }

  // Insert manual punches
  if($req_in)  insertManualPunch($conn, $emp_code, $req_in,  'MANUAL_IN',  $corr_id);
  if($req_out) insertManualPunch($conn, $emp_code, $req_out, 'MANUAL_OUT', $corr_id);

  // Recompute DAILY
  recomputeDailyFor($conn, $emp_code, $att_date);

  // audit log
  $empName = empNameByCode($conn, $emp_code);
  $desc = "Approved attendance correction (corr_id={$corr_id}) for emp_code={$emp_code}";
  if($empName !== '') $desc .= " ({$empName})";
  $desc .= " | Date: {$att_date}";
  if($req_in)  $desc .= " | Applied In: {$req_in}";
  if($req_out) $desc .= " | Applied Out: {$req_out}";
  if($void_existing) $desc .= " | Voided existing punches (Reason: ".substr($void_reason, 0, 120).")";
  $desc .= " | Daily attendance recomputed";

  auditLog($conn, 'ATTENDANCE_CORRECTIONS', 'APPROVE', (string)$corr_id, $desc);

  back("Correction approved and applied. Daily attendance recomputed.", "success");
}

back("Unknown action.");