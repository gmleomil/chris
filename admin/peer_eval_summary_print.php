<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$eval_period_id = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$emp_id         = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : 0;

if($eval_period_id <= 0 || $emp_id <= 0){
  $_SESSION['error'] = "Missing parameters.";
  header("Location: peer_eval_results.php");
  exit();
}

$printedAt = date("Y-m-d H:i:s");

// --------------------
// Load Period
// --------------------
$stmtP = $conn->prepare("SELECT period_name, date_from, date_to
                         FROM tbl_eval_period
                         WHERE eval_period_id=? LIMIT 1");
$stmtP->bind_param("i",$eval_period_id);
$stmtP->execute();
$period = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

// --------------------
// Load Employee + Office
// --------------------
$stmtE = $conn->prepare("
  SELECT
    e.emp_code,
    CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
    e.emp_status,
    d.dsg_name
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

// --------------------
// Load Questions
// --------------------
$questions = [];
$q = $conn->query("SELECT question_id, section, category, description, sort_no
                   FROM tbl_peer_eval_question
                   WHERE is_active=1
                   ORDER BY sort_no ASC");
while($r = $q->fetch_assoc()){
  $questions[] = $r;
}

// --------------------
// Average per Question
// --------------------
$avgByQ = [];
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
$stmtQ->bind_param("ii",$eval_period_id,$emp_id);
$stmtQ->execute();
$resQ = $stmtQ->get_result();
while($row = $resQ->fetch_assoc()){
  $avgByQ[(int)$row['question_id']] = (float)$row['avg_rating'];
}
$stmtQ->close();

// --------------------
// Overall Summary (avg /36 and %)
// --------------------
$summary = ['evaluators'=>0,'avg_score_36'=>0,'avg_percent'=>0];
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
$stmtS->bind_param("ii",$eval_period_id,$emp_id);
$stmtS->execute();
$tmp = $stmtS->get_result()->fetch_assoc();
if($tmp) $summary = $tmp;
$stmtS->close();

$avgPercent = (float)($summary['avg_percent'] ?? 0);

// --------------------
// Minimal Overall Rating + Description
// --------------------
$ratingLabel = "UNACCEPTABLE";
$ratingDesc  = "Employee is unable or unwilling to perform required duties according to company standards; immediate improvement must be demonstrated.";

if($avgPercent >= 76){
  $ratingLabel = "EXCEEDS EXPECTATIONS";
  $ratingDesc  = "Employee consistently performs at a high level that exceeds expectations.";
}
elseif($avgPercent >= 51){
  $ratingLabel = "MEETS EXPECTATIONS";
  $ratingDesc  = "Employee satisfies all essential job requirements and may exceed expectations periodically.";
}
elseif($avgPercent >= 26){
  $ratingLabel = "NEEDS IMPROVEMENT";
  $ratingDesc  = "Employee consistently performs below required standards; training or corrective action is necessary.";
}

// --------------------
// Comments (bottom)
// --------------------
$comments = [];
$stmtC = $conn->prepare("
  SELECT overall_comment
  FROM tbl_peer_eval
  WHERE eval_period_id=?
    AND evaluatee_emp_id=?
    AND is_submitted=1
    AND overall_comment IS NOT NULL
    AND TRIM(overall_comment) <> ''
  ORDER BY submitted_at DESC
");
$stmtC->bind_param("ii",$eval_period_id,$emp_id);
$stmtC->execute();
$resC = $stmtC->get_result();
while($row = $resC->fetch_assoc()){
  $comments[] = $row['overall_comment'];
}
$stmtC->close();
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

  .muted{ color:#666; }

  .comments-box{
    border:1px solid #ddd; padding:10px; background:#fff;
    font-size:12px;
  }
  .comment-item{ margin:0 0 8px; }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper" style="background:#fff;">
    <section class="content-header no-print" style="margin-bottom:0;">
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="peer_eval_results.php?eval_period_id=<?php echo (int)$eval_period_id; ?>">Peer Evaluation Results</a></li>
        <li class="active">Overall Print</li>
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
        <div class="report-title">Peer-to-Peer Evaluation Summary</div>
        <div class="report-subtitle"><?php echo h($period['period_name'] ?? ''); ?></div>

        <!-- Meta -->
        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted"><b>Employee:</b> <?php echo h($emp['emp_name'] ?? ''); ?> (<?php echo h($emp['emp_code'] ?? ''); ?>)</div>
        </div>

        <div class="meta" style="margin-top:0;">
          <div><b>Office:</b> <?php echo h($emp['dsg_name'] ?? ''); ?></div>
          <div><b>Status:</b> <?php echo h($emp['emp_status'] ?? ''); ?></div>
        </div>

        <div class="section-title">A. Overall Rating per Criteria (Average)</div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:40%;">Criteria</th>
              <th style="width:12%;">Section</th>
              <th style="width:12%; text-align:center;">Avg Rating</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <?php if((int)($summary['evaluators'] ?? 0) <= 0): ?>
              <tr>
                <td colspan="4" class="text-center muted">No submitted evaluations found.</td>
              </tr>
            <?php else: ?>
              <?php foreach($questions as $qq):
                $qid = (int)$qq['question_id'];
                $avg = $avgByQ[$qid] ?? 0;
              ?>
                <tr>
                  <td><b><?php echo h($qq['category']); ?></b></td>
                  <td><?php echo h($qq['section']); ?></td>
                  <td style="text-align:center;"><b><?php echo number_format((float)$avg,2); ?></b> / 4.00</td>
                  <td><small><?php echo h($qq['description']); ?></small></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4" style="border:0; padding-top:10px;">
                <span class="muted">
                  No. of evaluators: <?php echo (int)($summary['evaluators'] ?? 0); ?>
                  &nbsp;|&nbsp;
                  Overall avg score: <?php echo number_format((float)($summary['avg_score_36'] ?? 0),2); ?>/36
                  &nbsp;|&nbsp;
                  Overall avg %: <?php echo number_format($avgPercent,2); ?>%
                </span>
              </td>
            </tr>
          </tfoot>
        </table>

        <!-- Minimal Overall Rating BEFORE comments -->
        <div class="section-title">IV. Overall Rating</div>

        <p style="font-size:13px; margin-bottom:4px;">
          <strong>Final Rating:</strong> <?php echo h($ratingLabel); ?>
        </p>

        <p style="font-size:12px; margin-bottom:4px;">
          <strong>Overall Percentage:</strong> <?php echo number_format($avgPercent,2); ?>%
          &nbsp;&nbsp;|&nbsp;&nbsp;
          <strong>Average Score:</strong> <?php echo number_format((float)($summary['avg_score_36'] ?? 0),2); ?> / 36
          &nbsp;&nbsp;|&nbsp;&nbsp;
          <strong>No. of Evaluators:</strong> <?php echo (int)($summary['evaluators'] ?? 0); ?>
        </p>

        <p style="font-size:12px; margin-bottom:10px;">
          <?php echo h($ratingDesc); ?>
        </p>

        <div class="section-title">B. Overall Performance Comments</div>

        <div class="comments-box">
          <?php if(empty($comments)): ?>
            <div class="muted">No comments provided.</div>
          <?php else: ?>
            <?php foreach($comments as $c): ?>
              <div class="comment-item">• <?php echo nl2br(h($c)); ?></div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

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
  window.print(); // auto print (optional)
});
</script>
</body>
</html>