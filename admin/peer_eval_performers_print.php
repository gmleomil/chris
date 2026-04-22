<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$dsg_id         = isset($_GET['dsg_id']) ? (int)$_GET['dsg_id'] : 0;
$perf_level     = isset($_GET['perf_level']) ? trim($_GET['perf_level']) : '';

if($eval_period_id <= 0){
  $_SESSION['error'] = "Missing evaluation period.";
  header("Location: peer_eval_performers.php");
  exit();
}

$printedAt = date("Y-m-d H:i:s");

// Load period
$stmtP = $conn->prepare("
  SELECT period_name, date_from, date_to
  FROM tbl_eval_period
  WHERE eval_period_id=?
  LIMIT 1
");
$stmtP->bind_param("i", $eval_period_id);
$stmtP->execute();
$period = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

if(!$period){
  $_SESSION['error'] = "Evaluation period not found.";
  header("Location: peer_eval_performers.php");
  exit();
}

// Load office name if filtered
$officeName = 'All Offices';
if($dsg_id > 0){
  $stmtO = $conn->prepare("SELECT dsg_name FROM tbl_designations WHERE dsg_id=? LIMIT 1");
  $stmtO->bind_param("i", $dsg_id);
  $stmtO->execute();
  $officeName = $stmtO->get_result()->fetch_assoc()['dsg_name'] ?? 'Selected Office';
  $stmtO->close();
}

// Load report rows
$rows = [];
$sql = "
  SELECT 
    e.emp_id,
    e.emp_code,
    CONCAT(e.emp_first_name, ' ', e.emp_last_name) AS fullname,
    d.dsg_name,
    COUNT(DISTINCT pe.peer_eval_id) AS total_evaluators,
    AVG(t.total_score) AS avg_score_36,
    AVG((t.total_score/36)*100) AS avg_percent,
    CASE
      WHEN AVG((t.total_score/36)*100) >= 90 THEN 'Top Performer'
      WHEN AVG((t.total_score/36)*100) >= 80 THEN 'Excellent Performer'
      WHEN AVG((t.total_score/36)*100) >= 70 THEN 'Satisfactory Performer'
      ELSE 'Needs Improvement'
    END AS performance_level
  FROM tbl_peer_eval pe
  JOIN (
    SELECT peer_eval_id, SUM(rating_value) AS total_score
    FROM tbl_peer_eval_answer
    GROUP BY peer_eval_id
  ) t ON t.peer_eval_id = pe.peer_eval_id
  JOIN tbl_employee e ON e.emp_id = pe.evaluatee_emp_id
  LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
  WHERE pe.eval_period_id = ?
    AND pe.is_submitted = 1
";

$types = "i";
$params = [$eval_period_id];

if($dsg_id > 0){
  $sql .= " AND e.dsg_id = ? ";
  $types .= "i";
  $params[] = $dsg_id;
}

$sql .= " GROUP BY e.emp_id ";

if($perf_level !== ''){
  $sql .= " HAVING performance_level = ? ";
  $types .= "s";
  $params[] = $perf_level;
}

$sql .= " ORDER BY avg_percent DESC, fullname ASC ";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while($r = $res->fetch_assoc()){
  $rows[] = $r;
}
$stmt->close();
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">

<style>
  body { background:#fff !important; }

  @media print {
    @page { margin: 16mm 12mm; }
    .no-print { display:none !important; }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
  }

  .letterhead{
    display:flex;
    align-items:center;
    gap:16px;
    border-bottom:2px solid #222;
    padding-bottom:12px;
    margin-bottom:10px;
  }
  .letterhead img{
    width:80px;
    height:80px;
    object-fit:contain;
  }
  .school-title{
    font-size:22px;
    font-weight:700;
  }
  .school-sub{
    font-size:12px;
    color:#444;
  }

  .report-title{
    text-align:center;
    font-size:18px;
    font-weight:700;
    margin:10px 0 2px;
  }
  .report-subtitle{
    text-align:center;
    font-size:14px;
    margin-bottom:14px;
  }

  .meta{
    display:flex;
    justify-content:space-between;
    gap:20px;
    margin-bottom:10px;
    font-size:12px;
  }

  .table{
    width:100%;
    border-collapse:collapse;
    background:#fff;
    font-size:12px;
  }
  .table th{
    border:1px solid #ccc;
    padding:8px;
    background:#f4f6f9;
    text-transform:uppercase;
  }
  .table td{
    border:1px solid #ddd;
    padding:6px 8px;
  }
  .table tbody tr:nth-child(odd) td{
    background:#fafafa;
  }

  .text-center{ text-align:center; }
  .text-right{ text-align:right; }
  .muted{ color:#666; }

  .badge{
    display:inline-block;
    padding:2px 8px;
    border:1px solid #aaa;
    border-radius:12px;
    font-size:11px;
  }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper" style="background:#fff;">
    <section class="content-header no-print">
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="peer_eval_performers.php?eval_period_id=<?php echo (int)$eval_period_id; ?>">Performers Report</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content">
      <div class="invoice" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <img src="ggggg.png" alt="Cronasia Foundation College Inc. logo">
          <div>
            <div class="school-title">Cronasia Foundation College Inc.</div>
            <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
          </div>
        </div>

        <div class="report-title">Peer Evaluation Performers Report</div>
        <div class="report-subtitle"><?php echo h($period['period_name'] ?? ''); ?></div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div><b>Office:</b> <?php echo h($officeName); ?></div>
        </div>

        <div class="meta">
          <div>
            <b>Period Coverage:</b>
            <?php echo h($period['date_from'] ?? ''); ?> to <?php echo h($period['date_to'] ?? ''); ?>
          </div>
          <div>
            <b>Performance Filter:</b> <?php echo h($perf_level !== '' ? $perf_level : 'All Levels'); ?>
          </div>
        </div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:5%;">Rank</th>
              <th style="width:10%;">Emp Code</th>
              <th style="width:23%;">Employee</th>
              <th style="width:18%;">Office</th>
              <th style="width:10%;" class="text-center">Evaluators</th>
              <th style="width:12%;" class="text-center">Avg /36</th>
              <th style="width:10%;" class="text-center">%</th>
              <th style="width:12%;" class="text-center">Performance</th>
            </tr>
          </thead>
          <tbody>
            <?php if(count($rows) === 0): ?>
              <tr>
                <td colspan="8" class="text-center muted">No evaluation results found.</td>
              </tr>
            <?php else: ?>
              <?php $rank = 1; ?>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td class="text-center"><?php echo $rank++; ?></td>
                  <td><?php echo h($r['emp_code']); ?></td>
                  <td><?php echo h($r['fullname']); ?></td>
                  <td><?php echo h($r['dsg_name']); ?></td>
                  <td class="text-center"><?php echo (int)$r['total_evaluators']; ?></td>
                  <td class="text-center"><?php echo number_format((float)$r['avg_score_36'], 2); ?></td>
                  <td class="text-center"><?php echo number_format((float)$r['avg_percent'], 2); ?>%</td>
                  <td class="text-center">
                    <span class="badge"><?php echo h($r['performance_level']); ?></span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>

        <div class="no-print" style="margin-top:14px; text-align:right;">
          <button class="btn btn-primary" onclick="window.print()">
            <i class="fa fa-print"></i> Print
          </button>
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