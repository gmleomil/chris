<?php
// hris/admin/attendance_compute.php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to   = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-t');

// basic validation
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) $date_from = date('Y-m-01');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to))   $date_to   = date('Y-m-t');

if(isset($_POST['compute'])){

  // Step A: Insert/Update daily first/last punch (ACTIVE employees only)
  $sqlA = "
    INSERT INTO tbl_attendance_daily (emp_code, att_date, time_in, time_out, computed_at)
    SELECT
      r.emp_code,
      DATE(r.punch_time) AS att_date,
      MIN(r.punch_time) AS time_in,
      MAX(r.punch_time) AS time_out,
      NOW() AS computed_at
    FROM tbl_attendance_raw r
    JOIN tbl_employee e ON e.emp_code = r.emp_code
    WHERE e.is_active = 'Active'
      AND r.punch_time >= CONCAT(?, ' 00:00:00')
      AND r.punch_time <= CONCAT(?, ' 23:59:59')
    GROUP BY r.emp_code, DATE(r.punch_time)
    ON DUPLICATE KEY UPDATE
      time_in = VALUES(time_in),
      time_out = VALUES(time_out),
      computed_at = VALUES(computed_at)
  ";

  $stmtA = $conn->prepare($sqlA);
  if(!$stmtA){
    $_SESSION['error'] = "Prepare failed (Step A): ".$conn->error;
    header("Location: attendance_compute.php?date_from=".urlencode($date_from)."&date_to=".urlencode($date_to));
    exit();
  }
  $stmtA->bind_param("ss", $date_from, $date_to);
  $stmtA->execute();
  $affectedA = $stmtA->affected_rows;
  $stmtA->close();

  // Step B: Compute late/undertime/overtime/work_minutes (ACTIVE employees only)
  $sqlB = "
    UPDATE tbl_attendance_daily d
    JOIN tbl_employee e ON e.emp_code = d.emp_code
    SET
      d.late_minutes = GREATEST(
        0,
        TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ', d.sched_in), d.time_in)
      ),
      d.undertime_minutes = GREATEST(
        0,
        TIMESTAMPDIFF(MINUTE, d.time_out, CONCAT(d.att_date,' ', d.sched_out))
      ),
      d.overtime_minutes = GREATEST(
        0,
        TIMESTAMPDIFF(MINUTE, CONCAT(d.att_date,' ', d.sched_out), d.time_out)
      ),
      d.work_minutes = GREATEST(0, TIMESTAMPDIFF(MINUTE, d.time_in, d.time_out)),
      d.computed_at = NOW()
    WHERE e.is_active = 'Active'
      AND d.att_date >= ?
      AND d.att_date <= ?
      AND d.is_locked = 0
      AND d.time_in IS NOT NULL
      AND d.time_out IS NOT NULL
  ";

  $stmtB = $conn->prepare($sqlB);
  if(!$stmtB){
    $_SESSION['error'] = "Prepare failed (Step B): ".$conn->error;
    header("Location: attendance_compute.php?date_from=".urlencode($date_from)."&date_to=".urlencode($date_to));
    exit();
  }
  $stmtB->bind_param("ss", $date_from, $date_to);
  $stmtB->execute();
  $affectedB = $stmtB->affected_rows;
  $stmtB->close();

  $_SESSION['success'] = "Attendance computed for ACTIVE employees only. Rows affected (insert/update): {$affectedA}. Metrics updated: {$affectedB}.";
  header("Location: attendance_compute.php?date_from=".urlencode($date_from)."&date_to=".urlencode($date_to));
  exit();
}

// Preview list (ACTIVE employees only)
$rows = [];
$sqlList = "
  SELECT d.*, CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name
  FROM tbl_attendance_daily d
  JOIN tbl_employee e ON e.emp_code = d.emp_code
  WHERE e.is_active = 'Active'
    AND d.att_date >= ?
    AND d.att_date <= ?
  ORDER BY d.att_date DESC, emp_name ASC
  LIMIT 200
";
$stmtL = $conn->prepare($sqlList);
$stmtL->bind_param("ss", $date_from, $date_to);
$stmtL->execute();
$res = $stmtL->get_result();
while($r = $res->fetch_assoc()){ $rows[] = $r; }
$stmtL->close();
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Compute Daily</small></h1>
    </section>

    <section class="content">

      <!-- Inline alerts (no includes/alert.php dependency) -->
      <?php
      if(isset($_SESSION['error'])){
        echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
        unset($_SESSION['error']);
      }
      if(isset($_SESSION['success'])){
        echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
        unset($_SESSION['success']);
      }
      ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Compute attendance from RAW logs (ACTIVE employees only)</h3>
        </div>
        <div class="box-body">
          <form method="get" class="form-inline" style="margin-bottom:10px;">
            <label>Date From</label>
            <input type="date" class="form-control" name="date_from" value="<?php echo h($date_from); ?>">
            <label style="margin-left:10px;">Date To</label>
            <input type="date" class="form-control" name="date_to" value="<?php echo h($date_to); ?>">
            <button type="submit" class="btn btn-default" style="margin-left:10px;">Load</button>
          </form>

          <form method="post">
            <button type="submit" name="compute" class="btn btn-primary">
              <i class="fa fa-calculator"></i> Compute Attendance (<?php echo h($date_from); ?> to <?php echo h($date_to); ?>)
            </button>
          </form>

          <p class="help-block" style="margin-top:10px;">
            Rules: Time IN = first punch of the day, Time OUT = last punch of the day.
            Schedule basis: 08:30 AM to 05:00 PM. No lunch/break deduction.
          </p>
        </div>
      </div>

      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Preview (latest 200 rows)</h3>
        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Date</th>
                <th>Emp Code</th>
                <th>Name</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Late (min)</th>
                <th>Undertime (min)</th>
                <th>Overtime (min)</th>
                <th>Work (min)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo h($r['att_date']); ?></td>
                <td><?php echo h($r['emp_code']); ?></td>
                <td><?php echo h($r['emp_name'] ?? ''); ?></td>
                <td><?php echo h($r['time_in']); ?></td>
                <td><?php echo h($r['time_out']); ?></td>
                <td><?php echo (int)$r['late_minutes']; ?></td>
                <td><?php echo (int)$r['undertime_minutes']; ?></td>
                <td><?php echo (int)$r['overtime_minutes']; ?></td>
                <td><?php echo (int)$r['work_minutes']; ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($rows)): ?>
              <tr><td colspan="9" class="text-center">No computed rows in this range.</td></tr>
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
</body>
</html>
