<?php
  include 'includes/session.php'; 

  // --- Sanitize inputs ---
  $catid      = isset($_GET['category']) ? (int)$_GET['category'] : 0; // optional
  $uid        = isset($user['emp_id']) ? (int)$user['emp_id'] : 0;
  $class_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

  // PID = SEMESTER (period_id)
  $period_id  = isset($_POST['pid']) ? (int)$_POST['pid'] : (isset($_GET['pid']) ? (int)$_GET['pid'] : 0);

  // DIVID = prelim/midterm/finals division id
  $divid      = isset($_POST['period']) ? (int)$_POST['period'] : (isset($_GET['did']) ? (int)$_GET['did'] : 0);

  // --- Fetch division info safely (name like "Prelim/Midterm/Finals") ---
  $divs = ['id' => $divid, 'period_division' => ''];
  if ($divid > 0) {
    $sqldiv   = "SELECT id, period_division FROM tbl_period_div WHERE id = ?";
    $stmtDiv  = $conn->prepare($sqldiv);
    $stmtDiv->bind_param('i', $divid);
    $stmtDiv->execute();
    $resDiv   = $stmtDiv->get_result();
    if ($resDiv && $resDiv->num_rows > 0) {
      $divs = $resDiv->fetch_assoc();
    }
    $stmtDiv->close();
  }

  // --- (Optional) Fetch semester/period name if you have tbl_period ---
  $periodRow = ['period_name' => ''];
  if ($period_id > 0) {
    if ($stmtP = $conn->prepare("SELECT period_name FROM tbl_period WHERE period_id = ?")) {
      $stmtP->bind_param('i', $period_id);
      $stmtP->execute();
      $rP = $stmtP->get_result();
      if ($rP && $rP->num_rows > 0) $periodRow = $rP->fetch_assoc();
      $stmtP->close();
    }
  }

  // --- Fetch class code & subject safely ---
  $row1 = ['Code' => '', 'Subject' => ''];
  if ($class_id > 0) {
    $sql1   = "SELECT cs.class_schedule_code AS Code, s.subject_code AS Subject
               FROM tbl_class_schedule cs
               JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
               WHERE cs.class_schedule_id = ?";
    $stmt1  = $conn->prepare($sql1);
    $stmt1->bind_param('i', $class_id);
    $stmt1->execute();
    $result1 = $stmt1->get_result();
    if ($result1 && $result1->num_rows > 0) {
      $row1 = $result1->fetch_assoc();
    }
    $stmt1->close();
  }

  include 'includes/header.php';
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>
        PERMIT <?php echo htmlspecialchars($divs['period_division']); ?>
        <?php
          // show semester if available
          if (!empty($periodRow['period_name'])) {
            echo ' - ' . htmlspecialchars($periodRow['period_name']);
          }
          $titleRight = trim(($row1['Code'] ?? '').' - '.($row1['Subject'] ?? ''), ' -');
          if ($titleRight !== '') {
            echo ' ' . htmlspecialchars(' | '.$titleRight);
          }
        ?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php">Subjects Handled</a></li>
        <li><a href="#">Students</a></li>
        <li class="active">Permit Monitoring</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if (isset($_SESSION['error'])) {
          echo "<div class='alert alert-danger alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                  <h4><i class='icon fa fa-warning'></i> Error!</h4>" . $_SESSION['error'] . "</div>";
          unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
          echo "<div class='alert alert-success alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                  <h4><i class='icon fa fa-check'></i> Success!</h4>" . $_SESSION['success'] . "</div>";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-header with-border"></div>

            <a href="permit-print.php?id=<?php echo (int)$class_id;?>&pid=<?php echo (int)$period_id;?>&did=<?php echo (int)$divid;?>" target="_blank" class="btn btn-default btn-sm btn-flat">
              <i class="fa fa-print"></i> Permit Print
            </a>

            <div class="box-body">
              <?php
                // Optional summary count (strict: matching semester + division, non-empty permit)
                $total = 0;
                if ($period_id > 0 && $divid > 0 && $class_id > 0) {
                  $countSql = "SELECT COUNT(DISTINCT s.s_id_no) AS total
                               FROM tbl_student s
                               JOIN tbl_course c ON c.course_id = s.s_course_id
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
                               )";
                  $cstmt = $conn->prepare($countSql);
                  $cstmt->bind_param('iii', $period_id, $divid, $class_id);
                  $cstmt->execute();
                  $cres = $cstmt->get_result();
                  if ($cres && $cres->num_rows > 0) {
                    $total = (int)$cres->fetch_assoc()['total'];
                  }
                  $cstmt->close();
                }
              ?>
              <p><strong>Total with permit (semester & division):</strong> <?php echo (int)$total; ?></p>

              <table id="example1" class="table table-bordered">
                <thead>
                  <tr>
                    <th>ID number</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Year Level</th>
                    <th>Permit No.</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    if ($period_id > 0 && $divid > 0 && $class_id > 0) {
                      $sql = "SELECT DISTINCT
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

                      $stmt = $conn->prepare($sql);
                      $stmt->bind_param('iii', $period_id, $divid, $class_id);
                      $stmt->execute();
                      $result = $stmt->get_result();

                      while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                                <td>" . htmlspecialchars($row['s_id_no']) . "</td>
                                <td>" . htmlspecialchars($row['name']) . "</td>
                                <td>" . htmlspecialchars($row['course_code']) . "</td>
                                <td>" . htmlspecialchars($row['s_yr_lvl']) . "</td>
                                <td>" . htmlspecialchars($row['permit_no']) . "</td>
                              </tr>";
                      }
                      $stmt->close();
                    }
                  ?>
                </tbody>
              </table>
            </div><!-- /.box-body -->
          </div><!-- /.box -->
        </div>
      </div>
    </section>   
  </div>

  <?php include 'reset_modal.php'; ?>
  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>

</div>

<?php include 'includes/scripts.php'; ?>

<script>
  $(document).ready(function() {
    $('#resetexam').on('hide.bs.modal', function () {
      $(this).removeData('bs.modal');
    });
  });
</script>

</body>
</html>
