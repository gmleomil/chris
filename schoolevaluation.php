<?php include 'includes/session.php'; ?>
<?php
	if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
		header('index.php');
	}

$periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['period_id'];

  $stuid = $student['s_id_no'];
  $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
  $query = $conn->query($sql);
  $student = $query->fetch_assoc();

  $sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
  $query1 = $conn->query($sql1);
  $student1 = $query1->fetch_assoc();

  $sql9 = "SELECT * FROM tbl_student st, tbl_scholarship_status ss WHERE st.s_scholarship = ss.scholar_id AND s_id_no = '$stuid'";
  $query9 = $conn->query($sql9);
  $student9 = $query9->fetch_assoc();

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
                     SCHOOL EVALUATION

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
                    <strong>Scholarship Status: </strong><?php echo $student9['scholar_name'];?> <br>
                  </address>
                </div>
                
                <!-- /.col -->
              </div>
              <!-- /.row -->
              <div class="col-6">
                 <p class="lead">Instructions:</p>
                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                  Evaluate first the school then after evaluating the school, evaluate your teachers before taking your exam.
                  </p>
                </div>
              <!-- Table row -->
              <div class="row">
                <p class="lead">  SCHOOL EVALUATION LINK CLICK THE BUTTON BELOW.</p>
                <div class="col-12 table-responsive">
                  <form action="saveschooleval.php" method="post">
                     <button type="submit" class='btn btn-success btn-sm edit btn-flat' name="button_id" value="1"><i class='fa fa-institution'></i> Evaluate School</button>
                  </form>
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
              <br>
              <?php 

                if ($student['school_eval'] == 1) {
                     
            ?>
              <div class="row">
                <a href="evaluation.php"><button class='btn btn-primary btn-sm edit btn-flat'><i class='fa fa-institution'></i>Proceed to Teachers Evaluation</button></a>


                <div class="col-6">
                  <p class="lead">	Exam Due 12/29/2023</p>
                  
                </div>
                <!-- /.col -->
              </div>

              <?php 
                } else {
              ?>
              <div class="row">
                <div class="col-6">
                  <p class="lead">  Exam Due 12/29/2023</p>
                  
                </div>
                <!-- /.col -->
              </div> <?php  }?>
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