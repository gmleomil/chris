<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function hasTable($conn, $table){
    $t = $conn->real_escape_string($table);
    $q = $conn->query("SHOW TABLES LIKE '{$t}'");
    return ($q && $q->num_rows > 0);
}

function ratingLabel($avg){
    $avg = (float)$avg;
    if ($avg >= 4.1) return 'Excellent';
    if ($avg >= 3.1) return 'Good';
    if ($avg >= 2.1) return 'Fair';
    return 'Failed';
}

function ratingDescription($avg){
    $avg = (float)$avg;
    if ($avg >= 4.1) {
        return 'Performance is excellent. The teacher consistently demonstrates outstanding effectiveness in classroom management, teaching delivery, communication, assessment, and overall learning experience.';
    }
    if ($avg >= 3.1) {
        return 'Performance is good. The teacher demonstrates satisfactory to above-average effectiveness and meets expected standards in delivering instruction and facilitating student learning.';
    }
    if ($avg >= 2.1) {
        return 'Performance is fair. The teacher shows acceptable performance in several areas, but improvement is needed in some aspects of teaching and student engagement.';
    }
    return 'Performance is below acceptable standards. Immediate improvement is needed in teaching effectiveness, communication, classroom environment, and overall student learning experience.';
}

$period_id = isset($_GET['period_id']) ? (int)$_GET['period_id'] : 0;
$emp_id    = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : 0;
$mode      = isset($_GET['mode']) ? trim($_GET['mode']) : 'summary'; // summary | overall

if($period_id <= 0 || $emp_id <= 0){
    $_SESSION['error'] = "Missing parameters.";
    header("Location: evaluation_admin.php");
    exit();
}

$printedAt = date("Y-m-d H:i:s");

$requiredTables = [
    'tbl_period',
    'tbl_students_grades',
    'tbl_class_schedule',
    'tbl_subject',
    'tbl_employee',
    'tbl_teacher_evaluation',
    'tbl_teacher_evaluation_answers',
    'tbl_evaluation_questions'
];

foreach ($requiredTables as $tbl) {
    if (!hasTable($conn, $tbl)) {
        die("Required table missing: ".h($tbl));
    }
}

/* --------------------
   Load Period
-------------------- */
$stmtP = $conn->prepare("
    SELECT period_id, period_name, period_semester, CONCAT(period_name, ' - ', period_semester) AS period_label
    FROM tbl_period
    WHERE period_id=? LIMIT 1
");
$stmtP->bind_param("i",$period_id);
$stmtP->execute();
$period = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

/* --------------------
   Load Teacher
-------------------- */
$stmtE = $conn->prepare("
  SELECT
    emp_id,
    emp_code,
    CONCAT(emp_last_name, ', ', emp_first_name) AS emp_name,
    email,
    contact_no
  FROM tbl_employee
  WHERE emp_id=? LIMIT 1
");
$stmtE->bind_param("i",$emp_id);
$stmtE->execute();
$emp = $stmtE->get_result()->fetch_assoc();
$stmtE->close();

if(!$emp){
    $_SESSION['error'] = "Teacher not found.";
    header("Location: evaluation_admin.php?period_id=".$period_id);
    exit();
}

/* --------------------
   Overall Summary
-------------------- */
$summary = ['assigned'=>0,'submitted'=>0,'pending'=>0,'avg_rating'=>0];

$stmtS = $conn->prepare("
    SELECT COUNT(DISTINCT sg.sg_id) AS total_assigned
    FROM tbl_students_grades sg
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    WHERE sg.sg_period_id = ?
      AND cs.csemp_id = ?
");
$stmtS->bind_param("ii",$period_id,$emp_id);
$stmtS->execute();
$tmp = $stmtS->get_result()->fetch_assoc();
$summary['assigned'] = (int)($tmp['total_assigned'] ?? 0);
$stmtS->close();

$stmtS = $conn->prepare("
    SELECT COUNT(DISTINCT te.sg_id) AS total_submitted
    FROM tbl_teacher_evaluation te
    INNER JOIN tbl_students_grades sg ON sg.sg_id = te.sg_id
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    WHERE sg.sg_period_id = ?
      AND cs.csemp_id = ?
");
$stmtS->bind_param("ii",$period_id,$emp_id);
$stmtS->execute();
$tmp = $stmtS->get_result()->fetch_assoc();
$summary['submitted'] = (int)($tmp['total_submitted'] ?? 0);
$stmtS->close();

$summary['pending'] = max(0, $summary['assigned'] - $summary['submitted']);

$stmtS = $conn->prepare("
    SELECT AVG(ans.rating) AS avg_rating
    FROM tbl_teacher_evaluation_answers ans
    INNER JOIN tbl_teacher_evaluation te ON te.eval_id = ans.eval_id
    INNER JOIN tbl_students_grades sg ON sg.sg_id = te.sg_id
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    WHERE sg.sg_period_id = ?
      AND cs.csemp_id = ?
");
$stmtS->bind_param("ii",$period_id,$emp_id);
$stmtS->execute();
$tmp = $stmtS->get_result()->fetch_assoc();
$summary['avg_rating'] = (float)($tmp['avg_rating'] ?? 0);
$stmtS->close();

$overallLabel = ratingLabel($summary['avg_rating']);
$overallDesc  = ratingDescription($summary['avg_rating']);

/* --------------------
   Subject Summary
-------------------- */
$subjectRows = [];
$stmt = $conn->prepare("
    SELECT
        sub.subject_code,
        sub.subject_description,
        COUNT(DISTINCT sg.sg_id) AS assigned_count,
        COUNT(DISTINCT te.sg_id) AS submitted_count,
        AVG(ans.rating) AS avg_rating
    FROM tbl_students_grades sg
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    INNER JOIN tbl_subject sub ON sub.subject_id = cs.cssubject_id
    LEFT JOIN tbl_teacher_evaluation te ON te.sg_id = sg.sg_id
    LEFT JOIN tbl_teacher_evaluation_answers ans ON ans.eval_id = te.eval_id
    WHERE sg.sg_period_id = ?
      AND cs.csemp_id = ?
    GROUP BY sub.subject_code, sub.subject_description
    ORDER BY sub.subject_code ASC, sub.subject_description ASC
");
$stmt->bind_param("ii",$period_id,$emp_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    $row['assigned_count']  = (int)$row['assigned_count'];
    $row['submitted_count'] = (int)$row['submitted_count'];
    $row['pending_count']   = max(0, $row['assigned_count'] - $row['submitted_count']);
    $row['avg_rating']      = $row['avg_rating'] !== null ? (float)$row['avg_rating'] : 0;
    $row['result']          = ratingLabel($row['avg_rating']);
    $subjectRows[] = $row;
}
$stmt->close();

/* --------------------
   Section Summary
-------------------- */
$sectionRows = [];
$stmt = $conn->prepare("
    SELECT
        q.section_name,
        AVG(ans.rating) AS avg_rating,
        COUNT(ans.answer_id) AS total_answers
    FROM tbl_teacher_evaluation_answers ans
    INNER JOIN tbl_teacher_evaluation te ON te.eval_id = ans.eval_id
    INNER JOIN tbl_evaluation_questions q ON q.question_id = ans.question_id
    INNER JOIN tbl_students_grades sg ON sg.sg_id = te.sg_id
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    WHERE sg.sg_period_id = ?
      AND cs.csemp_id = ?
    GROUP BY q.section_name
    ORDER BY q.section_name ASC
");
$stmt->bind_param("ii",$period_id,$emp_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
    $row['avg_rating']   = $row['avg_rating'] !== null ? (float)$row['avg_rating'] : 0;
    $row['total_answers']= (int)$row['total_answers'];
    $row['result']       = ratingLabel($row['avg_rating']);
    $row['description']  = ratingDescription($row['avg_rating']);
    $sectionRows[] = $row;
}
$stmt->close();

/* --------------------
   Comments
-------------------- */
$comments = [];
$stmtC = $conn->prepare("
    SELECT te.comments
    FROM tbl_teacher_evaluation te
    INNER JOIN tbl_students_grades sg ON sg.sg_id = te.sg_id
    INNER JOIN tbl_class_schedule cs ON cs.class_schedule_id = sg.sg_class_id
    WHERE sg.sg_period_id=?
      AND cs.csemp_id=?
      AND TRIM(COALESCE(te.comments,'')) <> ''
      AND LOWER(TRIM(COALESCE(te.comments,''))) NOT IN ('k', '.')
    ORDER BY te.submitted_at DESC
");
$stmtC->bind_param("ii",$period_id,$emp_id);
$stmtC->execute();
$resC = $stmtC->get_result();
while($row = $resC->fetch_assoc()){
    $comments[] = $row['comments'];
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
        <li><a href="evaluation_admin.php?period_id=<?php echo (int)$period_id; ?>">Evaluation Reports</a></li>
        <li class="active">Print</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <img src="ggggg.png" alt="Cronasia Foundation College Inc. logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <div class="report-title">Teacher Evaluation Summary Report</div>
        <div class="report-subtitle"><?php echo h($period['period_label'] ?? ''); ?></div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted"><b>Teacher:</b> <?php echo h($emp['emp_name'] ?? ''); ?> (<?php echo h($emp['emp_code'] ?? ''); ?>)</div>
        </div>

        <div class="meta" style="margin-top:0;">
          <div><b>Email:</b> <?php echo h($emp['email'] ?? ''); ?></div>
          <div><b>Contact No.:</b> <?php echo h($emp['contact_no'] ?? ''); ?></div>
        </div>

        <div class="section-title">A. Overall Result</div>

        <table class="table">
          <thead>
            <tr>
              <th style="width:15%;">Average</th>
              <th style="width:15%;">Result</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="text-align:center;"><b><?php echo number_format((float)$summary['avg_rating'],2); ?></b> / 5.00</td>
              <td style="text-align:center;"><b><?php echo h($overallLabel); ?></b></td>
              <td><?php echo h($overallDesc); ?></td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3" style="border:0; padding-top:10px;">
                <span class="muted">
                  Total assigned: <?php echo (int)$summary['assigned']; ?>
                  &nbsp;|&nbsp;
                  Total submitted: <?php echo (int)$summary['submitted']; ?>
                  &nbsp;|&nbsp;
                  Total pending: <?php echo (int)$summary['pending']; ?>
                </span>
              </td>
            </tr>
            <tr>
              <td colspan="3" style="border:0; padding-top:0;">
                <span class="muted">
                  Rating guide:
                  4.1 - 5.0 = Excellent
                  &nbsp;|&nbsp;
                  3.1 - 4.0 = Good
                  &nbsp;|&nbsp;
                  2.1 - 3.0 = Fair
                  &nbsp;|&nbsp;
                  0.0 - 2.0 = Failed
                </span>
              </td>
            </tr>
          </tfoot>
        </table>

        <?php if($mode !== 'overall'): ?>
          <div class="section-title">B. Subject Summary</div>

          <table class="table">
            <thead>
              <tr>
                <th style="width:15%;">Subject Code</th>
                <th>Subject Description</th>
                <th style="width:10%; text-align:center;">Assigned</th>
                <th style="width:10%; text-align:center;">Submitted</th>
                <th style="width:10%; text-align:center;">Pending</th>
                <th style="width:10%; text-align:center;">Average</th>
                <th style="width:10%; text-align:center;">Result</th>
              </tr>
            </thead>
            <tbody>
              <?php if(empty($subjectRows)): ?>
                <tr>
                  <td colspan="7" class="text-center muted">No subject summary found.</td>
                </tr>
              <?php else: ?>
                <?php foreach($subjectRows as $row): ?>
                  <tr>
                    <td><?php echo h($row['subject_code']); ?></td>
                    <td><?php echo h($row['subject_description']); ?></td>
                    <td style="text-align:center;"><?php echo number_format($row['assigned_count']); ?></td>
                    <td style="text-align:center;"><?php echo number_format($row['submitted_count']); ?></td>
                    <td style="text-align:center;"><?php echo number_format($row['pending_count']); ?></td>
                    <td style="text-align:center;"><?php echo number_format((float)$row['avg_rating'],2); ?></td>
                    <td style="text-align:center;"><?php echo h($row['result']); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>

          <div class="section-title">C. Section Summary</div>

          <table class="table">
            <thead>
              <tr>
                <th style="width:25%;">Section</th>
                <th style="width:10%; text-align:center;">Responses</th>
                <th style="width:10%; text-align:center;">Average</th>
                <th style="width:12%; text-align:center;">Result</th>
                <th>Description</th>
              </tr>
            </thead>
            <tbody>
              <?php if(empty($sectionRows)): ?>
                <tr>
                  <td colspan="5" class="text-center muted">No section summary found.</td>
                </tr>
              <?php else: ?>
                <?php foreach($sectionRows as $row): ?>
                  <tr>
                    <td><?php echo h($row['section_name']); ?></td>
                    <td style="text-align:center;"><?php echo number_format($row['total_answers']); ?></td>
                    <td style="text-align:center;"><b><?php echo number_format((float)$row['avg_rating'],2); ?></b> / 5.00</td>
                    <td style="text-align:center;"><?php echo h($row['result']); ?></td>
                    <td><?php echo h($row['description']); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>

          <div class="section-title">D. Comments</div>

          <div class="comments-box">
            <?php if(empty($comments)): ?>
              <div class="muted">No comments provided.</div>
            <?php else: ?>
              <?php foreach($comments as $c): ?>
                <div class="comment-item">• <?php echo nl2br(h($c)); ?></div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="section-title">B. Comments</div>

          <div class="comments-box">
            <?php if(empty($comments)): ?>
              <div class="muted">No comments provided.</div>
            <?php else: ?>
              <?php foreach($comments as $c): ?>
                <div class="comment-item">• <?php echo nl2br(h($c)); ?></div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>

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