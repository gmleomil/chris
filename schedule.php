<?php include 'includes/session.php'; ?>
<?php
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit();
}

$stuid = $student['s_id_no'];

// Get latest enrolled period (prepared)
$stmt = $conn->prepare("
    SELECT e.eperiod_id, CONCAT(p.period_name,' - ',p.period_semester) AS period
    FROM tbl_enrollment e
    JOIN tbl_period p ON e.eperiod_id = p.period_id
    WHERE e.estudent_id = ?
    ORDER BY e.enrollment_id DESC
    LIMIT 1
");
$stmt->bind_param("s", $stuid);
$stmt->execute();
$periodrow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$periodrow) {
    $_SESSION['error'] = 'No enrollment period found.';
    header('Location: home.php');
    exit();
}

$periodid = (int)$periodrow['eperiod_id'];

// Student info (prepared)
$stmt = $conn->prepare("SELECT * FROM tbl_student WHERE s_id_no = ? LIMIT 1");
$stmt->bind_param("s", $stuid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT s.*, c.*
    FROM tbl_student s
    JOIN tbl_course c ON s.s_course_id = c.course_id
    WHERE s.s_id_no = ?
    LIMIT 1
");
$stmt->bind_param("s", $stuid);
$stmt->execute();
$student1 = $stmt->get_result()->fetch_assoc();
$stmt->close();

?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<style>
div.f { font-size: 120%; }
.responsive {
  width: 40px;
  height: 40px;
  display: block;
  margin-left: 280px;
  margin-right: auto;
}
h3 { text-align: center; }
</style>

<div class="wrapper">
<?php include 'includes/navbar.php'; ?>

<div class="content-wrapper">
  <div class="container">
    <section class="content">

      <?php
      if (isset($_SESSION['error'])) {
          echo "<div class='alert alert-danger alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-warning'></i> Error!</h4>{$_SESSION['error']}
                </div>";
          unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
          echo "<div class='alert alert-success alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-check'></i> Success!</h4>{$_SESSION['success']}
                </div>";
          unset($_SESSION['success']);
      }
      ?>

      <div class="invoice p-3 mb-3">
        <div class="row">
          <div class="col-12">
            <h3>
              <strong>Cronasia Foundation College Inc.</strong><br>
              SCHEDULE OF SUBJECTS
            </h3>
          </div>
        </div>

        <div class="row invoice-info">
          <div class="col-sm-4 invoice-col">
            <address>
              <strong>Name of Student: </strong><?php echo htmlspecialchars($student['s_fn'].' '.$student['s_ln']); ?><br>
              <strong>ID Number: </strong><?php echo htmlspecialchars($student['s_id_no']); ?><br>
              <strong>Course/Year Level: </strong><?php echo htmlspecialchars(($student1['course_code'] ?? '').' - '.($student1['s_yr_lvl'] ?? '')); ?><br>
              <strong>Academic Year: </strong><?php echo htmlspecialchars($periodrow['period']); ?><br>
            </address>
          </div>
        </div>

        <div class="col-6">
          <p class="lead">Motivation:</p>
          <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
            "You may encounter many defeats, but you must not be defeated..." —Maya Angelou
          </p>
        </div>

        <div class="row">
          <div class="col-12 table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Class</th>
                  <th>Code</th>
                  <th>Description</th>
                  <th>Day</th>
                  <th>Time</th>
                  <th>Units</th>
                  <th>Teacher</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
              <?php
              // Subjects enrolled (prepared)
              $stmt = $conn->prepare("
                SELECT
                  cs.class_schedule_id AS ClassSchedule_ID,
                  cb.cb_code AS Class,
                  s.subject_code AS SubjectCode,
                  s.subject_description AS SubjectDesc,
                  s.subject_units AS Units,
                  ds.ds_code AS Days,
                  cs.time_start_schedule AS StartTime,
                  cs.time_end_schedule AS EndTime,
                  CONCAT(e.emp_first_name,' ',e.emp_last_name) AS Instructor
                FROM tbl_students_grades sg
                JOIN tbl_class_schedule cs ON sg.sg_class_id = cs.class_schedule_id
                JOIN tbl_class_block cb ON cs.class_block_id = cb.cb_id
                JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
                JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
                JOIN tbl_employee e ON cs.csemp_id = e.emp_id
                WHERE sg.sg_student_id = ?
                  AND sg.sg_period_id = ?
                  AND sg.sg_grade_status = 'Enrolled'
                ORDER BY s.subject_code ASC
              ");
              $stmt->bind_param("si", $stuid, $periodid);
              $stmt->execute();
              $res = $stmt->get_result();

              while ($row = $res->fetch_assoc()):
              ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['Class']); ?></td>
                  <td><?php echo htmlspecialchars($row['SubjectCode']); ?></td>
                  <td><?php echo htmlspecialchars($row['SubjectDesc']); ?></td>
                  <td><?php echo htmlspecialchars($row['Days']); ?></td>
                  <td><?php echo htmlspecialchars($row['StartTime'].'-'.$row['EndTime']); ?></td>
                  <td><?php echo htmlspecialchars($row['Units']); ?></td>
                  <td><?php echo htmlspecialchars($row['Instructor']); ?></td>
                  <td>
                    <a class="btn btn-primary btn-sm btn-flat"
                       href="student_class.php?cid=<?php echo urlencode($row['ClassSchedule_ID']); ?>&pid=<?php echo urlencode($periodid); ?>">
                      <i class="fa fa-eye"></i> View Class
                    </a>
                  </td>
                </tr>
              <?php endwhile;
              $stmt->close();
              ?>
              </tbody>
            </table>
          </div>
        </div>

      </div><!-- /.invoice -->

    </section>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
