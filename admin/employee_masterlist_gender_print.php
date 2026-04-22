<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$printedAt   = date("Y-m-d H:i:s");
$generatedBy = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));

$reportSubtitle = " Gender Summary";

// --- join safety (only for joins) ---
function hasTable($conn, $table){
  $t = $conn->real_escape_string($table);
  $q = $conn->query("SHOW TABLES LIKE '{$t}'");
  return ($q && $q->num_rows > 0);
}
function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}
$hasPos = hasTable($conn,'tbl_positions') && hasColumn($conn,'tbl_positions','position_id') && hasColumn($conn,'tbl_positions','position_name');
$hasDsg = hasTable($conn,'tbl_designations') && hasColumn($conn,'tbl_designations','dsg_id') && hasColumn($conn,'tbl_designations','dsg_name');

// Summary
$summary = ['male'=>0,'female'=>0,'other'=>0,'total'=>0];
$sqlSum = "
SELECT
  SUM(CASE WHEN UPPER(TRIM(emp_gender)) IN ('M','MALE') THEN 1 ELSE 0 END) AS male_cnt,
  SUM(CASE WHEN UPPER(TRIM(emp_gender)) IN ('F','FEMALE') THEN 1 ELSE 0 END) AS female_cnt,
  SUM(CASE
      WHEN emp_gender IS NULL OR TRIM(emp_gender) = ''
        OR UPPER(TRIM(emp_gender)) NOT IN ('M','MALE','F','FEMALE')
      THEN 1 ELSE 0 END) AS other_cnt,
  COUNT(*) AS total_cnt
FROM tbl_employee
WHERE is_active = 'Active'
";
$sumRes = $conn->query($sqlSum);
if($sumRes){
  $s = $sumRes->fetch_assoc();
  if($s){
    $summary['male'] = (int)$s['male_cnt'];
    $summary['female'] = (int)$s['female_cnt'];
    $summary['other'] = (int)$s['other_cnt'];
    $summary['total'] = (int)$s['total_cnt'];
  }
}

// List
$sql = "
SELECT
  CONCAT(e.emp_last_name, ', ', e.emp_first_name, IFNULL(CONCAT(' ', e.emp_middle_name), '')) AS employee_name,
  e.emp_gender,
  e.emp_status,
  ".($hasPos ? "p.position_name" : "''")." AS position_name,
  ".($hasDsg ? "d.dsg_name" : "e.emp_designation")." AS designation_name
FROM tbl_employee e
".($hasPos ? "LEFT JOIN tbl_positions p ON p.position_id = e.position_id" : "")."
".($hasDsg ? "LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id" : "")."
WHERE e.is_active = 'Active'
ORDER BY
  CASE
    WHEN UPPER(TRIM(e.emp_gender)) IN ('M','MALE') THEN 1
    WHEN UPPER(TRIM(e.emp_gender)) IN ('F','FEMALE') THEN 2
    ELSE 3
  END,
  e.emp_last_name ASC, e.emp_first_name ASC
";
$res = $conn->query($sql);

$rows = [];
if($res){
  while($r = $res->fetch_assoc()){
    $rows[] = $r;
  }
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
  .report-subtitle{ text-align:center; margin:0 0 10px; font-size:14px; color:#333; }

  .meta{
    display:flex; justify-content:space-between; gap:16px;
    margin:10px 0 8px; font-size:12px;
  }
  .meta div b{ font-weight:600; }

  .summary-bar{
    display:flex; gap:10px; flex-wrap:wrap;
    margin:6px 0 14px;
    font-size:12px;
  }
  .pill{
    border:1px solid #ddd; background:#f8f9fb;
    padding:6px 10px; border-radius:4px;
  }
  .pill b{ font-weight:700; }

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
        <li><a href="employee_masterlist_gender.php">Masterlist by Sex/Gender</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <!-- CHANGE this to your real logo path -->
            <img src="ggggg.png" alt="School logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <div class="report-title">Employee Masterlist by Sex/Gender</div>
        <div class="report-subtitle"><?php echo h($reportSubtitle); ?></div>

        <div class="summary-bar">
          <div class="pill"><b>Male:</b> <?php echo (int)$summary['male']; ?></div>
          <div class="pill"><b>Female:</b> <?php echo (int)$summary['female']; ?></div>
          <div class="pill"><b>Other/Unspecified:</b> <?php echo (int)$summary['other']; ?></div>
          <div class="pill"><b>Total Active:</b> <?php echo (int)$summary['total']; ?></div>
        </div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo h($generatedBy); ?></div>
        </div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:55px;">#</th>
              <th>Employee Name</th>
              <th style="width:120px;">Sex/Gender</th>
              <th style="width:150px;">Employee Status</th>
              <th style="width:180px;">Position</th>
              <th style="width:180px;">Designation</th>
            </tr>
          </thead>
          <tbody>
            <?php $cnt=0; foreach($rows as $r): $cnt++; ?>
              <tr>
                <td><?php echo (int)$cnt; ?></td>
                <td><?php echo h($r['employee_name']); ?></td>
                <td><?php echo h($r['emp_gender']); ?></td>
                <td><?php echo h($r['emp_status']); ?></td>
                <td><?php echo h($r['position_name']); ?></td>
                <td><?php echo h($r['designation_name']); ?></td>
              </tr>
            <?php endforeach; ?>

            <?php if(empty($rows)): ?>
              <tr><td colspan="6" class="muted" style="text-align:center;">No records.</td></tr>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="6" style="border:0; padding-top:10px;">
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
window.addEventListener('load', function(){ window.print(); });
</script>
</body>
</html>