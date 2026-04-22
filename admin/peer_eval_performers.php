<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$dsg_id         = isset($_GET['dsg_id']) ? (int)$_GET['dsg_id'] : 0;
$perf_level     = isset($_GET['perf_level']) ? trim($_GET['perf_level']) : '';

// Load periods
$periods = [];
$q = $conn->query("
  SELECT eval_period_id, period_name
  FROM tbl_eval_period
  ORDER BY created_at DESC
");
while($r = $q->fetch_assoc()){
  $periods[] = $r;
}

// Load offices/designations
$offices = [];
$q2 = $conn->query("
  SELECT dsg_id, dsg_name
  FROM tbl_designations
  ORDER BY dsg_name ASC
");
while($r2 = $q2->fetch_assoc()){
  $offices[] = $r2;
}

// Default latest period if none selected
if($eval_period_id <= 0 && count($periods) > 0){
  $eval_period_id = (int)$periods[0]['eval_period_id'];
}

// Results
$results = [];

if($eval_period_id > 0){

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

  while($row = $res->fetch_assoc()){
    $results[] = $row;
  }
  $stmt->close();
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">
<section class="content-header">
  <h1>Peer Evaluation Performers Report</h1>
</section>

<section class="content">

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

    <form method="GET" class="form-inline">

      <div class="form-group">
        <label>Evaluation Period:</label>
        <select name="eval_period_id" class="form-control" required>
          <option value="">-- Select Period --</option>
          <?php foreach($periods as $p): ?>
            <option value="<?php echo (int)$p['eval_period_id']; ?>"
              <?php echo ($eval_period_id == (int)$p['eval_period_id']) ? 'selected' : ''; ?>>
              <?php echo h($p['period_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-left:10px;">
        <label>Office:</label>
        <select name="dsg_id" class="form-control">
          <option value="">All Offices</option>
          <?php foreach($offices as $o): ?>
            <option value="<?php echo (int)$o['dsg_id']; ?>"
              <?php echo ($dsg_id == (int)$o['dsg_id']) ? 'selected' : ''; ?>>
              <?php echo h($o['dsg_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-left:10px;">
        <label>Performance:</label>
        <select name="perf_level" class="form-control">
          <option value="">All Levels</option>
          <option value="Top Performer" <?php echo ($perf_level==='Top Performer')?'selected':''; ?>>Top Performer</option>
          <option value="Excellent Performer" <?php echo ($perf_level==='Excellent Performer')?'selected':''; ?>>Excellent Performer</option>
          <option value="Satisfactory Performer" <?php echo ($perf_level==='Satisfactory Performer')?'selected':''; ?>>Satisfactory Performer</option>
          <option value="Needs Improvement" <?php echo ($perf_level==='Needs Improvement')?'selected':''; ?>>Needs Improvement</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary" style="margin-left:10px;">
        <i class="fa fa-search"></i> Filter
      </button>

      <?php if($eval_period_id > 0): ?>
        <a href="peer_eval_performers_print.php?eval_period_id=<?php echo (int)$eval_period_id; ?>&dsg_id=<?php echo (int)$dsg_id; ?>&perf_level=<?php echo urlencode($perf_level); ?>"
           class="btn btn-success" style="margin-left:10px;" target="_blank">
          <i class="fa fa-print"></i> Print
        </a>
      <?php endif; ?>

    </form>
  </div>

  <div class="box-body">

    <?php if($eval_period_id <= 0): ?>
      <div class="alert alert-info">Please select an evaluation period.</div>
    <?php else: ?>

      <table id="tblPerformers" class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width:60px;">Rank</th>
            <th>Emp Code</th>
            <th>Employee</th>
            <th>Office</th>
            <th>No. of Evaluators</th>
            <th>Avg Score (/36)</th>
            <th>Percentage (%)</th>
            <th>Performance Level</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php $rank = 1; ?>
          <?php foreach($results as $r): ?>
            <tr>
              <td><?php echo $rank++; ?></td>
              <td><?php echo h($r['emp_code']); ?></td>
              <td><?php echo h($r['fullname']); ?></td>
              <td><?php echo h($r['dsg_name']); ?></td>
              <td><?php echo (int)$r['total_evaluators']; ?></td>
              <td><?php echo number_format((float)$r['avg_score_36'], 2); ?></td>
              <td><b><?php echo number_format((float)$r['avg_percent'], 2); ?>%</b></td>
              <td>
                <?php
                  $labelClass = 'default';
                  if($r['performance_level'] === 'Top Performer') $labelClass = 'success';
                  elseif($r['performance_level'] === 'Excellent Performer') $labelClass = 'primary';
                  elseif($r['performance_level'] === 'Satisfactory Performer') $labelClass = 'warning';
                  else $labelClass = 'danger';
                ?>
                <span class="label label-<?php echo $labelClass; ?>">
                  <?php echo h($r['performance_level']); ?>
                </span>
              </td>
              <td>
                <a href="peer_eval_details.php?eval_period_id=<?php echo (int)$eval_period_id; ?>&emp_id=<?php echo (int)$r['emp_id']; ?>"
                   class="btn btn-info btn-xs">
                  <i class="fa fa-eye"></i> View Details
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    <?php endif; ?>

  </div>
</div>

</section>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  $('#tblPerformers').DataTable({
    "order": [[6, "desc"]],
    "pageLength": 25
  });
});
</script>

</body>
</html>