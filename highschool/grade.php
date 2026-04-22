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

   $sql9 = "SELECT * FROM tbl_student st, tbl_scholarship_status ss WHERE st.s_scholarship = ss.scholar_id AND s_id_no = '$stuid'";
  $query9 = $conn->query($sql9);
  $student9 = $query9->fetch_assoc();

	$sql2 = "SELECT tbl_assessment_fee.af_subtotal_amount as 'Assessment', ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount', ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) as 'Discounted Assessment',tbl_pre_cashiering.amount_paid AS 'Down Payment', tbl_assessment_fee.af_other_fee as 'Other Fees',tbl_student_paid_account_breakdown.spab_add_adjusment AS 'Additional Adjustment', tbl_student_paid_account_breakdown.spab_less_adjusment AS 'Less Adjustment',ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee,2) AS 'Total Assessment', spab_total_paid AS 'Total Paid', (ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid AS 'Total Balance', af_id FROM ((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id and tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id and tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id and tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' AND tbl_assessment_fee.af_period_id = 2";
	$query2 = $conn->query($sql2);
	$student2 = $query2->fetch_assoc();

		$sql3 = "SELECT COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid),0) AS 'OldAccount' FROM((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id AND tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' and af_period_id NOT IN(select `af_period_id` from tbl_assessment_fee where af_period_id = 2)";
	$query3 = $conn->query($sql3);
	$student3 = $query3->fetch_assoc();

	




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
                    Academic Performance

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
                    <strong>Semester: </strong>1st<br>
                    <strong>Lacking Credentials: <?php echo $student['s_notes']; ?></strong><br>
                    <strong>Scholarship Status: </strong><?php echo $student9['scholar_name']; ?><br>

                  </address>
                </div>
                
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- Table row -->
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

                    if ($totalpayment >= $balpercent or $scholarship != 3) {
                    ?>
              <div class="row">
                <div class="col-12 table-responsive">
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      <th>Code</th>
                      <th>Description</th>
                      <th>Credit</th>
                      <th>Grade</th>
                     
                    </tr>
                    </thead>
                    <tbody>
                   <?php 
                   $sql5 = "SELECT CONCAT(PERIOD,' / ', course_name) as 'ACADEMIC YEAR', (subject_code) as 'CODE', (subject_description) as 'DESCRIPTION', IF(FORMAT(sg_grade,1) = 0, '-', FORMAT(sg_grade,1)) as 'GRADES', IF(FORMAT(sg_credits,1) = 0, '-', sg_credits) as 'CREDIT' from tbl_students_grades, tbl_subject, period, tbl_course where tbl_students_grades.sg_subject_id = tbl_subject.subject_id and tbl_students_grades.sg_period_id = period.period_id and tbl_students_grades.sg_course_id = tbl_course.course_id and sg_student_id = '$stuid' and sg_period_id = 2 and sg_grade_status = 'Enrolled'";
                    $query5 = $conn->query($sql5);
                   

                    while ($student5 = $query5->fetch_assoc()) {
                       ?>
                    <tr>
                    <td><?php echo $student5['CODE'];?></td>
                    <td><?php echo $student5['DESCRIPTION'];?></td>
                    <td><?php echo $student5['CREDIT'];?></td>
                    <?php 
                    if ($student5['GRADES'] == "-") {

                    ?>  
                    <td><span class="label label-danger">no grade</span></td>
                    <?php
                    }else { ?>
                    <td><?php echo $student5['GRADES'];?></td>
                  <?php } ?>
                </tr>
                    <?php } ?>
                  

                    </tbody>
                  </table>
                </div>
                <!-- /.col -->
                 <div class="col-6">
                  <p style="text-align: center;">----- nothing follows -----</p>
                  <p class="lead">Instructions:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   This document is not official. If your grade is not yet availabe please contact your teacher.
                  </p>
                </div>
              </div>
              <!-- /.row -->
            <?php }
                else{
                  ?>
               
               <div class="col-6">
                  <p class="lead">Instruction:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Please settle your account or file a promissory note at the Guidance Office and pass the required credentials for you to view your grades.
                  </p>
                </div>
              <!-- /.row -->   

              <?php
                }
            ?>
              <div class="row">
                <!-- accepted payments column -->
               
                <!-- /.col -->
                <div class="col-6">
                  
                    
                  <div class="table-responsive">
                    <table class="table">
                      <tr>
                        <th style="width:50%">Current Assessment:</th>
                        <td>P <?php echo number_format($currentass, 2); ?></td>
                      </tr>
                      <tr>
                        <th>Amount Paid: </th>
                        <td>P <?php echo number_format($totalpayment, 2); ?></td>
                      </tr>
                      <tr>
                        <th>Amount to pay: </th>
                        <td>P <?php echo number_format($currentbal, 2); ?></td>
                      </tr>
                      
                    </table>
                  </div>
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