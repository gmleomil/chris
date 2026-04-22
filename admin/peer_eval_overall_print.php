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
$stmtP = $conn->prepare("SELECT period_name, date_from, date_to FROM tbl_eval_period WHERE eval_period_id=? LIMIT 1");
$stmtP->bind_param("i",$eval_period_id);
$stmtP->execute();
$period = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

// Employee info + office
$stmtE = $conn->prepare("
  SELECT e.emp_code, e.emp_first_name, e.emp_last_name, d.dsg_name, e.dsg_id
  FROM tbl_employee e
  LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
  WHERE e.emp_id=? LIMIT 1
");
$stmtE->bind_param("i",$emp_id);
$stmtE->execute();
$emp = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

if(!$emp){
  $_SESSION['error'] = "Employee not found.";
  header("Location: peer_eval_results.php?eval_period_id=".$eval_period_id);
  exit();
}

// Load questions (for consistent order)
$questions = [];
$q = $conn->query("SELECT question_id, section, category, description, sort_no
                   FROM tbl_peer_eval_question
                   WHERE is_active=1
                   ORDER BY sort_no ASC");
while($r = $q->fetch_assoc()){
  $questions[] = $r;
}

// Summary per question (AVG rating per criteria)
$avgByQ = []; // question_id => avg_rating
$stmtQ = $conn->prepare("
  SELECT
    a.question_id,
    AVG(a.rating_value) AS avg_rating
  FROM tbl_peer_eval pe
  JOIN tbl_peer_eval_answer a ON a.peer_eval_id = pe.peer_eval_id
  WHERE pe.eval_period_id=?
    AND pe.evaluatee_emp_id=?
    AND pe.is_submitted=1
  GROUP BY a.question_id
");
$stmtQ->bind_param("ii", $eval_period_id, $emp_id);
$stmtQ->execute();
$rsQ = $stmtQ->get_result();
while($row = $rsQ->fetch_assoc()){
  $avgByQ[(int)$row['question_id']] = (float)$row['avg_rating'];
}
$stmtQ->close();

// Overall summary
$summary = [
  'evaluators' => 0,
  'avg_score_36' => 0,
  'avg_percent' => 0
];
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
if($tmp) $summary = $tmp;
$stmtS->close();

// Comments list (last part)
$comments = [];
$stmtC = $conn->prepare("
  SELECT
    pe.submitted_at,
    pe.overall_comment,
    ev.emp_code AS evaluator_code,
    CONCAT(ev.emp_first_name,' ',ev.emp_last_name) AS evaluator_name
  FROM tbl_peer_eval pe
  JOIN tbl_employee ev ON ev.emp_id = pe.evaluator_emp_id
  WHERE pe.eval_period_id=?
    AND pe.evaluatee_emp_id=?
    AND pe.is_submitted=1
    AND (pe.overall_comment IS NOT NULL AND TRIM(pe.overall_comment) <> '')
  ORDER BY pe.submitted_at DESC
");
$stmtC->bind_param("ii", $eval_period_id, $emp_id);
$stmtC->execute();
$rsC = $stmtC->get_result();
while($row = $rsC->fetch_assoc()){
  $comments[] = $row;
}
$stmtC->close();

?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">
<section class="content-header">
  <h1>Peer Evaluation Summary Print</h1>
  <ol class="breadcrumb">
    <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
    <li><a href="peer_eval_results.php?eval_period_id=<?php echo (int)$eval_period_id; ?>">Peer Results</a></li>
    <li class="active">Overall Print</li>
  </ol>
</section>

<section class="content">

<div class="box box-primary">
  <div class="box-header with-border">
    <h3 class="box-title">
      <?php echo h($emp['emp_code']); ?> - <?php echo h($emp['emp_first_name'].' '.$emp['emp_last_name']); ?>
      <small class="text-muted">| <?php echo h($emp['dsg_name'] ?? ''); ?></small>
    </h3>

    <div class="box-tools pull-right">
      <a href="peer_eval_details.php?eval_period_id=<?php echo (int)$eval_period_id; ?>&emp_id=<?php echo (int)$emp_id; ?>"
         class="btn btn-default btn-sm">
        <i class="fa fa-arrow-left"></i> Back to Details
      </a>
      <button class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="fa fa-print"></i> Print
      </button>
    </div>
  </div>

  <div class="box-body">

    <!-- Header info -->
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
        <p style="margin:0;">
          <b>Office:</b> <?php echo h($emp['dsg_name'] ?? ''); ?>
        </p>
      </div>
      <div class="col-md-4 text-right">
        <p style="margin:0;">
          <b>No. of Evaluators:</b> <?php echo (int)($summary['evaluators'] ?? 0); ?><br>
          <b>Overall Avg Score:</b> <?php echo number_format((float)($summary['avg_score_36'] ?? 0),2); ?> / 36<br>
          <b>Overall Avg %:</b> <?php echo number_format((float)($summary['avg_percent'] ?? 0),2); ?>%
        </p>
      </div>
    </div>

    <hr>

    <!-- Overall per-criteria table -->
    <h4 style="margin-top:0;">Overall Rating per Criteria</h4>
    <table class="table table-bordered table-condensed">
      <thead>
        <tr>
          <th style="width:55%;">Criteria</th>
          <th style="width:10%;" class="text-center">Avg Rating</th>
          <th style="width:35%;">Description</th>
        </tr>
      </thead>
      <tbody>
        <?php if((int)($summary['evaluators'] ?? 0) <= 0): ?>
          <tr>
            <td colspan="3" class="text-center text-muted">No submitted evaluations found.</td>
          </tr>
        <?php else: ?>
          <?php foreach($questions as $qq):
            $qid = (int)$qq['question_id'];
            $avg = $avgByQ[$qid] ?? 0;
            $labelClass = ($avg >= 3.00) ? 'label-success' : (($avg >= 2.00) ? 'label-warning' : 'label-danger');
          ?>
          <tr>
            <td>
              <b><?php echo h($qq['category']); ?></b>
              <div class="text-muted" style="font-size:12px;"><?php echo h($qq['section']); ?></div>
            </td>
            <td class="text-center">
              <span class="label <?php echo $labelClass; ?>" style="font-size:12px;">
                <?php echo number_format((float)$avg,2); ?> / 4.00
              </span>
            </td>
            <td><small><?php echo h($qq['description']); ?></small></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <hr>

    <!-- Comments section LAST -->
    <h4>Overall Performance Comments</h4>

    <?php if(count($comments) === 0): ?>
      <div class="alert alert-info" style="margin-bottom:0;">
        No comments provided by evaluators.
      </div>
    <?php else: ?>
      <?php foreach($comments as $c): ?>
        <div class="well well-sm" style="margin-bottom:10px;">
          <div class="text-muted" style="font-size:12px; margin-bottom:6px;">
            <b>Evaluator:</b> <?php echo h(($c['evaluator_code'] ?? '').' - '.($c['evaluator_name'] ?? '')); ?>
            &nbsp; | &nbsp;
            <b>Date:</b> <?php echo h($c['submitted_at'] ?? ''); ?>
          </div>
          <div><?php echo nl2br(h($c['overall_comment'] ?? '')); ?></div>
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
  .main-header, .main-sidebar, .content-header .breadcrumb, .btn, .box-tools { display:none !important; }
  .content-wrapper, .wrapper { margin:0 !important; padding:0 !important; }
  .box { border:0 !important; }
}
</style>

</body>
</html>