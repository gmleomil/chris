<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$emp_code = trim($_GET['emp_code'] ?? '');
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($from)) $from = date('Y-m-01');
if(!validDate($to)) $to = date('Y-m-t');
if($emp_code === ''){
  $_SESSION['error'] = 'Missing emp_code.';
  header('Location: attendance_summary.php');
  exit;
}

// Employee
$emp = null;
$stmtE = $conn->prepare("SELECT emp_code, CONCAT(emp_last_name, ', ', emp_first_name) AS emp_name FROM tbl_employee WHERE emp_code=? LIMIT 1");
$stmtE->bind_param("s", $emp_code);
$stmtE->execute();
$emp = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

if(!$emp){
  $_SESSION['error'] = 'Employee not found.';
  header('Location: attendance_summary.php');
  exit;
}

// Pull calendar days with status from daily + holiday/restday/osd/leave computed by status engine
// We’ll show based on tbl_attendance_daily (already updated by engine)
$rows = [];
$sql = "
  SELECT
    c.cal_date AS att_date,
    d.status,
    d.remarks,
    d.sched_in, d.sched_out,
    d.time_in, d.time_out,
    d.late_minutes, d.undertime_minutes, d.overtime_minutes,
    d.work_minutes,
    d.leave_days, d.present_days
  FROM tbl_calendar_date c
  LEFT JOIN tbl_attendance_daily d
    ON d.emp_code=? AND d.att_date=c.cal_date
  WHERE c.cal_date BETWEEN ? AND ?
  ORDER BY c.cal_date ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $emp_code, $from, $to);
$stmt->execute();
$res = $stmt->get_result();
while($r=$res->fetch_assoc()) $rows[]=$r;
$stmt->close();
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Employee View</small></h1>
    </section>

    <section class="content">

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">
            <?php echo h($emp['emp_name']); ?> (<?php echo h($emp['emp_code']); ?>)
            <small><?php echo h($from); ?> to <?php echo h($to); ?></small>
          </h3>
          <div class="box-tools pull-right">
            <a class="btn btn-default btn-sm" href="attendance_summary.php?from=<?php echo urlencode($from); ?>&to=<?php echo urlencode($to); ?>">
              <i class="fa fa-arrow-left"></i> Back
            </a>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped" id="empAttTbl">
            <thead>
              <tr>
                <th>Date</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Sched In</th>
                <th>Sched Out</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Late</th>
                <th>UT</th>
                <th>OT</th>
                <th>Work</th>
                <th>Leave</th>
                <th>Present</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo h($r['att_date']); ?></td>
                <td><b><?php echo h($r['status'] ?? ''); ?></b></td>
                <td><?php echo h($r['remarks'] ?? ''); ?></td>

                <td><?php echo h($r['sched_in'] ?? ''); ?></td>
                <td><?php echo h($r['sched_out'] ?? ''); ?></td>

                <td><?php echo h($r['time_in'] ?? ''); ?></td>
                <td><?php echo h($r['time_out'] ?? ''); ?></td>

                <td><?php echo (int)($r['late_minutes'] ?? 0); ?></td>
                <td><?php echo (int)($r['undertime_minutes'] ?? 0); ?></td>
                <td><?php echo (int)($r['overtime_minutes'] ?? 0); ?></td>
                <td><?php echo (int)($r['work_minutes'] ?? 0); ?></td>

                <td><?php echo h(number_format((float)($r['leave_days'] ?? 0), 2)); ?></td>
                <td><?php echo h(number_format((float)($r['present_days'] ?? 0), 2)); ?></td>
              </tr>
              <?php endforeach; ?>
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
  if ($.fn.DataTable) $('#empAttTbl').DataTable({
    pageLength: 25,
    order: [[0,'asc']]
  });
});
</script>
</body>
</html>
