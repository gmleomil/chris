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

.double-underline {
border-bottom: 3px solid;
text-decoration: underline;
}
th, td {
  padding: 0px;
}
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
                    Statement of Account

                  </h3>
                </div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                 
                  <address>
                    <strong>Name of Student: </strong><?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                    <strong>ID Number: </strong><?php echo $student['s_id_no'];?> <br>
                    <strong>Course/Year Level: </strong><?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                    <strong>Academic Year: </strong>2020-2021<br>
                    <strong>Scholarship Status: </strong><?php echo $student9['scholar_name'];?> <br>
                  </address>
                </div>
                <!-- /.col -->	
              
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- Table row -->
              <div class="row">
                <div class="col-12 table-responsive">
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                      <td><strong>OLD ACCOUNTS: </td>
                      <td></td>
                      <td>P <?php echo number_format($student3['OldAccount'],2);?></td>
                    </tr>
                     <tr>
                      <td><strong>Tuition and Misc. </strong></td>
                      <td><?php echo number_format($student2['Assessment'],2);?></td>
                      <td></td>
                    </tr>
                    <tr>
                      <td><strong>LESS: </strong>Institutional Discount</td>
                      <td><?php echo number_format($student2['Institutional Discount'],2);?></td>
                      <td></td>
                    </tr>
                    <tr>
                      <td><strong>NET: </strong>Tuition and Misc. </td>
                      <td></td>
                      <td><?php echo number_format($student2['Discounted Assessment'],2);?></td>
                    </tr>
                    <tr> 
                      <td><strong><strong>ADD: </strong>Other Fees </td>
                      <td></td>
                      <td><?php echo number_format($student2['Other Fees'],2);?></td>
                    </tr>
                    <tr> 
                      <td></td>
                      <td></td>
                      <td><strong><strong>------------------</strong></td>
                    </tr>
                    <tr> 
                    	<?php
	        				$oldacc = $student3['OldAccount'];
	        				$netass = $student2['Discounted Assessment'];
	        				$otherfee = $student2['Other Fees'];

	        				$currentass = $netass + $otherfee + $oldacc;

	        				$downpay = $student2['Down Payment'];
	        				$totalpaid = $student2['Total Paid'];

	        				$totalpayment = $downpay + $totalpaid;

	        				?>
                      <td><strong>CURRENT ASSESSMENT: </strong> </td>
                      <td></td>
                      <td><strong><?php echo number_format($currentass, 2); ?></strong></td>
                    </tr>
                    <tr> 
                      <td><strong>LESS: </strong>Downpayment and Payment</td>
                      <td></td>
                      <td><?php echo number_format($totalpayment, 2); ?></td>
                    </tr>
                    <tr> 
                      <td></td>
                      <td></td>
                      <td><strong><strong>------------------</strong></td>
                    </tr>
                     <tr> 
                     	<?php 
	        				$currentbal = $currentass - $totalpayment;

	        				?>
                      <td><strong>CURRENT BALANCE: </strong> </td>
                      <td></td>
                      <td><strong><?php echo number_format($currentbal, 2); ?></strong></td>
                    </tr>
                    
                    </tbody>
                  </table>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
                  <p class="lead">Instructions:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Schedule of the payment are stated below. 
                  </p>
                </div>
                <!-- /.col -->
                <div class="col-6">
                  <p class="lead">	Schedule of Payment</p>

                  <div class="table-responsive">
                    <?php 
                $afid = $student2['af_id'];
                $sql4 = "SELECT af_prelim_percentage, af_midterm_percentage, af_semifinal_percentage, af_final_percentage from tbl_assessment_fee where af_period_id = 2 and af_id = '$afid'";
                $query4 = $conn->query($sql4);
                $student4 = $query4->fetch_assoc();

                $sql6 = "SELECT tbl_assessment_fee.af_subtotal_amount as 'Assessment', ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount', ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) as 'Discounted Assessment',FORMAT(tbl_pre_cashiering.amount_paid, 2) AS 'Down Payment', FORMAT(tbl_student_paid_account_breakdown.spab_add_adjusment, 2) AS 'Additional Adjustment', FORMAT(tbl_student_paid_account_breakdown.spab_less_adjusment, 2) AS 'Less Adjustment',ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee AS 'Total Assessment',((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_prelim_percentage) - tbl_student_paid_account_breakdown.spab_prelim AS PRELIM,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_midterm_percentage) - tbl_student_paid_account_breakdown.spab_midterm AS MIDTERM,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_semifinal_percentage) - tbl_student_paid_account_breakdown.spab_semifinal AS SEMIFINAL,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_final_percentage) - tbl_student_paid_account_breakdown.spab_final AS FINAL,(((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_prelim_percentage) - tbl_student_paid_account_breakdown.spab_prelim  + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_midterm_percentage) - tbl_student_paid_account_breakdown.spab_midterm + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_semifinal_percentage) - tbl_student_paid_account_breakdown.spab_semifinal + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_final_percentage) - tbl_student_paid_account_breakdown.spab_final) as BALANCE,FORMAT(ROUND(tbl_student_paid_account_breakdown.spab_total_paid,2),2) AS TotalPaid, tbl_assessment_fee.af_other_fee, tbl_assessment_fee.af_id FROM ((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id and tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id and tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id and tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' AND tbl_assessment_fee.af_period_id = '2'";

                $query6 = $conn->query($sql6);
                $student6 = $query6->fetch_assoc();

                $totalcurrent_assessment = $student6['Total Assessment'] + $oldacc;


                $total_prelim = 0;
                $total_midterm = 0;
                $total_semifinal = 0;
                $total_final = 0;
                $withdownpayment = 0;
                $totalwithdownpayment = 0;

                if ($downpay >= 2000) {
                 $total_prelim = $totalcurrent_assessment * $student4['af_prelim_percentage'];
                 $total_midterm = $totalcurrent_assessment * $student4['af_midterm_percentage'];
                 $total_semifinal = $totalcurrent_assessment * $student4['af_semifinal_percentage'];
                 $total_final = $totalcurrent_assessment * $student4['af_final_percentage'];
                  }
                elseif ($downpay < 2000) {
                 $withdownpayment = $totalcurrent_assessment - 2000 ;
                 $totalwithdownpayment = 2000-$downpay;

                 $total_prelim = ($withdownpayment * $student4['af_prelim_percentage']) + $totalwithdownpayment;

                 $total_midterm = $withdownpayment * $student4['af_midterm_percentage'];
                 $total_semifinal = $withdownpayment * $student4['af_semifinal_percentage'];
                 $total_final = $withdownpayment * $student4['af_final_percentage'];
                  }

                $balance_prelim = 0;
                $balance_midterm = 0;
                $balance_semifinal = 0;
                $balance_final = 0;
                
                if ($totalpayment > $total_prelim) {
                  $subtract_prelim = $totalpaid - $total_prelim;
                  if ($subtract_prelim > $total_midterm) {
                    $subtract_midterm = $subtract_prelim - $total_midterm;
                    if ($subtract_midterm > $total_semifinal) {
                      $subtract_semi = $subtract_midterm -$total_semifinal;
                      if ($subtract_semi > $total_final) {
                        $subtract_final = $subtract_semi - $total_final;
                        if ($subtract_final <= $total_final) {
                          $balance_prelim = 0;
                          $balance_midterm = 0;
                          $balance_semifinal = 0;
                          $balance_final = 0;
                        }
                      }
                      else{
                        $balance_prelim = 0;
                        $balance_midterm = 0;
                        $balance_semifinal = 0;
                        $balance_final = $total_final-$subtract_semi;
                      }
                    }
                    else{
                      $balance_prelim = 0;
                      $balance_midterm = 0;
                      $balance_semifinal = $total_semifinal-$subtract_midterm;
                      $balance_final = $total_final;
                    }
                  }
                  else{
                    $balance_prelim = 0;
                    $balance_midterm = $total_midterm-$subtract_prelim;
                    $balance_semifinal = $total_semifinal;
                    $balance_final = $total_final;

                  }
                }
                else{
                  $balance_prelim = $total_prelim-$totalpayment;
                  $balance_midterm = $total_midterm;
                  $balance_semifinal = $total_semifinal;
                  $balance_final = $total_final;

                }

              
                ?>
                    <table class="table">
                      <thead>
                <th>Examination</th>
                <th>Date of Examination</th>
                <th>Payment</th>
                </thead>
                      <tr>
                        <td>Prelim</td>
                        <td>10/10/2020</td>
                        <td><?php echo number_format($balance_prelim,2); ?></td>
                      </tr>
                       <tr>
                        <td>Midterm</td>
                        <td>11/7/2020</td>
                        <td><?php echo number_format($balance_midterm,2); ?></td>
                      </tr>
                     <tr>
                        <td>Semi-final</td>
                        <td>12/12/2020</td>
                        <td><?php echo number_format($balance_semifinal,2); ?></td>
                      </tr>
                       <tr>
                        <td>Final</td>
                        <td>1/23/2020</td>
                        <td><?php echo number_format($balance_final,2); ?></td>
                      </tr>
                      
                      
                    </table>
                  </div>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- this row will not appear when printing -->
              <div class="row no-print">
                <div class="col-12">
                  <a href="invoice-print.html" rel="noopener" target="_blank" class="btn btn-default"><i class="fa fa-print"></i> Print</a>
                  
                </div>
              </div>
            </div>
	      </section>
	     
	    </div>
	  </div>
  
  <script>
  window.addEventListener("load", window.print());
</script>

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