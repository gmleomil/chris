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
            <?php
                if(isset($_SESSION['error'])){
                  echo "
                    <div class='alert alert-danger'>
                      ".$_SESSION['error']."
                    </div>
                  ";
                  unset($_SESSION['error']);
                }
              ?>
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
                    <strong>Academic Year: </strong><?php echo $periodrow['period'];?><br>
                    <strong>Scholarship Status: </strong><?php echo $student9['scholar_name'];?> <br>
                  </address>
                </div>
              </div>
              <!-- /.row -->

              <!-- Table row -->
              <div class="row">
                <div class="col-6">
                  <p class="lead">Instructions:</p>

                  <p class="text well well-sm" style="margin-top: 10px;">
                     Click "Enter Exam" then input your Official Receipt Number. Your will OR will be activated 6 hours after your payment or received by Maam Claudjean or Maam Tine. If you have queries please contact Mr. Leomil Jay Duran
                  </p>
                </div>
                <div class="col-12 table-responsive">
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      <th>Examination</th>
                      <th>Date of Exam</th>
                      <th>Remarks</th>
                      <th>Action</th>
                      <th>Evaluation</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $sqlc = "SELECT * FROM tbl_period_div where id = 1";
                    $queryc = $conn->query($sqlc);
                    $studentc = $queryc->fetch_assoc();



                    if ($studentc['status'] == 0) {
                  ?>
                    <tr>
                      <td>PRELIM</td>
                      <td>September 2024</td>
                      <td><span class="label label-danger">not available</span></td> 
                       <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button" disabled><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php 
                  }
                  else {
                    if ($studentc['exam_status'] == 1) {
                      ?>
                      <tr>
                      <td>PRELIM</td>
                      <td>September 2024</td>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                      <?php
                    }else{
                    ?>
                    <tr>
                      <td>PRELIM</td>
                      <td>September 2024</td>
                      <?php
                      if ($student['eval_id'] == 1) { 
                      ?>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php
                      }
                      else{
                    ?>
                    <td><span class="label label-success">available</span></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" data-target="#addeval" data-toggle="modal"><i class='fa fa-user'>Enter Exam</button></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" disabled=""><i class='fa fa-user'>Evaluate Teachers</button></td>
                  <?php
                }

                   }
                  } 
                  ?>
                  <?php 
                    $sqlc = "SELECT * FROM tbl_period_div where id = 2";
                    $queryc = $conn->query($sqlc);
                    $studentc = $queryc->fetch_assoc();


                    if ($studentc['status'] == 0) {
                  ?>
                    <tr>
                      <td>MIDTERM</td>
                      <td>October 2024</td>
                      <td><span class="label label-danger">not available</span></td> 
                       <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button" disabled><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php 
                  }
                 else {
                    if ($studentc['exam_status'] == 1) {
                      ?>
                      <tr>
                      <td>MIDTERM</td>
                      <td>October 2024</td>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=2'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                      <?php
                    }else{
                    ?>
                    <tr>
                      <td>MIDTERM</td>
                      <td>October 2024</td>
                      <?php
                      if ($student['eval_id'] == 1) { 
                      ?>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=2'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php
                      }
                      else{
                    ?>
                    <td><span class="label label-success">available</span></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" data-target="#addeval" data-toggle="modal"><i class='fa fa-user'>Enter Exam</button></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" disabled=""><i class='fa fa-user'>Evaluate Teachers</button></td>
                  <?php
                }

                   }
                  } 
                  ?>
                  <?php 
                    $sqlc = "SELECT * FROM tbl_period_div where id = 3";
                    $queryc = $conn->query($sqlc);
                    $studentc = $queryc->fetch_assoc();


                    if ($studentc['status'] == 0) {
                  ?>
                    <tr>
                      <td>SEMI-FINAL</td>
                      <td>November 2024</td>
                      <td><span class="label label-danger">not available</span></td> 
                       <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button" disabled><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php 
                  }
                 else {
                    if ($studentc['exam_status'] == 1) {
                      ?>
                      <tr>
                      <td>SEMI-FINAL</td>
                      <td>November 2024</td>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=3'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                        <td><button button onclick="window.location='evaluation.php'" class='btn btn-success btn-sm edit btn-flat' disabled><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                      <?php
                    }else{
                    ?>
                    <tr>
                      <td>SEMI-FINAL</td>
                      <td>November 2024</td>
                      <?php
                      if ($student['eval_id'] == 1) { 
                      ?>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=3'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button button onclick="window.location='evaluation.php'" class='btn btn-success btn-sm edit btn-flat' disabled><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php
                      }
                      else{
                    ?>
                    <td><span class="label label-success">available</span></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" data-target="#addeval" data-toggle="modal"><i class='fa fa-user'>Enter Exam</button></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" disabled=""><i class='fa fa-user'>Evaluate Teachers</button></td>
                  <?php
                }

                   }
                  } 
                  ?>
                  <?php 
                    $sqlc = "SELECT * FROM tbl_period_div where id = 4";
                    $queryc = $conn->query($sqlc);
                    $studentc = $queryc->fetch_assoc();


                    if ($studentc['status'] == 0) {
                  ?>
                    <tr>
                      <td>FINALS</td>
                      <td>December 2024</td>
                      <td><span class="label label-danger">not available</span></td> 
                       <td><button button onclick="window.location='permit.php?did=1'" class='btn btn-success btn-sm edit btn-flat' type="button" disabled><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button class='btn btn-success btn-sm edit btn-flat' disabled=""><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php 
                  }
                  else {
                    if ($studentc['exam_status'] == 1) {
                      ?>
                      <tr>
                      <td>FINALS</td>
                      <td>December 2024</td>
                      <td><span class="label label-success">available</span></td> 
                        td><button button onclick="window.location='permit.php?did=4'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                        <td><button button onclick="window.location='schoolevaluation.php'" class='btn btn-success btn-sm edit btn-flat'><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                      <?php
                    }else{
                    ?>
                    <tr>
                      <td>FINALS</td>
                      <td>December 2024</td>
                      <?php
                      if ($student['eval_id'] == 1) { 
                      ?>
                      <td><span class="label label-success">available</span></td> 
                         <td><button button onclick="window.location='permit.php?did=4'" class='btn btn-success btn-sm edit btn-flat' type="button"><i class='fa fa-user'>Enter Exam</button></td>
                       <td><button button onclick="window.location='schoolevaluation.php'" class='btn btn-success btn-sm edit btn-flat'><i class='fa fa-user'></i> Evaluate Teachers</button></td>
                    </tr>
                    <?php
                      }
                      else{
                    ?>
                    < <td><span class="label label-success">available</span></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" disabled><i class='fa fa-user'>Enter Exam</button></td>
                      <td><button class='btn btn-success btn-sm edit btn-flat' type="button" data-target="#addeval" data-toggle="modal"><i class='fa fa-user'> Evaluate Teachers</button></td>
                  <?php
                }

                   }
                  } 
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
     <?php include 'addor.php'; 
          include 'addevaluate.php'
        ?>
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