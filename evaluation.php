<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('Location: index.php');
  }

  // Fetch period information
  $periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['period_id'];

  // Fetch student details
  $stuid = $student['s_id_no'];
  $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
  $query = $conn->query($sql);
  $student = $query->fetch_assoc();

  // Fetch course details
  $sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
  $query1 = $conn->query($sql1);
  $student1 = $query1->fetch_assoc();

  // Fetch scholarship details
  $sql9 = "SELECT * FROM tbl_student st, tbl_scholarship_status ss WHERE st.s_scholarship = ss.scholar_id AND s_id_no = '$stuid'";
  $query9 = $conn->query($sql9);
  $student9 = $query9->fetch_assoc();

  // Fetch cashiering status
  $sql_cashier = "SELECT * FROM tbl_cashier_status WHERE cashier_id = 3";
  $query_cashier = $conn->query($sql_cashier);
  $cashier_status = $query_cashier->fetch_assoc();
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
  <style>
    div.f {
      font-size: 120%;
    }
    .responsive {
      width: 40px;
      height: 40px;
      display: block;
      margin-left: 280px;
      margin-right: auto;
    }
    h3 {
      text-align: center;
    }
  </style>
  <div class="wrapper">

    <?php include 'includes/navbar.php'; ?>
     
    <div class="content-wrapper">
      <div class="container">
        <section class="content">
          <div class="invoice p-3 mb-3">
            <div class="row">
              <div class="col-12">
                <h3>
                  <strong>Cronasia Foundation College Inc. </strong><br>
                  EVALUATION
                </h3>
              </div>
            </div>

            <!-- info row -->
            <div class="row invoice-info">
              <div class="col-sm-4 invoice-col">
                <address>
                  <strong>Name of Student: </strong><?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                  <strong>ID Number: </strong><?php echo $student['s_id_no'];?><br>
                  <strong>Course/Year Level:  </strong><?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                  <strong>Academic Year: </strong><?php echo $periodrow['period'];?><br>
                  <strong>Scholarship Status: </strong><?php echo $student9['scholar_name'];?> <br>
                </address>
              </div>
            </div>

            <div class="col-6">
              <?php if ($cashier_status['cashiering_status'] == 0): ?>
                <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                  Please wait for the official announcement before proceeding with the teacher evaluations.
                </p>
              <?php endif; ?>
            </div>

            <!-- Table row -->
            <div class="row">
              <div class="col-12 table-responsive">
                <table class="table table-striped">
                  <thead>
                    <tr>
                      <th>Code</th>
                      <th>Description</th>
                      <th>Name of Teacher</th>
                      <th>Status</th>
                      <th>Evaluation Link</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    // Use the original query for student evaluations
                    $sql5 = "SELECT sg_id ,is_eval ,enrollment_code,  eperiod_id, estudent_id, (class_schedule_id) As 'ClassSchedule_ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', CONCAT(e.emp_first_name,' ',e.emp_last_name) as 'Instructor', evaluation_link from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_employee e, tbl_enrollment, tbl_students_grades where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.days_schedule = tbl_day_schedule.ds_id and tbl_class_schedule.csemp_id = e.emp_id and tbl_class_schedule.class_schedule_id = tbl_students_grades.sg_class_id and tbl_enrollment.estudent_id = tbl_students_grades.sg_student_id and tbl_class_schedule.csperiod_id = tbl_students_grades.sg_period_id and tbl_enrollment.eperiod_id = tbl_students_grades.sg_period_id and tbl_enrollment.estudent_id = '$stuid' and tbl_enrollment.eperiod_id = '$periodid';";

                    $query5 = $conn->query($sql5);
                    
                    // Check if any rows are returned
                    if ($query5->num_rows > 0) {
                        while ($student5 = $query5->fetch_assoc()) {
                        ?>
                          <tr>
                            <td><?php echo $student5['Subject Code'];?></td>
                            <td><?php echo $student5['Subject Desc.'];?></td>
                            <td><?php echo $student5['Instructor'];?></td>
                            <?php if ($cashier_status['cashiering_status'] == 0): ?>
                              <td><span class="label label-danger">Not available</span></td>
                              <td><button type="button" class='btn btn-primary btn-sm edit btn-flat' name="button_id" value="1" disabled>Evaluate Teacher</button></td>
                            <?php else: ?>
                              <?php if ($student5['evaluation_link'] == ""): ?>
                                <td><span class="label label-danger">Not available</span></td>
                                <td><button type="button" class='btn btn-primary btn-sm edit btn-flat' name="button_id" value="1" disabled>Evaluate Teacher</button></td>
                              <?php else: ?>
                                <?php if ($student5['is_eval'] == 1): ?>
                                  <td><span class="label label-success">Evaluated</span></td>
                                  <td><form action="saveteachereval.php?id=<?php echo $student5['sg_id'];?>" method="post">
                                    <button type="submit" class='btn btn-primary btn-sm edit btn-flat' name="button_id" value="1">Evaluate Teacher</button>
                                  </form></td>
                                <?php else: ?>
                                  <td><span class="label label-warning">Not yet evaluated</span></td>
                                  <td><form action="saveteachereval.php?id=<?php echo $student5['sg_id'];?>" method="post">
                                    <button type="submit" class='btn btn-primary btn-sm edit btn-flat' name="button_id" value="1">Evaluate Teacher</button>
                                  </form></td>
                                <?php endif; ?>
                              <?php endif; ?>
                            <?php endif; ?>
                          </tr>
                        <?php } ?>
                    <?php
                    } else {
                        // If no rows are found, display a message
                        echo "<tr><td colspan='5'>No evaluations available.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  
    <?php include 'includes/footer.php'; ?>
  </div>

<?php include 'includes/scripts.php'; ?>
<script>
  $('#transelect').on('change', function(){
    var action = $(this).val();
    if(action == 'borrow'){
      window.location = 'transaction.php';
    }
    else{
      window.location = 'transaction.php?action='+action;
    }
  });
</script>
</body>
</html>
