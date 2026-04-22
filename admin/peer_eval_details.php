<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$emp_id         = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : 0;

if($eval_period_id <= 0 || $emp_id <= 0){
  $_SESSION['error'] = "Missing parameters.";
  header("Location: peer_eval_results.php");
  exit();
}

// Period info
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

// Employee info + office
$stmtE = $conn->prepare("
  SELECT
    e.emp_code,
    e.emp_first_name,
    e.emp_last_name,
    d.dsg_name
  FROM tbl_employee e
  LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
  WHERE e.emp_id=?
  LIMIT 1
");
$stmtE->bind_param("i", $emp_id);
$stmtE->execute();
$emp = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

if(!$emp){
  $_SESSION['error'] = "Employee not found.";
  header("Location: peer_eval_results.php?eval_period_id=".$eval_period_id);
  exit();
}

// Load questions
$questions = [];
$q = $conn->query("
  SELECT question_id, section, category, description, sort_no
  FROM tbl_peer_eval_question
  WHERE is_active=1
  ORDER BY sort_no ASC
");
while($r = $q->fetch_assoc()){
  $questions[(int)$r['question_id']] = $r;
}

// Load all submitted peer evals for this employee in this period
// Hide evaluator identity in the UI by not loading/displaying evaluator name/code
$evals = [];
$stmt = $conn->prepare("
  SELECT
    pe.peer_eval_id,
    pe.evaluator_emp_id,
    pe.submitted_at,
    pe.overall_comment
  FROM tbl_peer_eval pe
  WHERE pe.eval_period_id=?
    AND pe.evaluatee_emp_id=?
    AND pe.is_submitted=1
  ORDER BY pe.submitted_at DESC, pe.peer_eval_id DESC
");
$stmt->bind_param("ii", $eval_period_id, $emp_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
  $evals[] = $row;
}
$stmt->close();

// Fetch answers for all peer_eval_ids in one query
$answersByEval = []; // peer_eval_id => [qid => rating]
if(count($evals) > 0){
  $ids = array_map(function($x){ return (int)$x['peer_eval_id']; }, $evals);
  $in  = implode(',', $ids);

  $sqlA = "
    SELECT peer_eval_id, question_id, rating_value
    FROM tbl_peer_eval_answer
    WHERE peer_eval_id IN ($in)
  ";
  $qa = $conn->query($sqlA);
  while($a = $qa->fetch_assoc()){
    $pid = (int)$a['peer_eval_id'];
    $qid = (int)$a['question_id'];
    $answersByEval[$pid][$qid] = (int)$a['rating_value'];
  }
}

// Compute summary averages (overall)
$summary = [
  'evaluators'   => 0,
  'avg_score_36' => 0,
  'avg_percent'  => 0
];

if(count($evals) > 0){
  $stmtS = $conn->prepare("
    SELECT
      COUNT(DISTINCT pe.peer_eval_id) AS evaluators,
      AVG(t.total_score) AS avg_score_36,
      AVG((t.total_score/36)*100) AS avg_percent
    FROM tbl_peer_eval pe
    JOIN (
      SELECT peer_eval_id, SUM(rating_value) AS total_score
      FROM tbl_peer_eval_answer
      GROUP BY peer_eval_id
    ) t ON t.peer_eval_id = pe.peer_eval_id
    WHERE pe.eval_period_id=?
      AND pe.evaluatee_emp_id=?
      AND pe.is_submitted=1
  ");
  $stmtS->bind_param("ii", $eval_period_id, $emp_id);
  $stmtS->execute();
  $tmp = $stmtS->get_result()->fetch_assoc();
  if($tmp){
    $summary = $tmp;
  }
  $stmtS->close();
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">
<section class="content-header">
  <h1>Peer Evaluation Details</h1>
  <ol class="breadcrumb">
    <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
    <li><a href="peer_eval_results.php?eval_period_id=<?php echo (int)$eval_period_id; ?>">Peer Results</a></li>
    <li class="active">Details</li>
  </ol>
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
    <h3 class="box-title">
      <?php echo h($emp['emp_code']); ?> - <?php echo h($emp['emp_first_name'].' '.$emp['emp_last_name']); ?>
      <small class="text-muted">| <?php echo h($emp['dsg_name'] ?? ''); ?></small>
    </h3>

    <div class="box-tools pull-right">
      <a href="peer_eval_results.php?eval_period_id=<?php echo (int)$eval_period_id; ?>" class="btn btn-default btn-sm">
        <i class="fa fa-arrow-left"></i> Back
      </a>
      <button class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="fa fa-print"></i> Print
      </button>
      <a class="btn btn-success btn-sm"
         href="peer_eval_summary_print.php?eval_period_id=<?php echo (int)$eval_period_id; ?>&emp_id=<?php echo (int)$emp_id; ?>">
        <i class="fa fa-file-text"></i> Overall Summary Print
      </a>
    </div>
  </div>

  <div class="box-body">

    <div class="row">
      <div class="col-md-8">
        <p style="margin:0;">
          <b>Evaluation Period:</b> <?php echo h($period['period_name'] ?? ''); ?>
          <?php if(!empty($period['date_from']) || !empty($period['date_to'])): ?>
            <span class="text-muted">
              (<?php echo h($period['date_from'] ?? ''); ?> to <?php echo h($period['date_to'] ?? ''); ?>)
            </span>
          <?php endif; ?>
        </p>
      </div>
      <div class="col-md-4 text-right">
        <p style="margin:0;">
          <b>Evaluators:</b> <?php echo (int)($summary['evaluators'] ?? 0); ?><br>
          <b>Avg Score:</b> <?php echo number_format((float)($summary['avg_score_36'] ?? 0),2); ?> / 36<br>
          <b>Avg %:</b> <?php echo number_format((float)($summary['avg_percent'] ?? 0),2); ?>%
        </p>
      </div>
    </div>

    <hr>

    <?php if(count($evals) == 0): ?>
      <div class="alert alert-info" style="margin-bottom:0;">
        No submitted peer evaluations found for this employee in the selected period.
      </div>
    <?php else: ?>

      <?php foreach($evals as $index => $ev): ?>
        <?php
          $pid = (int)$ev['peer_eval_id'];
          $ans = $answersByEval[$pid] ?? [];

          // Compute totals for this evaluation
          $total = 0;
          foreach($questions as $qid => $qq){
            $total += (int)($ans[$qid] ?? 0);
          }
          $percent = ($total > 0) ? (($total/36)*100) : 0;
          $evaluatorLabel = 'Evaluator '.($index + 1);
        ?>

        <div class="box box-success">
          <div class="box-header with-border">
            <h3 class="box-title">
              <?php echo h($evaluatorLabel); ?>
            </h3>
            <div class="box-tools pull-right">
              <span class="label label-info">
                Score: <?php echo (int)$total; ?>/36 (<?php echo number_format($percent,2); ?>%)
              </span>
              <span class="text-muted" style="margin-left:8px;">
                <?php echo h($ev['submitted_at']); ?>
              </span>
            </div>
          </div>

          <div class="box-body">

            <table class="table table-bordered table-condensed">
              <thead>
                <tr>
                  <th style="width:60%;">Criteria</th>
                  <th class="text-center" style="width:10%;">Rating</th>
                  <th style="width:30%;">Details</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($questions as $qid => $qq): ?>
                  <?php $rate = (int)($ans[$qid] ?? 0); ?>
                  <tr>
                    <td>
                      <b><?php echo h($qq['category']); ?></b>
                      <div class="text-muted" style="font-size:12px;">
                        <?php echo h($qq['section']); ?>
                      </div>
                    </td>
                    <td class="text-center">
                      <span class="label label-<?php echo ($rate>=3 ? 'success' : ($rate==2 ? 'warning' : 'danger')); ?>">
                        <?php echo $rate; ?>
                      </span>
                    </td>
                    <td>
                      <small><?php echo h($qq['description']); ?></small>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <div class="form-group" style="margin-top:10px;">
              <label>Overall Performance Comment</label>
              <div class="well well-sm" style="margin-bottom:0;">
                <?php echo nl2br(h($ev['overall_comment'] ?? '')); ?>
              </div>
            </div>

          </div>
        </div>

      <?php endforeach; ?>

    <?php endif; ?>

  </div>
</div>

</section>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<style>
@media print {
  .main-header,
  .main-sidebar,
  .content-header .breadcrumb,
  .btn,
  .box-tools {
    display:none !important;
  }
  .content-wrapper,
  .wrapper {
    margin:0 !important;
    padding:0 !important;
  }
}
</style>

</body>
</html>