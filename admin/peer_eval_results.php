<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Selected filters
$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$dsg_id = isset($_GET['dsg_id']) ? (int)$_GET['dsg_id'] : 0;

// Load evaluation periods
$periods = [];
$q = $conn->query("SELECT eval_period_id, period_name 
                   FROM tbl_eval_period 
                   ORDER BY created_at DESC");
while($r = $q->fetch_assoc()){
  $periods[] = $r;
}

// Load offices
$offices = [];
$q2 = $conn->query("SELECT dsg_id, dsg_name FROM tbl_designations ORDER BY dsg_name ASC");
while($r2 = $q2->fetch_assoc()){
  $offices[] = $r2;
}

// Load results if period selected
$results = [];
if($eval_period_id > 0){

  $sql = "
    SELECT 
      e.emp_id,
      e.emp_code,
      CONCAT(e.emp_first_name,' ',e.emp_last_name) AS fullname,
      d.dsg_name,
      COUNT(DISTINCT pe.peer_eval_id) AS total_evaluators,
      AVG(t.total_score) AS avg_score_36,
      AVG((t.total_score/36)*100) AS avg_percent
    FROM tbl_peer_eval pe
    JOIN (
      SELECT peer_eval_id, SUM(rating_value) AS total_score
      FROM tbl_peer_eval_answer
      GROUP BY peer_eval_id
    ) t ON t.peer_eval_id = pe.peer_eval_id
    JOIN tbl_employee e ON e.emp_id = pe.evaluatee_emp_id
    JOIN tbl_designations d ON d.dsg_id = e.dsg_id
    WHERE pe.eval_period_id = ?
      AND pe.is_submitted = 1
  ";

  if($dsg_id > 0){
    $sql .= " AND e.dsg_id = ? ";
  }

  $sql .= " GROUP BY e.emp_id ORDER BY avg_percent DESC ";

  if($dsg_id > 0){
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $eval_period_id, $dsg_id);
  } else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $eval_period_id);
  }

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
  <h1>Peer Evaluation Results</h1>
</section>

<section class="content">

<div class="box box-primary">
<div class="box-header with-border">

<form method="GET" class="form-inline">

  <div class="form-group">
    <label>Evaluation Period:</label>
    <select name="eval_period_id" class="form-control" required>
      <option value="">-- Select Period --</option>
      <?php foreach($periods as $p): ?>
        <option value="<?php echo $p['eval_period_id']; ?>"
          <?php echo ($eval_period_id==$p['eval_period_id'])?'selected':''; ?>>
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
        <option value="<?php echo $o['dsg_id']; ?>"
          <?php echo ($dsg_id==$o['dsg_id'])?'selected':''; ?>>
          <?php echo h($o['dsg_name']); ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <button type="submit" class="btn btn-primary" style="margin-left:10px;">
    <i class="fa fa-search"></i> Filter
  </button>

</form>

</div>

<div class="box-body">

<?php if($eval_period_id > 0): ?>

<table id="tblResults" class="table table-bordered table-striped">
<thead>
<tr>
  <th>Employee Code</th>
  <th>Employee</th>
  <th>Office</th>
  <th>No. of Evaluators</th>
  <th>Avg Score (/36)</th>
  <th>Percentage (%)</th>
  <th>Action</th>
</tr>
</thead>
<tbody>

<?php foreach($results as $r): ?>
<tr>
  <td><?php echo h($r['emp_code']); ?></td>
  <td><?php echo h($r['fullname']); ?></td>
  <td><?php echo h($r['dsg_name']); ?></td>
  <td><?php echo (int)$r['total_evaluators']; ?></td>
  <td><?php echo number_format($r['avg_score_36'],2); ?></td>
  <td>
    <b><?php echo number_format($r['avg_percent'],2); ?>%</b>
  </td>
  <td>
    <a href="peer_eval_details.php?eval_period_id=<?php echo $eval_period_id; ?>&emp_id=<?php echo $r['emp_id']; ?>"
       class="btn btn-info btn-xs">
       <i class="fa fa-eye"></i> View Details
    </a>
  </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

<?php else: ?>
<div class="alert alert-info">
  Please select an evaluation period.
</div>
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
  $('#tblResults').DataTable({
    "order": [[5,"desc"]],
    "pageLength": 25
  });
});
</script>

</body>
</html>