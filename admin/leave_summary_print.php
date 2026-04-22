<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

$printedAt = date("Y-m-d H:i:s");
$generatedBy = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));

// ---- MAIN TABLE: Annual + Bereavement ----
$rows = [];
$sql = "
  SELECT
    e.emp_code,
    CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
    e.emp_status,

    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.total_credits END) AS annual_total,
    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.used_credits END) AS annual_used,
    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.remaining_credits END) AS annual_rem,

    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.total_credits END) AS ber_total,
    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.used_credits END) AS ber_used,
    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.remaining_credits END) AS ber_rem

  FROM tbl_employee e
  LEFT JOIN tbl_leave_credits c
    ON c.emp_code=e.emp_code
   AND c.year_applicable=?
  LEFT JOIN tbl_leave_types t
    ON t.leave_type_id=c.leave_type_id

  WHERE e.is_active='Active'
    AND e.emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')

  GROUP BY e.emp_code, emp_name, e.emp_status
  ORDER BY emp_name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $year);
$stmt->execute();
$res = $stmt->get_result();
while($r=$res->fetch_assoc()) $rows[] = $r;
$stmt->close();

function showNum($v){
  if($v === null || $v === '') return "0";
  return (string)$v;
}

// ---- OPTIONAL: OTHER LEAVES TABLE (Maternity/Paternity/Educational/etc.) ----
// We will print as a summary per employee in one row each leave type (compact).
$other = [];
$sql2 = "
  SELECT
    e.emp_code,
    CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
    t.leave_code,
    t.leave_name,
    t.is_unlimited,
    c.total_credits, c.used_credits, c.remaining_credits
  FROM tbl_employee e
  JOIN tbl_leave_credits c
    ON c.emp_code=e.emp_code
   AND c.year_applicable=?
  JOIN tbl_leave_types t
    ON t.leave_type_id=c.leave_type_id
  WHERE e.is_active='Active'
    AND e.emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')
    AND t.is_active=1
    AND t.leave_code NOT IN ('ANNUAL','BEREAVEMENT')
  ORDER BY emp_name ASC, t.leave_name ASC
";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $year);
$stmt2->execute();
$res2 = $stmt2->get_result();
while($r=$res2->fetch_assoc()) $other[] = $r;
$stmt2->close();

function showCredit($val, $isUnlimited){
  if((int)$isUnlimited === 1) return "UNLIMITED";
  if($val === null || $val === '' || !isset($val)) return "0";
  return (string)$val;
}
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

  .section-title{
    margin:14px 0 6px;
    font-size:14px; font-weight:700;
  }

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
        <li><a href="leave_summary.php">Leave Summary</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <!-- Letterhead -->
        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <!-- CHANGE THIS LOGO PATH TO YOUR ACTUAL LOGO -->
            <img src="ggggg.png" alt="Cronasia Foundation College Inc. logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <!-- Titles -->
        <div class="report-title">Leave Summary Report</div>
        <div class="report-subtitle">Year <?php echo (int)$year; ?></div>

        <!-- Meta -->
        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo h($generatedBy); ?></div>
        </div>

        <div class="section-title">A. Annual &amp; Bereavement Leave Credits</div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:90px;">Emp Code</th>
              <th>Employee Name</th>
              <th style="width:140px;">Status</th>

              <th style="width:80px;">Annual Total</th>
              <th style="width:80px;">Annual Used</th>
              <th style="width:95px;">Annual Rem.</th>

              <th style="width:90px;">Ber. Total</th>
              <th style="width:90px;">Ber. Used</th>
              <th style="width:95px;">Ber. Rem.</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo h($r['emp_code']); ?></td>
                <td><?php echo h($r['emp_name']); ?></td>
                <td><?php echo h($r['emp_status']); ?></td>

                <td><?php echo h(showNum($r['annual_total'])); ?></td>
                <td><?php echo h(showNum($r['annual_used'])); ?></td>
                <td><b><?php echo h(showNum($r['annual_rem'])); ?></b></td>

                <td><?php echo h(showNum($r['ber_total'])); ?></td>
                <td><?php echo h(showNum($r['ber_used'])); ?></td>
                <td><b><?php echo h(showNum($r['ber_rem'])); ?></b></td>
              </tr>
            <?php endforeach; ?>

            <?php if(empty($rows)): ?>
              <tr><td colspan="9" class="text-center muted">No records found.</td></tr>
            <?php endif; ?>
          </tbody>

          <tfoot>
            <tr>
              <td colspan="9" style="border:0; padding-top:10px;">
                <span class="muted">
                  Total employees included: <?php echo (int)count($rows); ?>
                  &nbsp;|&nbsp; Filter: Active + FULL TIME / FULL TIME PROBATIONARY
                </span>
              </td>
            </tr>
          </tfoot>
        </table>

        <div class="section-title">B. Other Leaves (Maternity / Paternity / Educational / etc.)</div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:90px;">Emp Code</th>
              <th>Employee Name</th>
              <th style="width:120px;">Leave Code</th>
              <th>Leave Name</th>
              <th style="width:90px;">Total</th>
              <th style="width:90px;">Used</th>
              <th style="width:100px;">Remaining</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($other as $o): ?>
              <tr>
                <td><?php echo h($o['emp_code']); ?></td>
                <td><?php echo h($o['emp_name']); ?></td>
                <td><?php echo h($o['leave_code']); ?></td>
                <td><?php echo h($o['leave_name']); ?></td>
                <td><?php echo h(showCredit($o['total_credits'], $o['is_unlimited'])); ?></td>
                <td><?php echo h(showCredit($o['used_credits'], $o['is_unlimited'])); ?></td>
                <td><b><?php echo h(showCredit($o['remaining_credits'], $o['is_unlimited'])); ?></b></td>
              </tr>
            <?php endforeach; ?>

            <?php if(empty($other)): ?>
              <tr><td colspan="7" class="text-center muted">No other leave records.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>

        <!-- Signatures -->
        <div class="footer-signatures">
          <div>
            <div class="muted">Prepared by</div>
            <div class="signature-line">
              <?php echo h($generatedBy); ?>
            </div>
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
