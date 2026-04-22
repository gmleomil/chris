<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$yearFrom = sprintf('%04d-01-01', $year);
$yearTo   = sprintf('%04d-12-31', $year);

$today = date('Y-m-d');
$cutoff = ($year == (int)date('Y') && strtotime($today) < strtotime($yearTo)) ? $today : $yearTo;

$printedAt   = date("Y-m-d H:i:s");
$generatedBy = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));

$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

$sql = "/* same query as yearly page */ 
SELECT
  e.emp_code,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_status,

  SUM(CASE WHEN MONTH(d.att_date)=1  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS jan_abs,

  SUM(CASE WHEN MONTH(d.att_date)=2  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS feb_abs,

  SUM(CASE WHEN MONTH(d.att_date)=3  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS mar_abs,

  SUM(CASE WHEN MONTH(d.att_date)=4  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS apr_abs,

  SUM(CASE WHEN MONTH(d.att_date)=5  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS may_abs,

  SUM(CASE WHEN MONTH(d.att_date)=6  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS jun_abs,

  SUM(CASE WHEN MONTH(d.att_date)=7  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS jul_abs,

  SUM(CASE WHEN MONTH(d.att_date)=8  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS aug_abs,

  SUM(CASE WHEN MONTH(d.att_date)=9  AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS sep_abs,

  SUM(CASE WHEN MONTH(d.att_date)=10 AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS oct_abs,

  SUM(CASE WHEN MONTH(d.att_date)=11 AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS nov_abs,

  SUM(CASE WHEN MONTH(d.att_date)=12 AND d.att_date <= ? AND UPPER(TRIM(d.status))='ABSENT'
    AND NOT (IFNULL(d.leave_days,0) > 0 OR UPPER(TRIM(d.status))='LEAVE')
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_holiday h WHERE h.is_active=1 AND h.hol_date=d.att_date)
    AND NOT (DAYOFWEEK(d.att_date)=1 OR EXISTS (SELECT 1 FROM tbl_attendance_restday r
      WHERE r.emp_code=e.emp_code
        AND r.dow=(CASE DAYOFWEEK(d.att_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(d.att_date)-1 END)
        AND d.att_date>=r.effective_from AND (r.effective_to IS NULL OR d.att_date<=r.effective_to)
    ))
    AND NOT EXISTS (SELECT 1 FROM tbl_attendance_osd o
      WHERE o.emp_code=e.emp_code AND o.status='APPROVED' AND d.att_date BETWEEN o.date_from AND o.date_to
    )
  THEN 1 ELSE 0 END) AS dec_abs

FROM tbl_employee e
LEFT JOIN tbl_attendance_daily d
  ON d.emp_code=e.emp_code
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
    $key = strtolower(date('M', mktime(0,0,0,$m,1)))."_abs";
    $r[$key] = (int)($r[$key] ?? 0);
    $grand[$m] += $r[$key];
    $total += $r[$key];
  }
  $r['total_abs'] = $total;
  $grandTotal += $total;
  $rows[] = $r;
}
$stmt->close();
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">

<style>
  @media print {
    @page { margin: 18mm 14mm; }
    .no-print { display: none !important; }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
    .table { font-size: 11px; }
  }
  body { background:#fff !important; }

  .letterhead{
    display:flex; align-items:center; gap:16px;
    border-bottom:2px solid #222; padding-bottom:12px; margin-bottom:10px;
  }
  .letterhead img{ width:80px; height:80px; object-fit:contain; }
  .school-text{ line-height:1.2; }
  .school-title{ font-size:22px; font-weight:700; letter-spacing:.3px; }
  .school-sub{ font-size:12px; color:#444; }

  .report-title{ text-align:center; margin:6px 0 2px; font-size:18px; font-weight:600; }
  .report-subtitle{ text-align:center; margin:0 0 14px; font-size:14px; color:#333; }

  .meta{
    display:flex; justify-content:space-between; gap:16px;
    margin:10px 0 8px; font-size:12px;
  }
  .meta div b{ font-weight:600; }

  .table{ width:100%; border-collapse:collapse; background:#fff; }
  .table thead th{
    background:#f4f6f9; border:1px solid #ccc;
    padding:6px 6px; font-weight:600; font-size:11px; text-transform:uppercase;
  }
  .table tbody td{
    border:1px solid #ddd; padding:5px 6px; vertical-align:middle; font-size:11px;
  }
  .table tbody tr:nth-child(odd) td{ background:#fafafa; }

  .footer-signatures{
    margin-top:28px; display:grid; grid-template-columns:1fr 1fr; gap:22px;
  }
  .signature-line{
    margin-top:42px; border-top:1px solid #333; padding-top:6px;
    display:inline-block; min-width:260px;
  }
  .muted{ color:#666; }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper" style="background:#fff;">
    <section class="content-header no-print" style="margin-bottom:0;">
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="attendance_absences_yearly.php">Yearly Absences</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <img src="ggggg.png" alt="School logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <div class="report-title">Yearly Absences Report</div>
        <div class="report-subtitle"><?php echo (int)$year; ?></div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo h($generatedBy); ?></div>
        </div>

        <table class="table">
          <thead>
            <tr>
              <th>Employee</th>
              <th style="width:120px;">Status</th>
              <th style="width:40px;">Jan</th><th style="width:40px;">Feb</th><th style="width:40px;">Mar</th>
              <th style="width:40px;">Apr</th><th style="width:40px;">May</th><th style="width:40px;">Jun</th>
              <th style="width:40px;">Jul</th><th style="width:40px;">Aug</th><th style="width:40px;">Sep</th>
              <th style="width:40px;">Oct</th><th style="width:40px;">Nov</th><th style="width:40px;">Dec</th>
              <th style="width:55px;">Total</th>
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
              <tr><td colspan="15" class="muted" style="text-align:center;">No records.</td></tr>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2"><b>TOTAL</b></td>
              <?php for($m=1; $m<=12; $m++): ?>
                <td><b><?php echo (int)$grand[$m]; ?></b></td>
              <?php endfor; ?>
              <td><b><?php echo (int)$grandTotal; ?></b></td>
            </tr>
          </tfoot>
        </table>

        <div class="footer-signatures">
          <div>
            <div class="muted">Prepared by</div>
            <div class="signature-line"><?php echo h($generatedBy); ?></div>
          </div>
          <div style="text-align:right;">
            <div class="muted">Checked by</div>
            <div class="signature-line">&nbsp;</div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>window.addEventListener('load', function(){ window.print(); });</script>
</body>
</html>