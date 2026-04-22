<?php include 'includes/session.php'; ?>
<?php
$uid      = $user['emp_id'] ?? 0;
$class_id = (int)($_GET['id'] ?? 0);
$p_id     = (int)($_GET['pid'] ?? 0);

if ($class_id <= 0 || $p_id <= 0) {
  $_SESSION['error'] = ['Invalid class or period.'];
  header('Location: subject.php');
  exit();
}

include 'includes/header.php';

// helper: grade class based on status
function gradeClass($grade, $status) {
  if ($grade === null) return 'grade-none';
  $st = (int)$status;
  if ($st === 1) return 'grade-approved';  // black
  if ($st === 2) return 'grade-rejected';  // red
  return 'grade-pending';                  // blue (0/NULL)
}
?>
<style>
  /* Status colors (YOUR RULE) */
  .grade-approved { color:#000; font-weight:normal; }
  .grade-pending  { color:#007bff; font-weight:bold; }
  .grade-rejected { color:#ff0000; font-weight:bold; }
  .grade-none     { color:#999; }

  /* Legend */
  .grade-legend { margin-top: 10px; }
  .legend-item { display:inline-block; margin-right: 18px; font-size: 13px; }
  .legend-dot {
    display:inline-block; width:10px; height:10px; border-radius: 50%;
    margin-right: 6px; vertical-align: middle;
  }
  .dot-approved { background:#000; }
  .dot-pending  { background:#007bff; }
  .dot-rejected { background:#ff0000; }
  .dot-none     { background:#999; }

  /* Prevent z-index issues */
  .modal { z-index: 1050 !important; }
  .modal-backdrop { z-index: 1040 !important; }
</style>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">

    <section class="content-header">
      <?php
        $sql1 = "SELECT cs.class_schedule_code AS Code, s.subject_code AS Subject
                 FROM tbl_class_schedule cs
                 JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
                 WHERE cs.class_schedule_id = ?";
        $stmt1 = $conn->prepare($sql1);
        $stmt1->bind_param("i", $class_id);
        $stmt1->execute();
        $row1 = $stmt1->get_result()->fetch_assoc();
        $stmt1->close();
      ?>
      <h1>
        <?php echo htmlspecialchars(($row1['Code'] ?? '') . ' - ' . ($row1['Subject'] ?? '')); ?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php">Subjects Handled</a></li>
        <li class="active">Students</li>
      </ol>
    </section>

    <section class="content">

      <?php
      // Error / Success (supports array)
      if (isset($_SESSION['error'])) {
        echo "<div class='alert alert-danger alert-dismissible'>
                <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                <h4><i class='icon fa fa-warning'></i> Error!</h4>";
        if (is_array($_SESSION['error'])) {
          echo "<ul style='margin-left:20px;'>";
          foreach ($_SESSION['error'] as $e) echo "<li>".htmlspecialchars($e)."</li>";
          echo "</ul>";
        } else {
          echo "<p>".htmlspecialchars($_SESSION['error'])."</p>";
        }
        echo "</div>";
        unset($_SESSION['error']);
      }

      if (isset($_SESSION['success'])) {
        echo "<div class='alert alert-success alert-dismissible'>
                <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                <h4><i class='icon fa fa-check'></i> Success!</h4>";
        if (is_array($_SESSION['success'])) {
          echo "<ul style='margin-left:20px;'>";
          foreach ($_SESSION['success'] as $s) echo "<li>".htmlspecialchars($s)."</li>";
          echo "</ul>";
        } else {
          echo "<p>".htmlspecialchars($_SESSION['success'])."</p>";
        }
        echo "</div>";
        unset($_SESSION['success']);
      }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">

            <div class="box-header with-border">
              <?php
                // Import status
                $studentu = $conn->query("SELECT * FROM tbl_cashier_status WHERE cashier_id = 4")->fetch_assoc();
                $importEnabled = ((int)($studentu['cashiering_status'] ?? 0) === 1);
              ?>

              <?php if ($importEnabled): ?>
                <a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                  <i class="fa fa-plus"></i> Import File
                </a>
              <?php else: ?>
                <button class="btn btn-primary btn-sm btn-flat" disabled>
                  <i class="fa fa-plus"></i> Import File
                </button>
              <?php endif; ?>

              <a href="print-gmail.php?id=<?php echo (int)$class_id; ?>" target="_blank" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-print"></i> Print Masterlist
              </a>

              <a href="#printpermit" data-toggle="modal" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-print"></i> Permit Monitoring
              </a>

              <a href="print-approved-grades.php?id=<?php echo (int)$class_id; ?>&pid=<?php echo (int)$p_id; ?>"
                 target="_blank" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-print"></i> Print Grades
              </a>
              <a href="#exportmasterlist" data-toggle="modal" class="btn btn-success btn-sm btn-flat">
                <i class="fa fa-download"></i> Export Masterlist
              </a>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Name</th>
                  <th>Course</th>
                  <th>Year Level</th>
                  <th>Prelim</th>
                  <th>Midterm</th>
                  <th>Semi</th>
                  <th>Final</th>
                  <th>Average</th>
                  <th style="width:90px;">Action</th>
                </thead>
                <tbody>
                  <?php
                  $sql = "
                    SELECT
                      t1.sg_student_id AS ID,
                      CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS Name,
                      t5.course_code AS Course,
                      t1.sg_yearlevel AS `Year Level`,

                      MAX(CASE WHEN g.div_id = 1 THEN g.sg_grade END) AS prelim_grade,
                      MAX(CASE WHEN g.div_id = 1 THEN g.is_finalized END) AS prelim_final,

                      MAX(CASE WHEN g.div_id = 2 THEN g.sg_grade END) AS midterm_grade,
                      MAX(CASE WHEN g.div_id = 2 THEN g.is_finalized END) AS midterm_final,

                      MAX(CASE WHEN g.div_id = 3 THEN g.sg_grade END) AS semi_grade,
                      MAX(CASE WHEN g.div_id = 3 THEN g.is_finalized END) AS semi_final,

                      MAX(CASE WHEN g.div_id = 4 THEN g.sg_grade END) AS final_grade,
                      MAX(CASE WHEN g.div_id = 4 THEN g.is_finalized END) AS final_final,

                      MAX(CASE WHEN g.div_id = 5 THEN g.sg_grade END) AS average_grade,
                      MAX(CASE WHEN g.div_id = 5 THEN g.is_finalized END) AS average_final

                    FROM tbl_students_grades t1
                    JOIN tbl_class_schedule t3
                      ON t1.sg_class_id = t3.class_schedule_id
                     AND t3.csperiod_id = t1.sg_period_id
                    JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no
                    JOIN tbl_course t5 ON t1.sg_course_id = t5.course_id

                    LEFT JOIN tbl_grade_submissions g
                      ON g.sg_student_id = t1.sg_student_id
                     AND g.sg_class_id   = t1.sg_class_id
                     AND g.sg_period_id  = t1.sg_period_id

                    WHERE t1.sg_class_id = ?
                      AND t1.sg_period_id = ?
                      AND t1.sg_grade_status = 'Enrolled'

                    GROUP BY t1.sg_student_id, t4.s_ln, t4.s_fn, t4.s_mn, t5.course_code, t1.sg_yearlevel
                    ORDER BY t4.s_ln, t4.s_fn
                  ";
                  $stmt = $conn->prepare($sql);
                  $stmt->bind_param("ii", $class_id, $p_id);
                  $stmt->execute();
                  $result = $stmt->get_result();

                  while ($row = $result->fetch_assoc()) {
                    $classPrelim  = gradeClass($row['prelim_grade'],  $row['prelim_final']);
                    $classMidterm = gradeClass($row['midterm_grade'], $row['midterm_final']);
                    $classSemi    = gradeClass($row['semi_grade'],    $row['semi_final']);
                    $classFinal   = gradeClass($row['final_grade'],   $row['final_final']);
                    $classAverage = gradeClass($row['average_grade'], $row['average_final']);

                    // Lock edit only if ALL 5 are approved (1)
                    $allApproved =
                      ((int)($row['prelim_final']  ?? 0) === 1) &&
                      ((int)($row['midterm_final'] ?? 0) === 1) &&
                      ((int)($row['semi_final']    ?? 0) === 1) &&
                      ((int)($row['final_final']   ?? 0) === 1) &&
                      ((int)($row['average_final'] ?? 0) === 1);

                    $canEdit = !$allApproved;
                  ?>
                    <tr>
                      <td><?php echo htmlspecialchars($row['ID']); ?></td>
                      <td><?php echo htmlspecialchars($row['Name']); ?></td>
                      <td><?php echo htmlspecialchars($row['Course']); ?></td>
                      <td><?php echo htmlspecialchars($row['Year Level']); ?></td>

                      <td class="<?php echo $classPrelim; ?>">
                        <?php echo ($row['prelim_grade'] !== null) ? htmlspecialchars($row['prelim_grade']) : '-'; ?>
                      </td>
                      <td class="<?php echo $classMidterm; ?>">
                        <?php echo ($row['midterm_grade'] !== null) ? htmlspecialchars($row['midterm_grade']) : '-'; ?>
                      </td>
                      <td class="<?php echo $classSemi; ?>">
                        <?php echo ($row['semi_grade'] !== null) ? htmlspecialchars($row['semi_grade']) : '-'; ?>
                      </td>
                      <td class="<?php echo $classFinal; ?>">
                        <?php echo ($row['final_grade'] !== null) ? htmlspecialchars($row['final_grade']) : '-'; ?>
                      </td>
                      <td class="<?php echo $classAverage; ?>">
                        <?php echo ($row['average_grade'] !== null) ? htmlspecialchars($row['average_grade']) : '-'; ?>
                      </td>

                      <td>
                        <?php if ($canEdit): ?>
                          <button type="button"
                                  class="btn btn-xs btn-primary btn-revise"
                                  data-student="<?php echo htmlspecialchars($row['ID']); ?>">
                            <i class="fa fa-edit"></i> Edit
                          </button>
                        <?php else: ?>
                          <button type="button" class="btn btn-xs btn-default" disabled title="All grades approved (locked)">
                            <i class="fa fa-lock"></i> Locked
                          </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php } $stmt->close(); ?>
                </tbody>
              </table>

              <div class="grade-legend">
                <span class="legend-item"><span class="legend-dot dot-approved"></span> Approved</span>
                <span class="legend-item"><span class="legend-dot dot-pending"></span> Pending</span>
                <span class="legend-item"><span class="legend-dot dot-rejected"></span> Rejected</span>
                <span class="legend-item"><span class="legend-dot dot-none"></span> No grade yet</span>
              </div>

            </div>
          </div>
        </div>
      </div>

    </section>
  </div>

  <!-- IMPORT MODAL (only what we need, avoids conflicts) -->
  <div class="modal fade" id="addnew">
    <div class="modal-dialog">
      <div class="modal-content">
        <form class="form-horizontal" method="POST" action="import.php" enctype="multipart/form-data">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title"><b>Import CSV Grades</b></h4>
          </div>
          <div class="modal-body">
            <input type="hidden" name="code" value="<?php echo (int)$class_id; ?>">
            <input type="hidden" name="periodid" value="<?php echo (int)$p_id; ?>">

            <div class="form-group">
              <label class="col-sm-3 control-label">CSV File</label>
              <div class="col-sm-9">
                <input type="file" name="file" class="form-control" required accept=".csv">
                <small class="text-muted">Template: Student ID, Name, Course, Year Level, PRELIM, MIDTERM, SEMI, FINAL, AVERAGE</small>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
              <i class="fa fa-close"></i> Close
            </button>
            <button type="submit" class="btn btn-primary btn-flat" name="import" id="import">
              <i class="fa fa-save"></i> Import
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <!-- EXPORT MASTERLIST MODAL -->
<div class="modal fade" id="exportmasterlist">
  <div class="modal-dialog">
    <div class="modal-content">

      <form class="form-horizontal" method="POST" action="export_grade.php" enctype="multipart/form-data">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title"><b>Export Masterlist</b></h4>
        </div>

        <div class="modal-body">
          <input type="hidden" name="code" value="<?php echo (int)$class_id; ?>">
          <input type="hidden" name="periodid" value="<?php echo (int)$p_id; ?>">

          <p>Export masterlist for this class and period?</p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-primary btn-flat" name="export" id="export">
            <i class="fa fa-download"></i> Export
          </button>
        </div>
      </form>

    </div>
  </div>
</div>
<!-- END EXPORT MASTERLIST MODAL -->


  <!-- PERMIT MODAL (only what we need) -->
  <div class="modal fade" id="printpermit">
    <div class="modal-dialog">
      <div class="modal-content">
        <form class="form-horizontal" method="POST" action="permitstudent.php?id=<?php echo (int)$class_id; ?>">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title"><b>Permit Monitoring</b></h4>
          </div>
          <div class="modal-body">
            <input type="hidden" name="pid" value="<?php echo (int)$p_id; ?>">

            <div class="form-group">
              <label class="col-sm-3 control-label">Examination Period</label>
              <div class="col-sm-9">
                <select class="form-control" name="period" required>
                  <?php
                    $squery = "SELECT * FROM tbl_period_div";
                    $sresult = $conn->query($squery);
                    while ($data = $sresult->fetch_assoc()) {
                      echo "<option value='".(int)$data['id']."'>".htmlspecialchars($data['period_division'])."</option>";
                    }
                  ?>
                </select>
              </div>
            </div>

          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
              <i class="fa fa-close"></i> Close
            </button>
            <button type="submit" class="btn btn-primary btn-flat" name="print">
              <i class="fa fa-print"></i> See Students
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- EDIT GRADES MODAL (stable revise-style) -->
  <div class="modal fade" id="reviseModal" tabindex="-1" role="dialog" aria-labelledby="editGradesModalLabel">
    <div class="modal-dialog" role="document">
      <div class="modal-content">

        <form method="POST" action="subgrade_edit_update.php" id="editGradesForm">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="editGradesModalLabel"><b>Edit Grades</b></h4>
          </div>

          <div class="modal-body">
            <input type="hidden" name="class_id" value="<?php echo (int)$class_id; ?>">
            <input type="hidden" name="period_id" value="<?php echo (int)$p_id; ?>">
            <input type="hidden" name="student_id" id="eg_student_id">

            <div class="form-group">
              <label>Student</label>
              <input type="text" id="eg_student_name" class="form-control" readonly>
            </div>

            <div class="form-group">
              <label>Prelim</label>
              <input type="number" name="prelim" id="eg_prelim" class="form-control" min="0" max="100">
              <small id="lock_prelim" class="text-muted"></small>
            </div>

            <div class="form-group">
              <label>Midterm</label>
              <input type="number" name="midterm" id="eg_midterm" class="form-control" min="0" max="100">
              <small id="lock_midterm" class="text-muted"></small>
            </div>

            <div class="form-group">
              <label>Semi</label>
              <input type="number" name="semi" id="eg_semi" class="form-control" min="0" max="100">
              <small id="lock_semi" class="text-muted"></small>
            </div>

            <div class="form-group">
              <label>Final</label>
              <input type="number" name="final" id="eg_final" class="form-control" min="0" max="100">
              <small id="lock_final" class="text-muted"></small>
            </div>

            <div class="form-group">
              <label>Average</label>
              <input type="number" name="average" id="eg_average" class="form-control" min="0" max="100">
              <small id="lock_average" class="text-muted"></small>
            </div>

            <div class="alert alert-info" style="margin-bottom:0;">
              <b>Note:</b> Approved grades are locked and cannot be edited.
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
          </div>
        </form>

      </div>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(document).ready(function(){

  // Clean black overlay issue reliably
  $('#reviseModal').on('hidden.bs.modal', function () {
    $('body').removeClass('modal-open').css('padding-right','');
    $('.modal-backdrop').remove();

    $('#editGradesForm')[0].reset();
    $('#eg_prelim,#eg_midterm,#eg_semi,#eg_final,#eg_average').prop('disabled', false);
    $('#lock_prelim,#lock_midterm,#lock_semi,#lock_final,#lock_average').text('');
  });

  // open modal and load grades (revise-style)
  $(document).on('click', '.btn-revise', function(){
    var student_id = $(this).data('student');

    $.ajax({
      type: 'POST',
      url: 'subgrade_edit_row.php',
      data: {
        student_id: student_id,
        class_id: "<?php echo (int)$class_id; ?>",
        period_id: "<?php echo (int)$p_id; ?>"
      },
      dataType: 'json',
      success: function(res){
        if (!res || res.error) {
          alert(res && res.error ? res.error : 'Unable to fetch grade details.');
          return;
        }

        $('#eg_student_id').val(student_id);
        $('#eg_student_name').val(res.name || '');

        $('#eg_prelim').val(res.prelim_grade ?? '');
        $('#eg_midterm').val(res.midterm_grade ?? '');
        $('#eg_semi').val(res.semi_grade ?? '');
        $('#eg_final').val(res.final_grade ?? '');
        $('#eg_average').val(res.average_grade ?? '');

        function lockField(inputId, noteId, status){
          if (parseInt(status) === 1){
            $(inputId).prop('disabled', true);
            $(noteId).text('Locked (Approved)');
          } else {
            $(inputId).prop('disabled', false);
            $(noteId).text('');
          }
        }

        lockField('#eg_prelim',  '#lock_prelim',  res.prelim_final);
        lockField('#eg_midterm', '#lock_midterm', res.midterm_final);
        lockField('#eg_semi',    '#lock_semi',    res.semi_final);
        lockField('#eg_final',   '#lock_final',   res.final_final);
        lockField('#eg_average', '#lock_average', res.average_final);

        $('#reviseModal').modal('show');
      },
      error: function(xhr){
        console.log(xhr.responseText);
        alert('Unable to fetch grade details.');
      }
    });
  });

});
</script>
</body>
</html>
