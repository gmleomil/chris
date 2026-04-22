<?php include 'includes/session.php'; ?>
<?php
	if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
		header('index.php');
	}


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
                    PERMIT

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
                    <strong>Academic Year: </strong>2020-2021 - 2ND SEM<br>
                  </address>
                </div>
                <?php 
                $permitno = rand(1000,3000);


                ?>
                <div class="col-sm-4 invoice-col">
                  <b>Permit No: <?php echo $permitno;?></b><br>
                  <br>
                
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->
              <div class="col-6">
                  <p class="lead">Instructions:</p>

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
                      <th>Code</th>
                      <th>Description</th>
                      <th>Units</th>
                      <th>Exam Link</th>
                      <th>Evaluation Link</th>
                    </tr>
                    </thead>
                    <tbody>
                   <?php 
                   $sql5 = "SELECT enrollment_code, eperiod_id, estudent_id, (class_schedule_id) as 'ClassSchedule_ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', exam_link from tbl_enrollment, tbl_enrollment_subjects, tbl_class_schedule, tbl_class_block, tbl_subject, tbl_day_schedule where tbl_class_schedule.class_schedule_id = tbl_enrollment_subjects.es_class_schedule_id and tbl_enrollment.enrollment_code = tbl_enrollment_subjects.es_code and tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.days_schedule = tbl_day_schedule.ds_id and estudent_id = '$stuid' and eperiod_id = 23";
                    $query5 = $conn->query($sql5);
                   

                    while ($student5 = $query5->fetch_assoc()) {
                       ?>
                    <tr>
                    <td><?php echo $student5['Subject Code'];?></td>
                    <td><?php echo $student5['Subject Desc.'];?></td>
                    <td><?php echo $student5['Units'];?></td>
                    <?php 
                    if ($student5['exam_link'] == "") {

                    ?>  
                    <td><span class="label label-danger">not available</span></td>
                    <?php
                    }else { ?>
                    <td><a href="<?php echo $student5['exam_link'];?>" target="_blank"><?php echo $student5['Subject Code'];?></a></td>
                  <?php } ?>
                     <td><span class="label label-danger">not available</span></td>
                    </tr>
                    <?php } ?>
                  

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
                  <p class="lead">	Exam Due 3/30/2021</p>
                  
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