<?php include 'includes/session.php'; ?>
<?php
	if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
		header('index.php');
	}
$stuid = $student['s_id_no'];
  $periodsql = "SELECT e.eperiod_id, CONCAT(p.period_name,' - ',p.period_semester) as period FROM tbl_enrollment e, tbl_period p WHERE estudent_id = '$stuid' AND e.eperiod_id = p.period_id ORDER BY enrollment_id DESC LIMIT 1;";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['eperiod_id'];
  
	$stuid = $student['s_id_no'];
	$sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
	$query = $conn->query($sql);
	$student = $query->fetch_assoc();

	$sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
	$query1 = $conn->query($sql1);
	$student1 = $query1->fetch_assoc();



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
h3 {text-align: center;}
</style>
<div class="wrapper">

	<?php include 'includes/navbar.php'; ?>
	 
	  <div class="content-wrapper">
	    <div class="container">

	      <!-- Main content -->
	      <section class="content">
	         <div class="invoice p-3 mb-3">
              <!-- title row -->
              <div class="row">
                <div class="col-12">
                  <h3>
                  	
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    SCHEDULE OF SUBJECTS

                  </h3>
                </div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                 
                  <address>
                    <strong>Name of Student: </strong><?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                    <strong>ID Number: </strong><?php echo $student['s_id_no'];?><br>
                    <strong>Course/Year Level:  </strong><?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                    <strong>Academic Year: </strong><?php echo $periodrow['period'];?><br>
                  </address>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->
              <div class="col-6">
                  <p class="lead">Motivation:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                  "You may encounter many defeats, but you must not be defeated. In fact, it may be necessary to encounter the defeats, so you can know who you are, what you can rise from, how you can still come out of it." —Maya Angelou
                  </p>
                </div>
              <!-- Table row -->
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
                      <th>Classroom Link</th>
                      <th>Messenger Link</th>
                    </tr>
                    </thead>
                    <tbody>
                   <?php 
                   $sql5 = "SELECT enrollment_code,  eperiod_id, estudent_id, (class_schedule_id) As 'ClassSchedule_ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', CONCAT(e.emp_first_name,' ',e.emp_last_name) as 'Instructor', googleclassroom, messenger from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_employee e, tbl_enrollment, tbl_students_grades where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.days_schedule = tbl_day_schedule.ds_id and tbl_class_schedule.csemp_id = e.emp_id and tbl_class_schedule.class_schedule_id = tbl_students_grades.sg_class_id and tbl_enrollment.estudent_id = tbl_students_grades.sg_student_id and tbl_class_schedule.csperiod_id = tbl_students_grades.sg_period_id and tbl_enrollment.eperiod_id = tbl_students_grades.sg_period_id and tbl_enrollment.estudent_id = '$stuid' and tbl_enrollment.eperiod_id = '$periodid'";
                    $query5 = $conn->query($sql5);
                   
                     while ($student5 = $query5->fetch_assoc()) {
                       ?>
                    <tr>
                    <td><?php echo $student5['Class'];?></td>
                    <td><?php echo $student5['Subject Code'];?></td>
                    <td><?php echo $student5['Subject Desc.'];?></td>
                    <td><?php echo $student5['Days'];?></td>
                    <td><?php echo $student5['Start Time'].'-'.$student5['End Time'];?></td>
                    <td><?php echo $student5['Units'];?></td>
                    <td><?php echo $student5['Instructor'];?></td>
                      <?php 
                      if ($student5['googleclassroom'] == "") {

                    ?>  
                    <td><span class="label label-danger">not available</span></td>
                      <?php
                      }else { ?>
                    <td><a href="<?php echo $student5['googleclassroom'];?>" target="_blank"><?php echo $student5['Subject Code'];?></a></td>
                  <?php } 
                      if ($student5['messenger'] == "") {
                    ?>  
                    <td><span class="label label-danger">not available</span></td>
                      <?php
                      }else { ?>
                    <td><a href="<?php echo $student5['messenger'];?>" target="_blank"><?php echo $student5['Subject Code'];?></a></td>
                  <?php } ?>

                    </tr>
                    <?php }
                    
                    ?>

                    </tbody>
                  </table>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <div class="row">
                <!-- accepted payments column -->
                
                <!-- /.col -->
                <div class="col-6">
                
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- this row will not appear when printing -->
              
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