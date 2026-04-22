<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$yearFrom = sprintf('%04d-01-01', $year);
$yearTo   = sprintf('%04d-12-31', $year);

// do not count future dates
$today = date('Y-m-d');
$cutoff = $yearTo;
if ($year == (int)date('Y') && strtotime($today) < strtotime($yearTo)) {
  $cutoff = $today;
}
if ($year > (int)date('Y')) {
  $cutoff = $yearTo;
}

// Eligible employee statuses
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

/*
No-absence logic:
- same exact absence rules as attendance_absences_report.php
- we compute total absences per employee
- only keep employees with total_abs = 0
*/
$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,

  SUM(CASE WHEN d.att_date <= ?
    AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (
      SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow = (CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date >= r.effective_from
        AND (r.effective_to IS NULL OR d.att_date <= r.effective_to)
    ))
    AND NOT EXISTS (
      SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code
        AND o.status='APPROVED'
        AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS total_abs

FROM tbl_employee e
LEFT JOIN tbl_attendance_daily d
  ON d.emp_code = e.emp_code
 AND d.att_date BETWEEN ? AND ?

WHERE e.is_active='Active'
  AND e.emp_status IN ($in)

GROUP BY e.emp_code, employee_name, e.emp_status
HAVING total_abs = 0
ORDER BY employee_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $cutoff, $yearFrom, $cutoff);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while($r = $res->fetch_assoc()){
  $rows[] = $r;
}
$stmt->close();

$yearStart = $year - 5;
$yearEnd = $year + 1;
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Attendance <small>Employees With No Absences</small></h1>
    </section>

    <section class="content">
      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank"
               href="attendance_no_absences_print.php?year=<?php echo (int)$year; ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">
            Employees With No Absences (<?php echo (int)$year; ?>)
            <small>Counted up to: <?php echo h($cutoff); ?></small>
          </h3>
        </div>

        <div class="box-body">

          <form class="form-inline" method="get" style="margin-bottom:10px;">
            <label>Year:</label>
            <select name="year" class="form-control">
              <?php for($y=$yearStart; $y<=$yearEnd; $y++): ?>
                <option value="<?php echo (int)$y; ?>" <?php echo ($y==$year?'selected':''); ?>>
                  <?php echo (int)$y; ?>
                </option>
              <?php endfor; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>
          </form>

          <div class="alert alert-info">
            This report lists active eligible employees who recorded <b>zero counted absences</b> for the selected year.
            Leave, holidays, rest days, and approved OSD are excluded from absence counting.
          </div>

          <div class="table-responsive">
            <table id="noAbsTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:80px;">#</th>
                  <th>Employee Code</th>
                  <th>Employee Name</th>
                  <th style="width:220px;">Status</th>
                  <th style="width:120px;">Total Absences</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr><td colspan="5" class="text-center text-muted">No employees found.</td></tr>
                <?php else: ?>
                  <?php $i=1; foreach($rows as $r): ?>
                    <tr>
                      <td><?php echo $i++; ?></td>
                      <td><?php echo h($r['emp_code']); ?></td>
                      <td><?php echo h($r['employee_name']); ?></td>
                      <td><?php echo h($r['emp_status']); ?></td>
                      <td><span class="label label-success">0</span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="4" style="text-align:right;">TOTAL EMPLOYEES WITH NO ABSENCES</th>
                  <th><?php echo count($rows); ?></th>
                </tr>
              </tfoot>
            </table>
          </div>

        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  if ($.fn.DataTable) $('#noAbsTbl').DataTable({
    pageLength: 25,
    order: [[2,'asc']]
  });
});
</script>
</body>
</html>