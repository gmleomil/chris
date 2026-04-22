<?php
include 'includes/session.php';

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$emp_id = (int)$_SESSION['emp_id'];

// still used for display only
$my_dsg_id = isset($user['dsg_id']) ? (int)$user['dsg_id'] : 0;

// Get office name
$officeName = '';
$stmtOff = $conn->prepare("SELECT dsg_name FROM tbl_designations WHERE dsg_id=? LIMIT 1");
if($stmtOff){
  $stmtOff->bind_param("i", $my_dsg_id);
  $stmtOff->execute();
  $officeName = ($stmtOff->get_result()->fetch_assoc()['dsg_name'] ?? '');
  $stmtOff->close();
}

// Load active periods
$periods = [];
$q = $conn->query("SELECT eval_period_id, period_name, date_from, date_to
                   FROM tbl_eval_period
                   WHERE is_active=1
                   ORDER BY created_at DESC");

while($r = $q->fetch_assoc()){
  $periods[] = $r;
}

// select period
$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
if($eval_period_id <= 0 && count($periods) > 0){
  $eval_period_id = (int)$periods[0]['eval_period_id'];
}

// selected period
$selectedPeriod = null;
foreach($periods as $p){
  if((int)$p['eval_period_id'] === $eval_period_id){
    $selectedPeriod = $p;
    break;
  }
}

// 🔥 NEW: load ASSIGNED peers only
$assignedPeers = [];
if($eval_period_id > 0){

  $stmt = $conn->prepare("
    SELECT 
      pe.peer_eval_id,
      pe.evaluatee_emp_id,
      pe.is_submitted,
      e.emp_code,
      e.emp_first_name,
      e.emp_last_name,
      e.emp_status,
      d.dsg_name
    FROM tbl_peer_eval pe
    JOIN tbl_employee e ON e.emp_id = pe.evaluatee_emp_id
    LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
    WHERE pe.eval_period_id = ?
      AND pe.evaluator_emp_id = ?
      AND e.is_active = 'Active'
    ORDER BY e.emp_last_name ASC
  ");

  $stmt->bind_param("ii", $eval_period_id, $emp_id);
  $stmt->execute();

  $res = $stmt->get_result();
  while($row = $res->fetch_assoc()){
    $assignedPeers[] = $row;
  }

  $stmt->close();
}

include 'includes/header.php';
?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>

<div class="content-wrapper">
<div class="container">

<section class="content-header">
  <h1>Peer-to-Peer Evaluation</h1>
</section>

<section class="content">

<div class="box box-primary">
<div class="box-header with-border">

  <h3 class="box-title">
    Office: <b><?php echo h($officeName); ?></b>
  </h3>

  <div class="box-tools pull-right">
    <form method="GET">
      <select name="eval_period_id" onchange="this.form.submit()">
        <?php foreach($periods as $p): ?>
          <option value="<?php echo $p['eval_period_id']; ?>"
            <?php echo ($eval_period_id==$p['eval_period_id'])?'selected':''; ?>>
            <?php echo h($p['period_name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

</div>

<div class="box-body">

<?php if(!$selectedPeriod): ?>

  <div class="alert alert-warning">
    No active evaluation period.
  </div>

<?php else: ?>

  <div class="alert alert-info">
    <b><?php echo h($selectedPeriod['period_name']); ?></b><br>
    Evaluate only the employees <b>assigned to you</b>.
  </div>

  <?php if(count($assignedPeers) == 0): ?>

    <div class="alert alert-warning">
      No assigned peers found. Please contact HR.
    </div>

  <?php else: ?>

  <table id="tblPeers" class="table table-bordered">
    <thead>
      <tr>
        <th>Emp Code</th>
        <th>Name</th>
        <th>Office</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>

    <?php foreach($assignedPeers as $c): 
      $isDone = $c['is_submitted'] == 1;
    ?>
      <tr>
        <td><?php echo h($c['emp_code']); ?></td>
        <td><?php echo h($c['emp_first_name'].' '.$c['emp_last_name']); ?></td>
        <td><?php echo h($c['dsg_name']); ?></td>
        <td>
          <?php if($isDone): ?>
            <span class="label label-success">Submitted</span>
          <?php else: ?>
            <span class="label label-warning">Pending</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if($isDone): ?>
            <a href="peer_eval_form.php?eval_period_id=<?php echo $eval_period_id; ?>&evaluatee_emp_id=<?php echo $c['evaluatee_emp_id']; ?>&view=1"
               class="btn btn-default btn-xs">
              View
            </a>
          <?php else: ?>
            <a href="peer_eval_form.php?eval_period_id=<?php echo $eval_period_id; ?>&evaluatee_emp_id=<?php echo $c['evaluatee_emp_id']; ?>"
               class="btn btn-primary btn-xs">
              Evaluate
            </a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>

    </tbody>
  </table>

  <?php endif; ?>

<?php endif; ?>

</div>
</div>

</section>

</div>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  $('#tblPeers').DataTable();
});
</script>

</body>
</html>