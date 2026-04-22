<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('index.php');
  }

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

  $sql2 = "SELECT tbl_assessment_fee.af_subtotal_amount as 'Assessment', ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount', ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) as 'Discounted Assessment',tbl_pre_cashiering.amount_paid AS 'Down Payment', tbl_assessment_fee.af_other_fee as 'Other Fees',tbl_student_paid_account_breakdown.spab_add_adjusment AS 'Additional Adjustment', tbl_student_paid_account_breakdown.spab_less_adjusment AS 'Less Adjustment',ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee,2) AS 'Total Assessment', spab_total_paid AS 'Total Paid', (ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid AS 'Total Balance', af_id FROM ((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id and tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id and tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id and tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' AND tbl_assessment_fee.af_period_id = 2";
  $query2 = $conn->query($sql2);
  $student2 = $query2->fetch_assoc();

    $sql3 = "SELECT COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid),0) AS 'OldAccount' FROM((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id AND tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' and af_period_id NOT IN(select `af_period_id` from tbl_assessment_fee where af_period_id = 2)";
  $query3 = $conn->query($sql3);
  $student3 = $query3->fetch_assoc();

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
                    <strong>Academic Year: </strong>2020-2021<br>
                    <strong>Semester: </strong>2nd<br>
                    <strong>Status: </strong><?php echo $student4['ENROLL'];?><br>
                  </address>
                </div>
              </div>
              <!-- /.row -->
             <?php
                    $oldacc = $student3['OldAccount'];
                    $netass = $student2['Discounted Assessment'];
                    $otherfee = $student2['Other Fees'];

                    $currentass = $netass + $otherfee + $oldacc;

                    $downpay = $student2['Down Payment'];
                    $totalpaid = $student2['Total Paid'];

                    $totalpayment = $downpay + $totalpaid;

                    $currentbal = $currentass - $totalpayment;
                    $balpercent = $currentass * 0.9;

                    $studentstat = 0;

                    $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
                    $query = $conn->query($sql);
                    $data = $query->fetch_assoc();

                    $scholarship = $data['s_scholarship'];
                    $stat = $data['enrollment_stat'];
                    if ($stat == 0) {
                      
                    

                    if ($totalpayment >= $balpercent or $scholarship != 3) {
                    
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
                            $sql = "SELECT DISTINCT(class_block_id), cb_code, cb_year_level, csperiod_id, cb_course_id from tbl_class_schedule, tbl_class_block where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and csperiod_id = 23 and cb_year_level = LEFT('$studyear', 8) and cb_course_id = '$studcourse' order by cb_code ASC";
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
                      $sql = "SELECT (class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room' from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.days_schedule = tbl_day_schedule.ds_id and tbl_class_schedule.csroom_id = tbl_room.room_id and csperiod_id = 23 and class_block_id = '$catid'";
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
              <?php 

            }
            else {

            ?>
            <div class="col-6">
                  <p class="lead">Instruction:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Please settle your account or file a promissory note at the Guidance Office and pass the required credentials for you to register online.
                  </p>
                </div>
              <!-- /.row --> 
            <?php }

          } 
          else{

          
            ?>
            <div class="col-6">
              <div class="row">
                 <p class="lead">Instruction:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Your subjects are now for evaluation and approval of your program dean. Please pay your downpayment in any money remittance center and send your receipt to Maam Jellian Gallego for confirmation. Once, your payment is approved and validated by the Cashier, we will send your COR through your Messenger.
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
                      $sql = "SELECT (cs.class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room' from tbl_class_schedule cs, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room, tbl_enrollment_sub s where cs.class_block_id = tbl_class_block.cb_id and cs.cssubject_id = tbl_subject.subject_id and cs.days_schedule = tbl_day_schedule.ds_id and cs.csroom_id = tbl_room.room_id and csperiod_id = 23 and cs.class_schedule_id =  s.class_schedule_id and s.student_id = '$stuid'";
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
            <?php }?>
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