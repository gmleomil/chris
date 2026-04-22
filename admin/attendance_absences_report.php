<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$yearFrom = sprintf('%04d-01-01', $year);
$yearTo   = sprintf('%04d-12-31', $year);

// IMPORTANT: do not count future dates
$today = date('Y-m-d');
$cutoff = $yearTo;
if ($year == (int)date('Y') && strtotime($today) < strtotime($yearTo)) {
  $cutoff = $today;
}
if ($year > (int)date('Y')) {
  // future year: cutoff stays yearTo, but likely 0 data; still fine
  $cutoff = $yearTo;
}

// Eligible employee statuses
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

/*
Count logic per day:
- d.status = 'ABSENT'
- NOT leave (leave_days > 0 or status='LEAVE')
- NOT holiday (tbl_attendance_holiday is_active=1 on that date)
- NOT restday (Sunday OR tbl_attendance_restday match effective range)
- NOT OSD (tbl_attendance_osd APPROVED covering that date)
- AND d.att_date <= cutoff
*/
$sql = "
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,

  SUM(CASE WHEN MONTH(d.att_date)=1  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS jan_abs,

  SUM(CASE WHEN MONTH(d.att_date)=2  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS feb_abs,

  SUM(CASE WHEN MONTH(d.att_date)=3  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS mar_abs,

  SUM(CASE WHEN MONTH(d.att_date)=4  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS apr_abs,

  SUM(CASE WHEN MONTH(d.att_date)=5  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS may_abs,

  SUM(CASE WHEN MONTH(d.att_date)=6  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS jun_abs,

  SUM(CASE WHEN MONTH(d.att_date)=7  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS jul_abs,

  SUM(CASE WHEN MONTH(d.att_date)=8  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS aug_abs,

  SUM(CASE WHEN MONTH(d.att_date)=9  AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS sep_abs,

  SUM(CASE WHEN MONTH(d.att_date)=10 AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS oct_abs,

  SUM(CASE WHEN MONTH(d.att_date)=11 AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS nov_abs,

  SUM(CASE WHEN MONTH(d.att_date)=12 AND d.att_date <= ? AND
    UPPER(TRIM(d.status))='ABSENT'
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
  THEN 1 ELSE 0 END) AS dec_abs

FROM tbl_employee e
LEFT JOIN tbl_attendance_daily d
  ON d.emp_code = e.emp_code
 AND d.att_date BETWEEN ? AND ?

WHERE e.is_active='Active'
  AND e.emp_status IN ($in)

GROUP BY e.emp_code, employee_name, e.emp_status
ORDER BY employee_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
  "ssssssssssssss",
  $cutoff,$cutoff,$cutoff,$cutoff,$cutoff,$cutoff,
  $cutoff,$cutoff,$cutoff,$cutoff,$cutoff,$cutoff,
  $yearFrom,$cutoff
);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$grand = array_fill(1, 12, 0);
$grandTotal = 0;

while($r = $res->fetch_assoc()){
  $total = 0;
  for($m=1; $m<=12; $m++){
    $key = strtolower(date('M', mktime(0,0,0,$m,1)))."_abs"; // jan_abs...
    $r[$key] = (int)($r[$key] ?? 0);
    $grand[$m] += $r[$key];
    $total += $r[$key];
  }
  $r['total_abs'] = $total;
  $grandTotal += $total;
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
      <h1>Attendance <small>Yearly Absences Report</small></h1>
    </section>

    <section class="content">
      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank"
               href="attendance_absences_yearly_print.php?year=<?php echo (int)$year; ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">
            Yearly Absences (<?php echo (int)$year; ?>)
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

         

          <div class="table-responsive">
            <table id="yearAbsTbl" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Employee Name</th>
                  <th style="width:190px;">Status</th>
                  <th style="width:60px;">Jan</th>
                  <th style="width:60px;">Feb</th>
                  <th style="width:60px;">Mar</th>
                  <th style="width:60px;">Apr</th>
                  <th style="width:60px;">May</th>
                  <th style="width:60px;">Jun</th>
                  <th style="width:60px;">Jul</th>
                  <th style="width:60px;">Aug</th>
                  <th style="width:60px;">Sep</th>
                  <th style="width:60px;">Oct</th>
                  <th style="width:60px;">Nov</th>
                  <th style="width:60px;">Dec</th>
                  <th style="width:80px;">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($rows as $r): ?>
                  <tr>
                    <td><?php echo h($r['employee_name']); ?></td>
                    <td><?php echo h($r['emp_status']); ?></td>
                    <td><?php echo (int)$r['jan_abs']; ?></td>
                    <td><?php echo (int)$r['feb_abs']; ?></td>
                    <td><?php echo (int)$r['mar_abs']; ?></td>
                    <td><?php echo (int)$r['apr_abs']; ?></td>
                    <td><?php echo (int)$r['may_abs']; ?></td>
                    <td><?php echo (int)$r['jun_abs']; ?></td>
                    <td><?php echo (int)$r['jul_abs']; ?></td>
                    <td><?php echo (int)$r['aug_abs']; ?></td>
                    <td><?php echo (int)$r['sep_abs']; ?></td>
                    <td><?php echo (int)$r['oct_abs']; ?></td>
                    <td><?php echo (int)$r['nov_abs']; ?></td>
                    <td><?php echo (int)$r['dec_abs']; ?></td>
                    <td><b><?php echo (int)$r['total_abs']; ?></b></td>
                  </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="15" class="text-center text-muted">No employees found.</td></tr>
                <?php endif; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="2" style="text-align:right;">TOTAL</th>
                  <?php for($m=1; $m<=12; $m++): ?>
                    <th><?php echo (int)$grand[$m]; ?></th>
                  <?php endfor; ?>
                  <th><?php echo (int)$grandTotal; ?></th>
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
  if ($.fn.DataTable) $('#yearAbsTbl').DataTable({
    pageLength: 25,
    order: [[0,'asc']],
    scrollX: true
  });
});
</script>
</body>
</html>