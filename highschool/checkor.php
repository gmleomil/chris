<?php
	include 'includes/session.php';

	$stuid = $_SESSION['student'];
	$sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
	$query1 = $conn->query($sql1);
	$student1 = $query1->fetch_assoc();

	$sql2 = "SELECT tbl_assessment_fee.af_subtotal_amount as 'Assessment', ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount', ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) as 'Discounted Assessment',tbl_pre_cashiering.amount_paid AS 'Down Payment', tbl_assessment_fee.af_other_fee as 'Other Fees',tbl_student_paid_account_breakdown.spab_add_adjusment AS 'Additional Adjustment', tbl_student_paid_account_breakdown.spab_less_adjusment AS 'Less Adjustment',ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee,2) AS 'Total Assessment', spab_total_paid AS 'Total Paid', (ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid AS 'Total Balance', af_id FROM ((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id and tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id and tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id and tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' AND tbl_assessment_fee.af_period_id = 2";
	$query2 = $conn->query($sql2);
	$student2 = $query2->fetch_assoc();

		$sql3 = "SELECT COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee) - spab_total_paid),0) AS 'OldAccount' FROM((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id AND tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' and af_period_id NOT IN(select `af_period_id` from tbl_assessment_fee where af_period_id = 2)";
	$query3 = $conn->query($sql3);
	$student3 = $query3->fetch_assoc();

	$oldacc = $student3['OldAccount'];
    $netass = $student2['Discounted Assessment'];
    $otherfee = $student2['Other Fees'];
	$currentass = $netass + $otherfee + $oldacc;
	$downpay = $student2['Down Payment'];
    $totalpaid = $student2['Total Paid'];
	$totalpayment = $downpay + $totalpaid;
    $currentbal = $currentass - $totalpayment;
    

	if(isset($_POST['check'])){


		$ornumber = $_POST['ornumber'];

		if ($currentbal == 0) {
			header('location: permit.php');
		}
		else{

		$sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
		$query = $conn->query($sql);
		$data = $query->fetch_assoc();

		$scholarship = $data['s_scholarship'];

		if ($scholarship == 3) {
			
			$sql1 = "SELECT * FROM tbl_cashiering WHERE csh_stud_id = '$stuid' ORDER BY csh_id DESC LIMIT 1";
			$query1= $conn->query($sql1);
			$data1 = $query1->fetch_assoc();

			$ornumber1 = $data1['csh_ornumber'];


			if($query->num_rows > 0 && $ornumber1 > 274701){
				header('location: permit.php');
			}
			else{
				$_SESSION['error'] = 'Invalid OR Number';
				header('location: permitopen.php');
				}
		}
		else{
			$sql2 = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid' and s_scholarship = '$scholarship'";
			$query2 = $conn->query($sql2);

			if ($query2->num_rows > 0) {
				header('location: permit.php');
				}
				else{
				$_SESSION['error'] = 'Invalid OR Number';
				header('location: permitopen.php');
				}

		}
		

	}
}
	else{
		$_SESSION['error'] = 'Invalid OR Number';
		header('location: permitopen.php');
	}


?>