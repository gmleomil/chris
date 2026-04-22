<?php include 'includes/session.php'; ?>
<?php
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));
if($emp_code === ''){
  $_SESSION['error'] = "Missing employee code session.";
  header("Location: employee_dashboard.php");
  exit();
}

// month/year filter
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
if($month < 1 || $month > 12) $month = (int)date('n');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$date_from = sprintf('%04d-%02d-01', $year, $month);
$date_to   = date('Y-m-d', strtotime($date_from.' +1 month')); // exclusive upper bound
$today     = date('Y-m-d');

// Cap end date so we don't show future dates in the table
$effective_to = $date_to;
$tomorrow = date('Y-m-d', strtotime($today.' +1 day'));
if ($date_from <= $today && $date_to > $tomorrow) {
  $effective_to = $tomorrow; // exclusive
}

// -------- Summary: Absences + Late + Approved Leave --------
$summary = [
  'late_minutes' => 0,
  'absent_days' => 0,
  'approved_leave_days' => 0
];

// Attendance summary (only up to today; do NOT count rest days/holidays/leaves as absent)
$stmtS = $conn->prepare("
  SELECT
    COALESCE(SUM(late_minutes),0) AS late_minutes,
    SUM(CASE WHEN UPPER(status) = 'ABSENT' THEN 1 ELSE 0 END) AS absent_days
  FROM tbl_attendance_daily
  WHERE emp_code = ?
    AND att_date >= ?
    AND att_date < ?
    AND att_date <= CURDATE()
    AND UPPER(status) NOT IN ('REST DAY','RESTDAY','HOLIDAY','LEAVE')
");
if($stmtS){
  $stmtS->bind_param("sss", $emp_code, $date_from, $date_to);
  $stmtS->execute();
  $row = $stmtS->get_result()->fetch_assoc();
  if($row){
    $summary['late_minutes'] = (int)$row['late_minutes'];
    $summary['absent_days']  = (float)$row['absent_days'];
  }
  $stmtS->close();
}

// Approved leave days overlapping the selected month (from leave module)
$stmtL = $conn->prepare("
  SELECT COALESCE(SUM(total_days),0) AS approved_leave_days
  FROM tbl_leave_request
  WHERE emp_code = ?
    AND status = 'APPROVED'
    AND date_from < ?
    AND date_to >= ?
");
if($stmtL){
  $stmtL->bind_param("sss", $emp_code, $date_to, $date_from);
  $stmtL->execute();
  $row = $stmtL->get_result()->fetch_assoc();
  if($row){
    $summary['approved_leave_days'] = (float)$row['approved_leave_days'];
  }
  $stmtL->close();
}

// -------- Fetch attendance rows (hide future dates) --------
$rows = [];
$stmt = $conn->prepare("
  SELECT
    att_id, emp_code, att_date,
    sched_in, sched_out,
    time_in, time_out,
    late_minutes, undertime_minutes, overtime_minutes, work_minutes,
    leave_days, present_days,
    status, remarks, is_locked
  FROM tbl_attendance_daily
  WHERE emp_code = ?
    AND att_date >= ?
    AND att_date < ?
    AND att_date <= CURDATE()
  ORDER BY att_date DESC
");
if(!$stmt){
  $_SESSION['error'] = "Server error: failed to load attendance.";
  header("Location: employee_dashboard.php");
  exit();
}
$stmt->bind_param("sss", $emp_code, $date_from, $effective_to);
$stmt->execute();
$res = $stmt->get_result();
while($res && ($r = $res->fetch_assoc())) $rows[] = $r;
$stmt->close();

// helpers
function minsToHM($mins){
  $mins = (int)$mins;
  if($mins <= 0) return "0h 0m";
  $h = intdiv($mins, 60);
  $m = $mins % 60;
  return "{$h}h {$m}m";
}
function statusLabel($s){
  $s = strtoupper(trim((string)$s));
  if($s === 'PRESENT') return ['PRESENT','label-success'];
  if($s === 'ABSENT') return ['ABSENT','label-danger'];
  if($s === 'LEAVE') return ['LEAVE','label-info'];
  if($s === 'HOLIDAY') return ['HOLIDAY','label-primary'];
  if($s === 'RESTDAY' || $s === 'REST DAY') return ['REST DAY','label-default'];
  return [$s ?: '—','label-default'];
}

$monthName = date('F', strtotime($date_from));
$range_end_display = date('Y-m-d', strtotime($effective_to.' -1 day'));
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>My Attendance</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">Attendance</li>
        </ol>
      </section>

      <section class="content">
        <?php
          if(isset($_SESSION['error'])){ echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>"; unset($_SESSION['error']); }
          if(isset($_SESSION['success'])){ echo "<div class='alert alert-success'>".$_SESSION['success']."</div>"; unset($_SESSION['success']); }
        ?>

        <!-- Filter + simple summary -->
        <div class="box">
          <div class="box-header with-border">
            <h3 class="box-title"><?php echo h($monthName.' '.$year); ?> Attendance</h3>
            <div class="box-tools pull-right">
              <form method="GET" class="form-inline" style="display:flex; gap:8px; align-items:center;">
                <label style="margin:0;">Month</label>
                <select name="month" class="form-control input-sm">
                  <?php for($m=1;$m<=12;$m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo ($m===$month?'selected':''); ?>>
                      <?php echo date('F', mktime(0,0,0,$m,1)); ?>
                    </option>
                  <?php endfor; ?>
                </select>
                <label style="margin:0;">Year</label>
                <input type="number" name="year" class="form-control input-sm" style="width:110px;"
                       value="<?php echo (int)$year; ?>" min="2000" max="2100">
                <button class="btn btn-sm btn-primary" type="submit">Go</button>
              </form>
            </div>
          </div>

          <div class="box-body">
            <div class="row">
              <div class="col-sm-4">
                <p style="margin:0;">
                  <b>Absences:</b> <?php echo h($summary['absent_days']); ?> day(s)
                </p>
              </div>
              <div class="col-sm-4">
                <p style="margin:0;">
                  <b>Late:</b> <?php echo (int)$summary['late_minutes']; ?> minute(s)
                </p>
              </div>
              <div class="col-sm-4">
                <p style="margin:0;">
                  <b>Approved Leave:</b> <?php echo h($summary['approved_leave_days']); ?> day(s)
                </p>
              </div>
            </div>
            <hr style="margin:10px 0;">
            <small class="text-muted">
              Range: <b><?php echo h($date_from); ?></b> to <b><?php echo h($range_end_display); ?></b>
              <?php if($effective_to !== $date_to): ?>
                (up to today)
              <?php endif; ?>
            </small>
          </div>
        </div>

        <!-- Attendance table -->
        <div class="box">
          <div class="box-header with-border">
            <h3 class="box-title">Daily Attendance</h3>
          </div>

          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:110px;">Date</th>
                  <th>Schedule</th>
                  <th>Time In</th>
                  <th>Time Out</th>
                  <th style="width:80px;">Late</th>
                  <th style="width:90px;">UT</th>
                  <th style="width:90px;">OT</th>
                  <th style="width:110px;">Work</th>
                  <th style="width:110px;">Status</th>
                  <th>Remarks</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr><td colspan="10" class="text-center text-muted">No attendance records found for this range.</td></tr>
                <?php else: ?>
                  <?php foreach($rows as $r): ?>
                    <?php
                      [$st,$cls] = statusLabel($r['status'] ?? '');
                      $sched = h($r['sched_in'])." - ".h($r['sched_out']);
                      $tin = $r['time_in'] ? date('Y-m-d h:i A', strtotime($r['time_in'])) : '';
                      $tout = $r['time_out'] ? date('Y-m-d h:i A', strtotime($r['time_out'])) : '';
                    ?>
                    <tr>
                      <td><?php echo h($r['att_date']); ?></td>
                      <td><?php echo $sched; ?></td>
                      <td><?php echo h($tin); ?></td>
                      <td><?php echo h($tout); ?></td>
                      <td><?php echo (int)$r['late_minutes']; ?>m</td>
                      <td><?php echo (int)$r['undertime_minutes']; ?>m</td>
                      <td><?php echo (int)$r['overtime_minutes']; ?>m</td>
                      <td><?php echo h(minsToHM($r['work_minutes'])); ?></td>
                      <td><span class="label <?php echo $cls; ?>"><?php echo h($st); ?></span></td>
                      <td><?php echo h($r['remarks'] ?? ''); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>