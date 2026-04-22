<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('index.php');
  }

$periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['period_id'];
 $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
  //  $where = 'class_block_id = '.$catid;
  }

  $stuid = $student['s_id_no'];
  $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
  $query = $conn->query($sql);
  $student = $query->fetch_assoc();

  $sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
  $query1 = $conn->query($sql1);
  $student1 = $query1->fetch_assoc();


   $sql4 = "SELECT e.enrollment_status as ENROLL FROM tbl_student s, tbl_enroll_stat e WHERE e.enroll_stat_id = s.enrollment_stat AND s.s_id_no = '$stuid'";
   $query4 = $query4 = $conn->query($sql4);
   $student4 = $query4->fetch_assoc();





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
                if(isset($_SESSION['success'])){
                  echo "
                    <div class='alert alert-success'>
                      ".$_SESSION['success']."
                    </div>
                  ";
                  unset($_SESSION['success']);
                }
              ?>
              <!-- title row -->
              <!-- title row -->
              <div class="row">
                <div class="col-12">
                  <h3>
                    
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    REGISTRATION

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
              </div>
              <!-- /.row -->
             <?php

                    $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
                    $query = $conn->query($sql);
                    $data = $query->fetch_assoc();

                    $sqle = "SELECT * FROM tbl_enrollment WHERE estudent_id = '$stuid' AND eperiod_id = 142";
                    $querye = $conn->query($sqle);
                    $datae = $querye->fetch_assoc();

                    

                    $scholarship = $data['s_scholarship'];
                    $stat = $data['enrollment_stat'];

                    if ($querye->num_rows > 0) {
                   
                    ?>
                    <div class="row">
                <div class="col-6">
                  <p class="lead">Instruction:</p>

                  <p class="lead" style="margin-top: 10px;">
                   YOU ARE ALREADY ENROLLED PLEASE CHECK YOUR SCHEDULES AT THE SCHEDULE TAB.
                  </p>
                  </div>
                </div>
                    <?php
                     }  
                    else{

                    if ($stat == 0) {                                                                                         
                    ?>
              <div class="row">
                <div class="col-6">
                  <p class="lead">Instruction:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   This online enrollment is suggested for students who are outside General Santos City, for those Irregular Students the Program Head will evaluate and enroll you, just select your subjects offered in your year level.
                  </p>
                </div>
                <div class="col-12 table-responsive">
                   <form method="POST" action="registrationss.php">
                  <div class="input-group col-sm-5">

                        <span class="input-group-addon">Preferred Section:</span>
                        <select class="form-control" id="catlist">
                          <option >--SELECT--</option>
                          
                          <?php
                            $studcourse = $student1['course_id'];
                            $studyear = $student1['s_yr_lvl'];
                            $sql = "SELECT DISTINCT(class_block_id), cb_code, cb_year_level, csperiod_id, cb_course_id from tbl_class_schedule, tbl_class_block where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and csperiod_id = 142 and cb_year_level = LEFT('$studyear', 8) and cb_course_id = '$studcourse' order by cb_code ASC";
                            $query = $conn->query($sql);
                            while($catrow = $query->fetch_assoc()){
                              $selected = ($catid == $catrow['class_block_id']) ? " selected" : "";
                              echo "
                                <option value='".$catrow['class_block_id']."' ".$selected.">".$catrow['cb_code']."</option>
                              ";
                            }
                          ?>
                        </select>
                     </div>
                    
                     <table class="table table-bordered table-striped" id="booklist">
                    <thead>
                      <th>Action</th>
                      <th>Class</th>
                      <th>Subject Code</th>
                      <th>Subject Desc.</th>
                      <th>Units</th>
                      <th>Days</th>
                      <th>Start Time</th>
                      <th>End Time</th>
                      <th>Room</th>
                    </thead>
                    <tbody>
                    <?php
                      $sql = "SELECT (class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room' from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.days_schedule = tbl_day_schedule.ds_id and tbl_class_schedule.csroom_id = tbl_room.room_id and csperiod_id = 142 and class_block_id = '$catid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        echo "
                          <tr>
                            <td><input type=\"checkbox\" name=\"check[]\" value=".$row['ID']." /></td>
                            <td>".$row['Class']."</td>
                            <td>".$row['Subject Code']."</td>
                            <td>".$row['Subject Desc.']."</td>
                            <td>".$row['Units']."</td>
                            <td>".$row['Days']."</td>
                            <td>".$row['Start Time']."</td>
                            <td>".$row['End Time']."</td>
                            <td>".$row['Room']."</td>
                          </tr>
                        ";
                      }
                    ?>
                    </tbody>

                  </table>
                   <button type="submit" class="btn btn-primary" style="width:200px" name="save">Submit</button>
                  </form>
                </div>
              
              </div>
              <!-- /.row -->
             
           
              <!-- /.row --> 
            <?php }

          else{

            $sql1 = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
            $query1 = $conn->query($sql1);
            $data1 = $query->fetch_assoc(); 
         
            ?>
            <div class="col-6">
              <div class="row">
                 <p class="lead">Instruction:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Your subjects are now for evaluation and approval of your program dean. Please pay your downpayment in any money remittance center. Once, your payment is approved and validated by the Cashier, we will send your COR through your Messenger.
                  </p>

                <h3><strong>Enrolled Subjects</strong></h3>
                <div class="col-12 table-responsive">
                     <table class="table table-bordered table-striped" id="booklist">
                    <thead>
                      <th>Class</th>
                      <th>Subject Code</th>
                      <th>Subject Desc.</th>
                      <th>Units</th>
                      <th>Days</th>
                      <th>Start Time</th>
                      <th>End Time</th>
                      <th>Room</th>
                    </thead>
                    <tbody>
                    <?php
                      $sql = "SELECT (cs.class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room', (googleclassroom) as 'GOOGLE' from tbl_class_schedule cs, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room, tbl_enrollment_sub s where cs.class_block_id = tbl_class_block.cb_id and cs.cssubject_id = tbl_subject.subject_id and cs.days_schedule = tbl_day_schedule.ds_id and cs.csroom_id = tbl_room.room_id and csperiod_id = 142 and cs.class_schedule_id =  s.class_schedule_id and s.student_id =  '$stuid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        echo "
                          <tr>
                            <td>".$row['Class']."</td>
                            <td>".$row['Subject Code']."</td>
                            <td>".$row['Subject Desc.']."</td>
                            <td>".$row['Units']."</td>
                            <td>".$row['Days']."</td>
                            <td>".$row['Start Time']."</td>
                            <td>".$row['End Time']."</td>
                            <td>".$row['Room']."</td>
                          </tr>
                        ";
                      }
                    ?>
                    </tbody>

                  </table>
                </div>

              
              </div>
              
                </div>
              <!-- /.row -->
            <?php }
          }
            ?>
            <div class="row">
                <div class="box-header with-border">
                <div class="box-header with-border">
                <a href="#addpayment" data-toggle="modal" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-plus"></i> Set-up Payment</a>
                </div>
                </div>
                 
                <h3><strong>Payment History</strong></h3>
                <div class="col-12 table-responsive">
                     <table class="table table-bordered table-striped" id="booklist">
                    <thead>
                      <th>Reference Code</th>
                      <th>Remittance Center</th>
                      <th>Sender's Name</th>
                      <th>Purpose</th>
                      <th>Amount</th>
                      <th>OR Number</th>
                      <th>Date</th>
                      <th>Status</th>
                      
                    </thead>
                    <tbody>
                    <?php
                      $sql = "SELECT * FROM tbl_remittance WHERE student_id = '$stuid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        if ($row['status'] == '9') {
                        echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-danger'> To Claim</span></td>
                          </tr>
                        ";
                      }
                      else{
                         echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-success'> Claimed</span></td>
                          </tr>
                        ";
                      }
                    }
                    ?>
                    </tbody>

                  </table>
                </div>
                
              
              </div>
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
      <?php include 'addtransaction.php'; ?>
    <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'registration.php';
    }
    else{
      window.location = 'registration.php?category='+$(this).val();
    }
    
  });
});
</script>
</body>
</html>