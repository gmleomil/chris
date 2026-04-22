<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');

// Optional: do not count future days (default ON)
$capFuture = isset($_GET['cap_future']) ? (int)$_GET['cap_future'] : 1;

// Optional: include today in counting? default YES
$includeToday = isset($_GET['include_today']) ? (int)$_GET['include_today'] : 1;

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($from)) $from = date('Y-m-01');
if(!validDate($to)) $to = date('Y-m-t');
if(strtotime($to) < strtotime($from)) { $tmp=$from; $from=$to; $to=$tmp; }

// --- Effective end date (cap future)
$today = date('Y-m-d');
$asOf = $to;

if ($capFuture === 1) {
  $cutoff = $includeToday ? $today : date('Y-m-d', strtotime('-1 day'));
  if (strtotime($asOf) > strtotime($cutoff)) $asOf = $cutoff;
}
if (strtotime($from) > strtotime($asOf)) {
  $from = $asOf;
}

$printedAt = date("Y-m-d H:i:s");
$generatedBy = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));

// Eligible employees
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

/*
  FIXED PRINT QUERY:
  - Base is tbl_calendar_date (same as employee view)
  - Working day = NOT holiday AND NOT restday
  - Absent day = working day AND (daily.status is NULL OR ABSENT)
  - Uses $asOf to avoid counting future dates
*/
$sql = "
SELECT
  e.emp_code AS bio_no,
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,

  SUM(CASE WHEN d.status IN ('PRESENT','LATE','UNDERTIME') AND IFNULL(d.late_minutes,0) > 0 THEN 1 ELSE 0 END) AS no_of_lates,
  SUM(CASE WHEN d.status IN ('PRESENT','LATE','UNDERTIME') THEN IFNULL(d.late_minutes,0) ELSE 0 END) AS late_total_minutes,

  SUM(IFNULL(d.present_days,0)) AS present_days,
  SUM(IFNULL(d.leave_days,0))   AS leave_days,

  SUM(CASE WHEN d.status='HOLIDAY' THEN 1 ELSE 0 END) AS holiday_days_total,
  SUM(CASE WHEN d.status='OSD'     THEN 1 ELSE 0 END) AS osd_days,
  SUM(CASE WHEN d.status='RESTDAY' THEN 1 ELSE 0 END) AS rest_days,

  SUM(
    CASE
      WHEN h.hol_id IS NULL
       AND NOT (DAYOFWEEK(c.cal_date)=1 OR r.rest_id IS NOT NULL)
      THEN 1 ELSE 0
    END
  ) AS working_days,

  SUM(
    CASE
      WHEN h.hol_id IS NULL
       AND NOT (DAYOFWEEK(c.cal_date)=1 OR r.rest_id IS NOT NULL)
       AND (d.status IS NULL OR d.status='ABSENT')
      THEN 1 ELSE 0
    END
  ) AS absent_days

FROM tbl_employee e
JOIN tbl_calendar_date c
  ON c.cal_date BETWEEN ? AND ?

LEFT JOIN tbl_attendance_holiday h
  ON h.hol_date=c.cal_date AND h.is_active=1

LEFT JOIN tbl_attendance_restday r
  ON r.emp_code=e.emp_code
 AND r.dow = (CASE DAYOFWEEK(c.cal_date) WHEN 1 THEN 7 ELSE DAYOFWEEK(c.cal_date)-1 END)
 AND c.cal_date >= r.effective_from
 AND (r.effective_to IS NULL OR c.cal_date <= r.effective_to)

LEFT JOIN tbl_attendance_daily d
  ON d.emp_code=e.emp_code
 AND d.att_date=c.cal_date

WHERE e.is_active='Active'
  AND e.emp_status IN ($in)

GROUP BY e.emp_code, employee_name
ORDER BY employee_name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from, $asOf);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while($r=$res->fetch_assoc()){
  $lateMin = (int)$r['late_total_minutes'];
  $h1 = intdiv($lateMin, 60);
  $m1 = $lateMin % 60;
  if($lateMin <= 0) $r['late_hours_text'] = "0";
  else $r['late_hours_text'] = ($h1>0 ? ($h1." hour".($h1>1?"s":"")." ") : "") . ($m1>0 ? ($m1." minute".($m1>1?"s":"")) : "0");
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
    .table { font-size: 12px; }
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
    padding:8px 8px; font-weight:600; font-size:12px; text-transform:uppercase;
  }
  .table tbody td{
    border:1px solid #ddd; padding:6px 8px; vertical-align:middle; font-size:12px;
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
        <li><a href="attendance_summary.php">Attendance Summary</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <img src="ggggg.png" alt="Cronasia Foundation College Inc. logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <div class="report-title">Attendance Summary Report</div>
        <div class="report-subtitle">
          <?php echo h($from); ?> to <?php echo h($asOf); ?>
          <?php if($asOf !== $to): ?>
            <span class="muted">(capped to today)</span>
          <?php endif; ?>
        </div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo h($generatedBy); ?></div>
        </div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:70px;">Bio #</th>
              <th>Employee Name</th>
              <th style="width:70px;">Lates</th>
              <th style="width:130px;">Hours Late</th>
              <th style="width:80px;">Absent</th>
              <th style="width:80px;">Present</th>
              <th style="width:80px;">Leave</th>
              <th style="width:80px;">Holiday</th>
              <th style="width:70px;">Events</th>
              <th style="width:80px;">Restdays</th>
            </tr>
          </thead>
          <tbody>
            <?php $cnt=0; foreach($rows as $r): $cnt++; ?>
            <tr>
              <td><?php echo h($r['bio_no']); ?></td>
              <td><?php echo h($r['employee_name']); ?></td>
              <td><?php echo (int)$r['no_of_lates']; ?></td>
              <td><?php echo h($r['late_hours_text']); ?></td>
              <td><?php echo (int)$r['absent_days']; ?></td>
              <td><b><?php echo h(number_format((float)$r['present_days'],2)); ?></b></td>
              <td><?php echo h(number_format((float)$r['leave_days'],2)); ?></td>
              <td><?php echo (int)$r['holiday_days_total']; ?></td>
              <td><?php echo (int)$r['osd_days']; ?></td>
              <td><?php echo (int)$r['rest_days']; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($rows)): ?>
              <tr><td colspan="10" class="muted" style="text-align:center;">No records.</td></tr>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="10" style="border:0; padding-top:10px;">
                <span class="muted">Total employees: <?php echo (int)$cnt; ?></span>
              </td>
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
<script>
window.addEventListener('load', function(){
  window.print();
});
</script>
</body>
</html>