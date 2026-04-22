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

h1 {text-align: center;}
</style>
<div class="wrapper">

	<?php include 'includes/navbar.php'; ?>
	 
	  <div class="content-wrapper">
	    <div class="container">

	      <!-- Main content -->
	      <section class="content">
	        <div class="row">
	        	<div class="col-sm-10 col-sm-offset-1">
	        		<div class="invoice p-3 mb-3">
	        			<div class="box-header with-border">
	        				<h1 class="float-right">STATEMENT OF ACCOUNT</h1>
	        				
	        			<div class="row invoice-info">
	        				<div>
	        				<h4  class="pull-left"><strong>ID Number:</strong> <?php echo $student['s_id_no'];?> </h4><br><br>  
	        				<h4  class="pull-left"><strong>Name of Student:</strong> <?php echo $student['s_fn'].' '.$student['s_ln']; ?></h4><br><br> 
	        				<h4  class="pull-left"><strong>Course/ Year:</strong> <?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?> </h4>
	        				</div>
	        				<br><br>
	        				<p align="center">-------------------------------------------------------------------------------------------------------------------------------------------------------------</p>
	        				<div class="box-body">
	        				<table class="table table-bordered table-striped">
			        			<thead>
			        				
			        				
			        			</thead>
			        			<tbody>
	
			        						<tr>
			        							<td><strong>OLD ACCOUNTS: </strong></td>
			        							<td> </td>
			        							<td>P <?php echo number_format($student3['OldAccount'],2);?></td>
			        							
			        						</tr>
			        						<tr>
			        							<td><strong>Tuition and Misc. </strong></td>
			        							<td><?php echo number_format($student2['Assessment'],2);?></td>
			        							<td> </td>
			        							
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
			        							<td><strong>ADD: </strong>Other Fees </td>
			        							<td></td>
			        							<td><?php echo number_format($student2['Other Fees'],2);?></td>
			        							
			        						</tr>
			        					
			        			</tbody>
			        		</table>
	        			</div>
	        				<p align="center">-------------------------------------------------------------------------------------------------------------------------------------------------------------</p>
	        				<div class="box-body">
	        				<table class="table table-bordered table-striped">
			        			<thead>
			        				<?php
	        				$oldacc = $student3['OldAccount'];
	        				$netass = $student2['Discounted Assessment'];
	        				$otherfee = $student2['Other Fees'];

	        				$currentass = $netass + $otherfee + $oldacc;


	        				?>
			        				
			        			</thead>
			        			<tbody>
			        				<?php 
	        				$downpay = $student2['Down Payment'];
	        				$totalpaid = $student2['Total Paid'];

	        				$totalpayment = $downpay + $totalpaid;


	        				?>
	
			        			<tr>
			        							<td><strong>CURRENT ASSESSMENT  </strong></td>
			        							<td></td>
			        							<td><?php echo number_format($currentass, 2); ?></td>
			        							
			        			</tr>
			        			<tr>
			        							<td><strong>LESS: </strong>Downpayment and Payment</td>
			        							<td></td>
			        							<td><?php echo number_format($totalpayment, 2); ?></td>
			        							
			        			</tr>
			        					
			        			</tbody>
			        		</table>
	        			</div>
	        			<p align="center">-------------------------------------------------------------------------------------------------------------------------------------------------------------</p>
	        			<div class="f">
	        				<table class="table table-bordered table-striped">
			        			<thead>
			        		<?php 
	        				$currentbal = $currentass - $totalpayment;

	        				?>
			        				
			        			</thead>
			        			<tbody>
			        				
	
			        			<tr>
			        							<td><strong>CURRENT BALANCE  </strong></td>
			        							<td></td>
			        							<td><strong><?php echo number_format($currentbal, 2); ?></strong></td>
			        							
			        			</tr>
			        				
			        			</tbody>
			        		</table>
	        			</div>
	        			</div>
	        			<?php 
	        			$afid = $student2['af_id'];
						$sql4 = "SELECT af_prelim_percentage, af_midterm_percentage, af_semifinal_percentage, af_final_percentage from tbl_assessment_fee where af_period_id = 2 and af_id = '$afid'";
						$query4 = $conn->query($sql4);
						$student4 = $query4->fetch_assoc();
						if ($downpay >= 2000) {
							$prelim = $currentbal * $student4['af_prelim_percentage'];
							$midterm = $currentbal * $student4['af_midterm_percentage'];
							$semi = $currentbal * $student4['af_semifinal_percentage'];
							$final = $currentbal * $student4['af_final_percentage'];
						}
						elseif ($downpay < 2000) {
							$withdown = $currentass - 2000 ;
							$lack = 2000-$downpay;

							$prelim = ($withdown * $student4['af_prelim_percentage']) + $lack;
							$midterm = $withdown * $student4['af_midterm_percentage'];
							$semi = $withdown * $student4['af_semifinal_percentage'];
							$final = $withdown * $student4['af_final_percentage'];
							

						}

						$balanceprelim = $prelim - $totalpaid;
						$balancemidterm = $midterm;
						$balancesemi = $semi;
						$balancefinal = $final;
						if ($balanceprelim < 0) {
							$balancemidterm = $midterm + $balanceprelim;
							$balanceprelim = 0;
							




						}
							
	        		
	        			?>
	        			</div>
	        			<div class="box-body">
	        				<table class="table table-bordered table-striped">
			        			<thead>
			        				
			        				<th>Examination</th>
			        				<th>Date of Examination</th>
			        				<th>Payment</th>
			        			</thead>
			        			<tbody>
	
			        						<tr>
			        							<td>Prelim</td>
			        							<td>10/10/2020</td>
			        							<td><?php echo number_format($prelim,2); ?></td>
			        							
			        						</tr>
			        						<tr>
			        							<td>Midterm</td>
			        							<td>11/7/2020</td>
			        							<td><?php echo number_format($midterm,2); ?></td>
			        							
			        						</tr>
			        						<tr>
			        							<td>Semi-Final</td>
			        							<td>12/12/2020</td>
			        							<td><?php echo number_format($semi,2); ?></td>
			        							
			        						</tr>
			        						<tr>
			        							<td>Finals</td>
			        							<td>1/23/2020</td>
			        							<td><?php echo number_format($final,2); ?></td>
			        							
			        						</tr>
			        					
			        			</tbody>
			        		</table>
	        			</div>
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