<?php
include 'includes/session.php';

if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: emp_login.php");
  exit();
}

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$emp_id = (int)$_SESSION['emp_id'];
$my_dsg_id = (int)($user['dsg_id'] ?? 0);

$eval_period_id   = isset($_GET['eval_period_id']) ? (int)$_GET['eval_period_id'] : 0;
$evaluatee_emp_id = isset($_GET['evaluatee_emp_id']) ? (int)$_GET['evaluatee_emp_id'] : 0;
$isView           = isset($_GET['view']);

if($eval_period_id <= 0 || $evaluatee_emp_id <= 0){
  $_SESSION['error'] = "Invalid evaluation request.";
  header("Location: peer_eval_list.php");
  exit();
}

if($evaluatee_emp_id === $emp_id){
  $_SESSION['error'] = "You cannot evaluate yourself.";
  header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
  exit();
}

if($my_dsg_id <= 0){
  $_SESSION['error'] = "Your office/department is not set. Please contact HR/MIS.";
  header("Location: employee_dashboard.php");
  exit();
}

// Validate active period
$stmtP = $conn->prepare("
  SELECT eval_period_id, period_name, date_from, date_to
  FROM tbl_eval_period
  WHERE eval_period_id=? AND is_active=1
  LIMIT 1
");
$stmtP->bind_param("i", $eval_period_id);
$stmtP->execute();
$period = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

if(!$period){
  $_SESSION['error'] = "Evaluation period is not active.";
  header("Location: peer_eval_list.php");
  exit();
}

// Validate assigned record must already exist
$stmtCheck = $conn->prepare("
  SELECT peer_eval_id, is_submitted, dsg_id, submitted_at, overall_comment
  FROM tbl_peer_eval
  WHERE eval_period_id=?
    AND evaluator_emp_id=?
    AND evaluatee_emp_id=?
  LIMIT 1
");
$stmtCheck->bind_param("iii", $eval_period_id, $emp_id, $evaluatee_emp_id);
$stmtCheck->execute();
$existing = $stmtCheck->get_result()->fetch_assoc();
$stmtCheck->close();

if(!$existing){
  $_SESSION['error'] = "You are not assigned to evaluate this employee.";
  header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
  exit();
}

$peer_eval_id = (int)$existing['peer_eval_id'];
$isSubmitted  = ((int)($existing['is_submitted'] ?? 0) === 1);

// Load evaluatee info
$stmtE = $conn->prepare("
  SELECT
    e.emp_id,
    e.emp_code,
    e.emp_first_name,
    e.emp_last_name,
    e.emp_status,
    e.is_active,
    e.dsg_id,
    d.dsg_name
  FROM tbl_employee e
  LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
  WHERE e.emp_id=?
  LIMIT 1
");
$stmtE->bind_param("i", $evaluatee_emp_id);
$stmtE->execute();
$evaluatee = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

if(!$evaluatee || trim((string)$evaluatee['is_active']) !== 'Active'){
  $_SESSION['error'] = "Assigned employee is not active or no longer available.";
  header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
  exit();
}

// CSRF
if(empty($_SESSION['csrf_token'])){
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Existing comment
$existingComment = (string)($existing['overall_comment'] ?? '');

// Existing answers
$existingAnswers = []; // question_id => rating_value
if($peer_eval_id > 0){
  $stmtA = $conn->prepare("
    SELECT question_id, rating_value
    FROM tbl_peer_eval_answer
    WHERE peer_eval_id=?
  ");
  $stmtA->bind_param("i", $peer_eval_id);
  $stmtA->execute();
  $rsA = $stmtA->get_result();
  while($r = $rsA->fetch_assoc()){
    $existingAnswers[(int)$r['question_id']] = (int)$r['rating_value'];
  }
  $stmtA->close();
}

// HANDLE SUBMIT
if(isset($_POST['submit_eval']) && !$isSubmitted){

  if(!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')){
    $_SESSION['error'] = "Invalid CSRF token.";
    header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
    exit();
  }

  // Re-check assignment before saving
  $stmtRecheck = $conn->prepare("
    SELECT peer_eval_id, is_submitted
    FROM tbl_peer_eval
    WHERE peer_eval_id=?
      AND eval_period_id=?
      AND evaluator_emp_id=?
      AND evaluatee_emp_id=?
    LIMIT 1
  ");
  $stmtRecheck->bind_param("iiii", $peer_eval_id, $eval_period_id, $emp_id, $evaluatee_emp_id);
  $stmtRecheck->execute();
  $recheck = $stmtRecheck->get_result()->fetch_assoc();
  $stmtRecheck->close();

  if(!$recheck){
    $_SESSION['error'] = "Assigned evaluation record was not found.";
    header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
    exit();
  }

  if((int)$recheck['is_submitted'] === 1){
    $_SESSION['error'] = "This evaluation has already been submitted.";
    header("Location: peer_eval_form.php?eval_period_id=".$eval_period_id."&evaluatee_emp_id=".$evaluatee_emp_id."&view=1");
    exit();
  }

  $overall_comment = trim($_POST['overall_comment'] ?? '');

  $conn->begin_transaction();

  try{

    // Load active question IDs
    $questionIds = [];
    $q = $conn->query("
      SELECT question_id
      FROM tbl_peer_eval_question
      WHERE is_active=1
      ORDER BY sort_no ASC
    ");
    while($r = $q->fetch_assoc()){
      $questionIds[] = (int)$r['question_id'];
    }

    if(empty($questionIds)){
      throw new Exception("No active evaluation questions found.");
    }

    // Update assigned header only, do not create new one
    $stmtUpd = $conn->prepare("
      UPDATE tbl_peer_eval
      SET is_submitted=1,
          submitted_at=NOW(),
          overall_comment=?
      WHERE peer_eval_id=?
        AND eval_period_id=?
        AND evaluator_emp_id=?
        AND evaluatee_emp_id=?
        AND is_submitted=0
    ");
    $stmtUpd->bind_param("siiii", $overall_comment, $peer_eval_id, $eval_period_id, $emp_id, $evaluatee_emp_id);
    if(!$stmtUpd->execute()){
      throw new Exception("Failed to update evaluation header.");
    }

    if($stmtUpd->affected_rows <= 0){
      $stmtUpd->close();
      throw new Exception("This evaluation may have already been submitted or is no longer valid.");
    }
    $stmtUpd->close();

    // Remove old answers if any draft-like data exists
    $stmtDel = $conn->prepare("DELETE FROM tbl_peer_eval_answer WHERE peer_eval_id=?");
    $stmtDel->bind_param("i", $peer_eval_id);
    $stmtDel->execute();
    $stmtDel->close();

    // Save answers
    $stmtAns = $conn->prepare("
      INSERT INTO tbl_peer_eval_answer
      (peer_eval_id, question_id, rating_value)
      VALUES (?,?,?)
    ");

    foreach($questionIds as $qid){
      $rating = isset($_POST['rating'][$qid]) ? (int)$_POST['rating'][$qid] : 0;

      if($rating < 1 || $rating > 4){
        throw new Exception("All questions must be rated from 1 to 4.");
      }

      $stmtAns->bind_param("iii", $peer_eval_id, $qid, $rating);
      if(!$stmtAns->execute()){
        throw new Exception("Failed saving answers.");
      }
    }
    $stmtAns->close();

    $conn->commit();

    $_SESSION['success'] = "Evaluation submitted successfully.";
    header("Location: peer_eval_list.php?eval_period_id=".$eval_period_id);
    exit();

  } catch(Exception $e){
    $conn->rollback();
    $_SESSION['error'] = $e->getMessage();
  }
}

// Load full question list
$questions = [];
$q = $conn->query("
  SELECT *
  FROM tbl_peer_eval_question
  WHERE is_active=1
  ORDER BY sort_no ASC
");
while($r = $q->fetch_assoc()){
  $questions[] = $r;
}

include 'includes/header.php';
?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
<?php include 'includes/navbar.php'; ?>

<div class="content-wrapper">
<div class="container">

<section class="content-header">
  <h1>Peer Evaluation Form</h1>
  <ol class="breadcrumb">
    <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
    <li><a href="peer_eval_list.php?eval_period_id=<?php echo (int)$eval_period_id; ?>">Peer Evaluation</a></li>
    <li class="active">Form</li>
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
      Evaluating:
      <b><?php echo h($evaluatee['emp_first_name'].' '.$evaluatee['emp_last_name']); ?></b>
      <?php if(!empty($evaluatee['emp_code'])): ?>
        <small class="text-muted">(<?php echo h($evaluatee['emp_code']); ?>)</small>
      <?php endif; ?>
    </h3>

    <div class="pull-right text-muted" style="padding-top:2px;">
      Period: <?php echo h($period['period_name']); ?>
    </div>
  </div>

  <div class="box-body">

    <div class="alert alert-info">
      <b>Assigned Evaluation</b><br>
      You may only evaluate employees assigned to you for this period.
      <?php if(!empty($evaluatee['dsg_name'])): ?>
        <br><span class="text-muted">Office: <?php echo h($evaluatee['dsg_name']); ?></span>
      <?php endif; ?>
    </div>

    <form method="POST" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_token']); ?>">

      <table class="table table-bordered">
        <thead>
          <tr>
            <th>Criteria</th>
            <th class="text-center">4</th>
            <th class="text-center">3</th>
            <th class="text-center">2</th>
            <th class="text-center">1</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($questions as $qq):
            $qid = (int)$qq['question_id'];
            $saved = $existingAnswers[$qid] ?? 0;
          ?>
          <tr>
            <td>
              <b><?php echo h($qq['category']); ?></b><br>
              <small><?php echo h($qq['description']); ?></small>
            </td>

            <?php for($i=4; $i>=1; $i--): ?>
              <td class="text-center">
                <input type="radio"
                       name="rating[<?php echo $qid; ?>]"
                       value="<?php echo $i; ?>"
                       <?php echo ($saved === $i) ? 'checked' : ''; ?>
                       <?php echo ($isSubmitted || $isView) ? 'disabled' : 'required'; ?>>
              </td>
            <?php endfor; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="form-group" style="margin-top:20px;">
        <label><b>Overall Performance Comment</b></label>
        <textarea name="overall_comment"
                  class="form-control"
                  rows="4"
                  <?php echo ($isSubmitted || $isView) ? 'readonly' : ''; ?>
                  placeholder="Provide your overall assessment of this employee's performance..."><?php echo h($existingComment); ?></textarea>
        <p class="text-muted" style="font-size:12px; margin-top:6px;">
          Please provide constructive and professional feedback.
        </p>
      </div>

      <?php if(!$isSubmitted && !$isView): ?>
        <div class="text-right">
          <button type="submit" name="submit_eval" class="btn btn-primary">
            <i class="fa fa-check"></i> Submit Evaluation
          </button>
          <a href="peer_eval_list.php?eval_period_id=<?php echo (int)$eval_period_id; ?>" class="btn btn-default">
            Cancel
          </a>
        </div>
      <?php else: ?>
        <div class="alert alert-success" style="margin-bottom:0;">
          This evaluation has already been submitted.
        </div>
        <div class="text-right" style="margin-top:10px;">
          <a href="peer_eval_list.php?eval_period_id=<?php echo (int)$eval_period_id; ?>" class="btn btn-default">
            Back
          </a>
        </div>
      <?php endif; ?>

    </form>

  </div>
</div>

</section>

</div>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>