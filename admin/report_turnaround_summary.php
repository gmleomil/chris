<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function hasTable($conn, $table){
  $safe = $conn->real_escape_string($table);
  $q = $conn->query("SHOW TABLES LIKE '{$safe}'");
  return ($q && $q->num_rows > 0);
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function detectDateCol($conn, $table, $preferred = []){
  foreach($preferred as $col){
    if(hasColumn($conn, $table, $col)) return $col;
  }
  return null;
}

$date_from = trim($_GET['date_from'] ?? date('Y-m-01'));
$date_to   = trim($_GET['date_to'] ?? date('Y-m-d'));

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) $date_from = date('Y-m-01');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to))   $date_to   = date('Y-m-d');

if($date_to < $date_from){
  $tmp = $date_from;
  $date_from = $date_to;
  $date_to   = $tmp;
}

$from_dt = $date_from . ' 00:00:00';
$to_dt   = $date_to . ' 23:59:59';

$summary = [];
$details = [];

// --------------------------------------------------
// MODULE DEFINITIONS
// --------------------------------------------------
$modules = [
  [
    'key' => 'employee_updates',
    'label' => 'Employee Update Requests',
    'table' => 'tbl_employee_update_requests',
    'status_col' => 'request_status',
    'date_candidates' => ['requested_at','created_at','request_date'],
    'id_col' => 'request_id',
    'emp_code_col' => 'emp_code',
    'turnaround_hours_col' => 'turnaround_hours',
    'turnaround_days_col' => 'turnaround_days',
    'processed_candidates' => ['reviewed_at','approved_at','processed_at']
  ],
  [
    'key' => 'employee_document_requests',
    'label' => 'Employee Document Requests',
    'table' => 'tbl_employee_document_requests',
    'status_col' => 'request_status',
    'date_candidates' => ['requested_at','created_at'],
    'id_col' => 'req_id',
    'emp_code_col' => 'emp_code',
    'turnaround_hours_col' => 'turnaround_hours',
    'turnaround_days_col' => 'turnaround_days',
    'processed_candidates' => ['reviewed_at','approved_at']
  ],
  [
    'key' => 'osd_requests',
    'label' => 'Out of School Duty Requests',
    'table' => 'tbl_attendance_osd',
    'status_col' => 'status',
    'date_candidates' => ['created_at'],
    'id_col' => 'osd_id',
    'emp_code_col' => 'emp_code',
    'turnaround_hours_col' => 'turnaround_hours',
    'turnaround_days_col' => 'turnaround_days',
    'processed_candidates' => ['approved_at']
  ],
  [
    'key' => 'leave_requests',
    'label' => 'Leave Requests',
    'table' => 'tbl_leave_request',
    'status_col' => 'status',
    'date_candidates' => ['created_at'],
    'id_col' => 'leave_id',
    'emp_code_col' => 'emp_code',
    'turnaround_hours_col' => 'turnaround_hours',
    'turnaround_days_col' => 'turnaround_days',
    'processed_candidates' => ['approved_at']
  ],
  [
    'key' => 'coe_requests',
    'label' => 'COE Requests',
    'table' => 'tbl_coe_requests',
    'status_col' => 'status',
    'date_candidates' => ['requested_at','created_at'],
    'id_col' => 'coe_id',
    'emp_code_col' => 'emp_code',
    'turnaround_hours_col' => 'turnaround_hours',
    'turnaround_days_col' => 'turnaround_days',
    'processed_candidates' => ['approved_at']
  ],
];

// --------------------------------------------------
// TURNAROUND SUMMARY + DETAILS
// --------------------------------------------------
foreach($modules as $m){
  if(!hasTable($conn, $m['table'])){
    continue;
  }

  $date_col      = detectDateCol($conn, $m['table'], $m['date_candidates']);
  $processed_col = detectDateCol($conn, $m['table'], $m['processed_candidates']);

  if(
    !$date_col ||
    !hasColumn($conn, $m['table'], $m['status_col']) ||
    !hasColumn($conn, $m['table'], $m['id_col'])
  ){
    continue;
  }

  $hasEmpCode = hasColumn($conn, $m['table'], $m['emp_code_col']);
  $hasHours   = hasColumn($conn, $m['table'], $m['turnaround_hours_col']);
  $hasDays    = hasColumn($conn, $m['table'], $m['turnaround_days_col']);

  // Dynamic turnaround expressions
  if($hasHours){
    $hoursExpr = "{$m['turnaround_hours_col']}";
  } elseif($processed_col) {
    $hoursExpr = "TIMESTAMPDIFF(MINUTE, {$date_col}, {$processed_col}) / 60";
  } else {
    $hoursExpr = "NULL";
  }

  if($hasDays){
    $daysExpr = "{$m['turnaround_days_col']}";
  } elseif($processed_col) {
    $daysExpr = "TIMESTAMPDIFF(MINUTE, {$date_col}, {$processed_col}) / 1440";
  } else {
    $daysExpr = "NULL";
  }

  $sumSql = "
    SELECT
      COUNT(*) AS total_requests,
      SUM(CASE WHEN {$m['status_col']}='PENDING' THEN 1 ELSE 0 END) AS pending_count,
      SUM(CASE WHEN {$m['status_col']}='APPROVED' THEN 1 ELSE 0 END) AS approved_count,
      SUM(CASE WHEN {$m['status_col']}='REJECTED' THEN 1 ELSE 0 END) AS rejected_count,
      ROUND(AVG(
        CASE
          WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
          THEN {$hoursExpr}
          ELSE NULL
        END
      ), 2) AS avg_hours,
      ROUND(AVG(
        CASE
          WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
          THEN {$daysExpr}
          ELSE NULL
        END
      ), 2) AS avg_days,
      ROUND(MIN(
        CASE
          WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
          THEN {$hoursExpr}
          ELSE NULL
        END
      ), 2) AS min_hours,
      ROUND(MAX(
        CASE
          WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
          THEN {$hoursExpr}
          ELSE NULL
        END
      ), 2) AS max_hours
    FROM {$m['table']}
    WHERE {$date_col} BETWEEN ? AND ?
  ";

  $stmt = $conn->prepare($sumSql);
  if($stmt){
    $stmt->bind_param("ss", $from_dt, $to_dt);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $summary[] = [
      'label'     => $m['label'],
      'total'     => (int)($row['total_requests'] ?? 0),
      'pending'   => (int)($row['pending_count'] ?? 0),
      'approved'  => (int)($row['approved_count'] ?? 0),
      'rejected'  => (int)($row['rejected_count'] ?? 0),
      'avg_hours' => $row['avg_hours'],
      'avg_days'  => $row['avg_days'],
      'min_hours' => $row['min_hours'],
      'max_hours' => $row['max_hours'],
    ];
  }

  $detailSql = "
    SELECT
      {$m['id_col']} AS request_no,
      {$m['status_col']} AS status,
      {$date_col} AS requested_at
  ";

  if($processed_col){
    $detailSql .= ", {$processed_col} AS processed_at";
  } else {
    $detailSql .= ", NULL AS processed_at";
  }

  if($hasEmpCode){
    $detailSql .= ", {$m['emp_code_col']} AS emp_code";
  } else {
    $detailSql .= ", NULL AS emp_code";
  }

  if($hasHours){
    $detailSql .= ", {$m['turnaround_hours_col']} AS turnaround_hours";
  } elseif($processed_col) {
    $detailSql .= ", CASE
                      WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
                      THEN ROUND(TIMESTAMPDIFF(MINUTE, {$date_col}, {$processed_col}) / 60, 2)
                      ELSE NULL
                    END AS turnaround_hours";
  } else {
    $detailSql .= ", NULL AS turnaround_hours";
  }

  if($hasDays){
    $detailSql .= ", {$m['turnaround_days_col']} AS turnaround_days";
  } elseif($processed_col) {
    $detailSql .= ", CASE
                      WHEN {$m['status_col']} IN ('APPROVED','REJECTED') AND {$processed_col} IS NOT NULL
                      THEN ROUND(TIMESTAMPDIFF(MINUTE, {$date_col}, {$processed_col}) / 1440, 2)
                      ELSE NULL
                    END AS turnaround_days";
  } else {
    $detailSql .= ", NULL AS turnaround_days";
  }

  $detailSql .= "
    FROM {$m['table']}
    WHERE {$date_col} BETWEEN ? AND ?
    ORDER BY {$date_col} DESC
    LIMIT 300
  ";

  $stmt = $conn->prepare($detailSql);
  if($stmt){
    $stmt->bind_param("ss", $from_dt, $to_dt);
    $stmt->execute();
    $res = $stmt->get_result();

    while($r = $res->fetch_assoc()){
      $details[] = [
        'module'           => $m['label'],
        'request_no'       => $r['request_no'],
        'emp_code'         => $r['emp_code'],
        'requested_at'     => $r['requested_at'],
        'processed_at'     => $r['processed_at'],
        'status'           => $r['status'],
        'turnaround_hours' => $r['turnaround_hours'],
        'turnaround_days'  => $r['turnaround_days'],
      ];
    }
    $stmt->close();
  }
}

// --------------------------------------------------
// ATTENDANCE ACCURACY
// successful attendance = total daily attendance rows - approved corrections
// accuracy = (successful attendance / total daily attendance rows) * 100
// --------------------------------------------------
$attendance_total = 0;
$attendance_corrections_approved = 0;
$attendance_successful = 0;
$attendance_accuracy = 0;

if(hasTable($conn, 'tbl_attendance_daily')){
  $attendanceDateCol = detectDateCol($conn, 'tbl_attendance_daily', ['att_date','attendance_date','date','work_date','log_date']);

  if($attendanceDateCol){
    $stmt = $conn->prepare("
      SELECT COUNT(*) AS cnt
      FROM tbl_attendance_daily
      WHERE {$attendanceDateCol} BETWEEN ? AND ?
    ");
    if($stmt){
      $stmt->bind_param("ss", $date_from, $date_to);
      $stmt->execute();
      $attendance_total = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
      $stmt->close();
    }
  }
}

if(hasTable($conn, 'tbl_attendance_correction')){
  $corrDateCol = detectDateCol($conn, 'tbl_attendance_correction', ['att_date','attendance_date','date','created_at','request_date']);

  if($corrDateCol){
    $sql = "
      SELECT COUNT(*) AS cnt
      FROM tbl_attendance_correction
      WHERE status='APPROVED'
    ";

    if($corrDateCol === 'created_at' || $corrDateCol === 'request_date'){
      $sql .= " AND {$corrDateCol} BETWEEN ? AND ?";
      $stmt = $conn->prepare($sql);
      if($stmt){
        $stmt->bind_param("ss", $from_dt, $to_dt);
        $stmt->execute();
        $attendance_corrections_approved = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
        $stmt->close();
      }
    } else {
      $sql .= " AND {$corrDateCol} BETWEEN ? AND ?";
      $stmt = $conn->prepare($sql);
      if($stmt){
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $attendance_corrections_approved = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
        $stmt->close();
      }
    }
  }
}

if($attendance_total > 0){
  $attendance_successful = $attendance_total - $attendance_corrections_approved;
  if($attendance_successful < 0) $attendance_successful = 0;

  $attendance_accuracy = round(($attendance_successful / $attendance_total) * 100, 2);
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>HR Service Performance Report <small>Turnaround Time and Attendance Accuracy</small></h1>
    </section>

    <section class="content">

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Filters</h3>
        </div>
        <div class="box-body">
          <form method="GET" class="form-inline">
            <div class="form-group">
              <label>Date From</label>
              <input type="date" name="date_from" class="form-control" value="<?php echo h($date_from); ?>">
            </div>
            <div class="form-group" style="margin-left:10px;">
              <label>Date To</label>
              <input type="date" name="date_to" class="form-control" value="<?php echo h($date_to); ?>">
            </div>
            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load Report
            </button>
            <button type="button" class="btn btn-default" style="margin-left:6px;" onclick="window.print();">
              <i class="fa fa-print"></i> Print
            </button>
          </form>
        </div>
      </div>

      <div class="box box-success">
        <div class="box-header with-border">
          <h3 class="box-title">Turnaround Time Summary</h3>
        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Module</th>
                <th>Total</th>
                <th>Pending</th>
                <th>Approved</th>
                <th>Rejected</th>
                <th>Avg Hours</th>
                <th>Avg Days</th>
                <th>Min Hours</th>
                <th>Max Hours</th>
              </tr>
            </thead>
            <tbody>
              <?php if(empty($summary)): ?>
                <tr>
                  <td colspan="9" class="text-center text-muted">No turnaround records found.</td>
                </tr>
              <?php else: ?>
                <?php foreach($summary as $s): ?>
                  <tr>
                    <td><b><?php echo h($s['label']); ?></b></td>
                    <td><?php echo (int)$s['total']; ?></td>
                    <td><?php echo (int)$s['pending']; ?></td>
                    <td><?php echo (int)$s['approved']; ?></td>
                    <td><?php echo (int)$s['rejected']; ?></td>
                    <td><?php echo $s['avg_hours'] !== null ? number_format((float)$s['avg_hours'], 2) : '-'; ?></td>
                    <td><?php echo $s['avg_days'] !== null ? number_format((float)$s['avg_days'], 2) : '-'; ?></td>
                    <td><?php echo $s['min_hours'] !== null ? number_format((float)$s['min_hours'], 2) : '-'; ?></td>
                    <td><?php echo $s['max_hours'] !== null ? number_format((float)$s['max_hours'], 2) : '-'; ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="box box-info">
        <div class="box-header with-border">
          <h3 class="box-title">Attendance Accuracy Summary</h3>
        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered">
            <tr>
              <th style="width:300px;">Total Daily Attendance Records</th>
              <td><?php echo (int)$attendance_total; ?></td>
            </tr>
            <tr>
              <th>Approved Attendance Corrections</th>
              <td><?php echo (int)$attendance_corrections_approved; ?></td>
            </tr>
            <tr>
              <th>Successful Attendance Records</th>
              <td><b><?php echo (int)$attendance_successful; ?></b></td>
            </tr>
            <tr>
              <th>Attendance Accuracy Rate</th>
              <td><b><?php echo number_format((float)$attendance_accuracy, 2); ?>%</b></td>
            </tr>
          </table>

          <p class="text-muted" style="margin-top:10px;">
            Attendance Accuracy (%) = ((Total Daily Attendance Records - Approved Attendance Corrections) / Total Daily Attendance Records) × 100
          </p>
        </div>
      </div>

      <div class="box box-warning">
        <div class="box-header with-border">
          <h3 class="box-title">Detailed Turnaround Records</h3>
        </div>
        <div class="box-body table-responsive">
          <table id="detailTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Module</th>
                <th>Request No.</th>
                <th>Employee Code</th>
                <th>Date Requested</th>
                <th>Date Processed</th>
                <th>Status</th>
                <th>Hours</th>
                <th>Days</th>
              </tr>
            </thead>
            <tbody>
              <?php if(empty($details)): ?>
                <tr>
                  <td colspan="8" class="text-center text-muted">No detailed records found.</td>
                </tr>
              <?php else: ?>
                <?php foreach($details as $d): ?>
                  <tr>
                    <td><?php echo h($d['module']); ?></td>
                    <td><?php echo h($d['request_no']); ?></td>
                    <td><?php echo h($d['emp_code'] ?? '-'); ?></td>
                    <td><?php echo h($d['requested_at'] ?? '-'); ?></td>
                    <td><?php echo h($d['processed_at'] ?? '-'); ?></td>
                    <td><?php echo h($d['status'] ?? '-'); ?></td>
                    <td><?php echo $d['turnaround_hours'] !== null ? number_format((float)$d['turnaround_hours'], 2) : '-'; ?></td>
                    <td><?php echo $d['turnaround_days'] !== null ? number_format((float)$d['turnaround_days'], 2) : '-'; ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  if($.fn.DataTable){
    $('#detailTable').DataTable({
      pageLength: 25,
      order: [[3, 'desc']]
    });
  }
});
</script>

</body>
</html>