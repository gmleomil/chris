<?php
include 'includes/session.php';

// ------- Inputs (sanitized) -------
$class_id  = isset($_GET['id'])  ? (int)$_GET['id']  : 0;  // class_schedule_id
$period_id = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;  // semester / tbl_period.period_id
$did       = isset($_GET['did']) ? (int)$_GET['did'] : 0;  // division / tbl_period_div.id
$uid       = isset($user['emp_id']) ? (int)$user['emp_id'] : 0;

// ------- Fetch division info -------
$divs = ['period_division' => ''];
if ($did > 0) {
  if ($stmt = $conn->prepare("SELECT period_division FROM tbl_period_div WHERE id = ?")) {
    $stmt->bind_param('i', $did);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) $divs = $res->fetch_assoc();
    $stmt->close();
  }
}

// ------- Fetch semester/period name (optional, if you want to show it) -------
$periodRow = ['period_name' => '', 'period_semester' => ''];
if ($period_id > 0) {
  if ($stmt = $conn->prepare("SELECT period_name, period_semester FROM tbl_period WHERE period_id = ?")) {
    $stmt->bind_param('i', $period_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) $periodRow = $res->fetch_assoc();
    $stmt->close();
  }
}

// ------- Fetch class header info -------
$head = ['CODE' => '', 'Subject' => '', 'Desc' => '', 'period' => ''];
if ($class_id > 0) {
  $sql = "SELECT 
            cb.cb_code AS CODE,
            s.subject_code AS Subject,
            s.subject_description AS Descr,
            CONCAT(p.period_name, ' - ', p.period_semester) AS period
          FROM tbl_class_schedule cs
          JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
          JOIN tbl_period  p ON cs.csperiod_id   = p.period_id
          LEFT JOIN tbl_class_block cb ON cb.cb_id = cs.class_block_id
          WHERE cs.class_schedule_id = ?";
  if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $class_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) {
      $r = $res->fetch_assoc();
      $head['CODE']    = $r['CODE'] ?? '';
      $head['Subject'] = $r['Subject'] ?? '';
      $head['Desc']    = $r['Descr'] ?? '';
      $head['period']  = $r['period'] ?? '';
    }
    $stmt->close();
  }
}

// ------- Count total enrolled in this class (status = Enrolled) -------
$total_enrolled = 0;
$sqlCount = "SELECT COUNT(t1.sg_student_id) AS total
             FROM tbl_students_grades t1
             JOIN tbl_class_schedule t3 
               ON t1.sg_class_id = t3.class_schedule_id
              AND t3.csperiod_id = t1.sg_period_id
             WHERE t1.sg_class_id = ?
               AND t1.sg_grade_status = 'Enrolled'";
if ($stmt = $conn->prepare($sqlCount)) {
  $stmt->bind_param('i', $class_id);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res && $res->num_rows) {
    $row = $res->fetch_assoc();
    $total_enrolled = (int)$row['total'];
  }
  $stmt->close();
}

// ------- Fetch students WITH valid permit for this (period + division) and who are in this class -------
$rows = [];
$sqlList = "SELECT DISTINCT
              s.s_id_no,
              TRIM(CONCAT(
                s.s_ln, ', ', s.s_fn,
                IFNULL(CONCAT(' ', NULLIF(s.s_mn, '')), '')
              )) AS name,
              c.course_code,
              s.s_yr_lvl,
              st.permit_no
            FROM tbl_student s
            JOIN tbl_course  c ON c.course_id = s.s_course_id
            JOIN tbl_permit st
              ON st.student_id = s.s_id_no
             AND st.period_id  = ?
             AND st.div_id     = ?
             AND NULLIF(TRIM(st.permit_no), '') IS NOT NULL
            WHERE EXISTS (
              SELECT 1
              FROM tbl_students_grades sg
              WHERE sg.sg_student_id = s.s_id_no
                AND sg.sg_class_id    = ?
            )
            ORDER BY s.s_ln, s.s_fn";
if ($stmt = $conn->prepare($sqlList)) {
  $stmt->bind_param('iii', $period_id, $did, $class_id);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
  }
  $stmt->close();
}
$count_permit = count($rows);

// ------- Percentage -------
$percent = ($total_enrolled > 0) ? ($count_permit / $total_enrolled) * 100 : 0;

// Fix timezone for printed timestamp
date_default_timezone_set('Asia/Manila');
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php">Subjects Handled</a></li>
        <li class="active">Permit Print</li>
      </ol>
    </section>

    <section class="content">
      <style>
        h1, h2, h3, h5 { text-align: center; }
        .invoice { width: 100%; }
      </style>

      <div class="row">
        <div class="invoice p-3 mb-3">
          <div class="col-12">
            <h1 class="page-header">
              <img src="ggggg.png" width="80" height="80" style="position:absolute; left:110px; top:-25px;">
              <strong>Cronasia Foundation College Inc.</strong>
            </h1>
          </div>

          <h3 style="line-height:10px;">
            <?php echo htmlspecialchars($divs['period_division'] ?? ''); ?> Permit 
            <?php 
              $periodLabel = $head['period'] ?: (trim(($periodRow['period_name'] ?? '').' - '.($periodRow['period_semester'] ?? ''), ' -'));
              if (!empty($periodLabel)) {
                echo ' - ' . htmlspecialchars($periodLabel);
              }
            ?>
          </h3>
          <h3>
            <?php
              $hdr = trim(($head['CODE'] ?? '').' - '.($head['Subject'] ?? '').' - '.($head['Desc'] ?? ''), ' -');
              echo htmlspecialchars($hdr);
            ?>
          </h3>
        </div>

        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <h4>Date Printed: <?php echo date("Y-m-d H:i:s"); ?></h4>

              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>ID number</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Year Level</th>
                    <th>Permit No.</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($rows)): ?>
                    <tr>
                      <td colspan="6" style="text-align:center;">No students with valid permits for this semester & division.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($row['s_id_no']); ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['course_code']); ?></td>
                        <td><?php echo htmlspecialchars($row['s_yr_lvl']); ?></td>
                        <td><?php echo htmlspecialchars($row['permit_no']); ?></td>
                        <td></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div><!-- /.box-body -->
          </div><!-- /.box -->
        </div><!-- /.col -->
      </div><!-- /.row -->

      <div class="row">
        <div class="col-6">
          <h4><strong>Total number of permits:</strong> <?php echo (int)$count_permit; ?></h4>
          <h4><strong>Total number of enrolled:</strong> <?php echo (int)$total_enrolled; ?></h4>
          <h4><strong>Total Percentage of permit:</strong> <?php echo number_format($percent, 2); ?>%</h4>
        </div>
        <div class="col-6">
          <h4><strong>Instructor:</strong></h4>
          <h4 style="margin-top:30px;">
            <?php echo htmlspecialchars(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?>
          </h4>
        </div>
      </div>
    </section>
  </div>

  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>

<script>
  // Auto-print on load
  window.addEventListener('load', function() { window.print(); });
</script>

<?php include 'includes/scripts.php'; ?>

</body>
</html>
