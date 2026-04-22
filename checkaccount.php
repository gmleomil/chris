<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('index.php');
  }

  $periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['period_id'];

 $stuid = $_SESSION['student'];
  $did = $_GET['did'];
  $sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
  $query1 = $conn->query($sql1);
  $student1 = $query1->fetch_assoc();


  $sql2 = "SELECT 
  taf.af_id, 
  taf.af_subtotal_amount AS `Assessment`, 
  ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0) AS `Institutional Discount`, 
  ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2) AS `Discounted Assessment`, 
  taf.af_other_fee AS `Other Fees`, 
  ta.Additional AS `Additional Fee`, 
  tp.Petition_Amount AS `Petition`, 
  tspb.spab_add_adjusment AS `Additional Adjustment`, 
  tspb.spab_less_adjusment AS `Less Adjustment`, 
  tpc.amount_paid AS `Down Payment`, 
  ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2)
    - tspb.spab_less_adjusment 
    + tspb.spab_add_adjusment 
    + taf.af_other_fee 
    + tp.Petition_Amount 
    + ta.Additional 
    - tpc.amount_paid AS `Total Assessment`, 
  ts.total_paid - tpc.amount_paid AS `Total Paid`, 
  IF(
    FORMAT(
      (ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2)
       - tspb.spab_less_adjusment 
       + tspb.spab_add_adjusment 
       + taf.af_other_fee 
       + tp.Petition_Amount 
       + ta.Additional) - ts.total_paid, 2
    ) < 0, '0.00',
    FORMAT(
      (ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2)
       - tspb.spab_less_adjusment 
       + tspb.spab_add_adjusment 
       + taf.af_other_fee 
       + tp.Petition_Amount 
       + ta.Additional) - ts.total_paid, 2
    )
  ) AS `Total Balance`, 
  IF(
    FORMAT(
      (ts.total_paid - tpc.amount_paid) - 
      (ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2)
       - tspb.spab_less_adjusment 
       + tspb.spab_add_adjusment 
       + taf.af_other_fee 
       + tp.Petition_Amount 
       + ta.Additional - tpc.amount_paid), 2
    ) < 0, '0.00',
    FORMAT(
      (ts.total_paid - tpc.amount_paid) - 
      (ROUND(taf.af_subtotal_amount - ROUND((taf.af_subtotal_amount * tais.aid_percentage), 0), 2)
       - tspb.spab_less_adjusment 
       + tspb.spab_add_adjusment 
       + taf.af_other_fee 
       + tp.Petition_Amount 
       + ta.Additional - tpc.amount_paid), 2
    )
  ) AS `Excess`,
  tsd.sd_amount AS `sd_amount`
FROM tbl_assessment_fee taf
JOIN tbl_pre_cashiering tpc 
  ON taf.af_id = tpc.ps_ass_id
JOIN tbl_student_paid_account_breakdown tspb 
  ON tpc.student_id = tspb.spab_stud_id 
  AND tpc.period_id = tspb.spab_period_id
JOIN tbl_assessment_institutional_discount tais 
  ON taf.af_id = tais.aid_assessment_id
JOIN (
    SELECT SUM(csh_total_amount) AS total_paid, csh_stud_id 
    FROM tbl_cashiering 
    WHERE csh_period_id = '$periodid' 
      AND csh_stud_id = '$stuid'
    GROUP BY csh_stud_id
) ts 
  ON tspb.spab_stud_id = ts.csh_stud_id
JOIN (
    SELECT 
      t5.spab_period_id AS AcadID,
      t5.spab_stud_id AS StudID, 
      IF(t6.PetitionAmount IS NULL, 0.00, t6.PetitionAmount) AS Petition_Amount 
    FROM tbl_student_paid_account_breakdown t5 
    LEFT JOIN (
        SELECT 
          t3.sg_period_id AS PeriodID, 
          t3.sg_student_id AS StudentID, 
          SUM(t4.AmountPerStudent) AS PetitionAmount 
        FROM tbl_students_grades t3 
        LEFT JOIN (
            SELECT 
              t1.class_schedule_id AS ClassID, 
              t1.cs_amount AS Amount, 
              COUNT(t3.Enrolled) AS Enrolled, 
              t1.cs_amount / t3.Enrolled AS AmountPerStudent 
            FROM tbl_class_schedule t1 
            LEFT JOIN tbl_students_grades t2 
              ON t1.class_schedule_id = t2.sg_class_id 
            LEFT JOIN (
                SELECT COUNT(sg_class_id) AS Enrolled, t0.sg_class_id AS class_id 
                FROM tbl_students_grades t0 
                WHERE t0.sg_grade_status = 'Enrolled' 
                GROUP BY t0.sg_class_id
            ) t3 
              ON t1.class_schedule_id = t3.class_id 
              AND t2.sg_class_id = t3.class_id 
            WHERE t2.sg_student_id = '$stuid' 
            GROUP BY t1.class_schedule_id
        ) t4 
          ON t3.sg_class_id = t4.ClassID 
        WHERE t3.sg_student_id = '$stuid' 
        GROUP BY t3.sg_period_id
    ) t6 
      ON t5.spab_period_id = t6.PeriodID 
    WHERE t5.spab_stud_id = '$stuid' 
      AND t5.spab_period_id = '$periodid'
) tp 
  ON tspb.spab_stud_id = tp.StudID 
  AND tspb.spab_period_id = tp.AcadID
JOIN (
    SELECT DISTINCT(spab_period_id) AS PeriodID, 
           spab_stud_id AS StudID, 
           IFNULL(Additional, 0) AS Additional 
    FROM tbl_student_paid_account_breakdown 
    LEFT JOIN (
         SELECT additional_period_id AS PeriodID, 
                additional_stud_id AS StudID, 
                SUM(additional_amount) AS Additional 
         FROM tbl_assessment_additional 
         WHERE additional_stud_id = '$stuid' 
         GROUP BY additional_period_id
    ) t1 
      ON tbl_student_paid_account_breakdown.spab_stud_id = t1.StudID 
      AND tbl_student_paid_account_breakdown.spab_period_id = t1.PeriodID 
    WHERE spab_stud_id = '$stuid'
) ta 
  ON tspb.spab_stud_id = ta.StudID 
  AND tspb.spab_period_id = ta.PeriodID
LEFT JOIN tbl_student_discounts tsd 
  ON tsd.sd_student_id = '$stuid' 
  AND tsd.sd_period_id = '$periodid'
WHERE 
  taf.af_id = tpc.ps_ass_id 
  AND tpc.student_id = tspb.spab_stud_id 
  AND tpc.period_id = tspb.spab_period_id 
  AND taf.af_id = tspb.spab_ass_id 
  AND taf.af_id = tais.aid_assessment_id 
  AND tpc.ps_ass_id = tais.aid_assessment_id 
  AND tspb.spab_ass_id = tais.aid_assessment_id 
  AND tpc.student_id = tais.aid_student_id 
  AND tspb.spab_stud_id = tais.aid_student_id 
  AND tpc.period_id = tais.aid_period_id 
  AND tspb.spab_period_id = tais.aid_period_id 
  AND tspb.spab_stud_id = ts.csh_stud_id 
  AND tpc.student_id = ts.csh_stud_id 
  AND tspb.spab_stud_id = tp.StudID 
  AND tspb.spab_period_id = tp.AcadID 
  AND tspb.spab_stud_id = ta.StudID 
  AND tspb.spab_period_id = ta.PeriodID 
  AND tspb.spab_stud_id = '$stuid'  
  AND tpc.period_id = '$periodid';";
  $query2 = $conn->query($sql2);
  $student2 = $query2->fetch_assoc();

    $sql3 = "SELECT COALESCE(COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee + tblpetition.Petition_Amount) ),0) - tblsum.total_paid,0) AS 'OldAccount' FROM (((((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount) JOIN tbl_period) JOIN (SELECT COALESCE(sum(csh_total_amount),0) as 'total_paid', csh_stud_id FROM tbl_cashiering, tbl_period where tbl_cashiering.csh_period_id = tbl_period.period_id and period_id NOT IN('$periodid') and csh_stud_id = '$stuid') as tblsum) JOIN (select t5.spab_period_id as 'AcadID',t5.spab_stud_id as 'StudID', if(t6.PetitionAmount is NULL, 0.00, t6.PetitionAmount) as 'Petition_Amount' from tbl_student_paid_account_breakdown t5 LEFT JOIN (select t3.sg_period_id as 'PeriodID', t3.sg_student_id as 'StudentID', SUM(t4.AmountPerStudent) as 'PetitionAmount' from tbl_students_grades t3 LEFT JOIN (SELECT t1.class_schedule_id as 'ClassID', t1.cs_amount as 'Amount', count(t2.sg_student_id) as 'Enrolled', t1.cs_amount/count(t2.sg_student_id) as 'AmountPerStudent' FROM tbl_class_schedule t1 LEFT JOIN tbl_students_grades t2 ON t1.class_schedule_id = t2.sg_class_id WHERE cs_is_petition = 'Yes' group by t1.`class_schedule_id`) t4 ON t3.sg_class_id = t4.ClassID where t3.sg_student_id = '$stuid' group by t3.sg_period_id) as t6 ON t5.spab_period_id = t6.PeriodID JOIN tbl_period t7 ON t5.spab_period_id = t7.period_id where spab_stud_id = '$stuid' and t7.period_id NOT IN('$periodid')) as tblpetition WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id AND tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_pre_cashiering.period_id = tbl_period.period_id and tbl_student_paid_account_breakdown.spab_stud_id = tblsum.csh_stud_id and tbl_pre_cashiering.student_id = tblsum.csh_stud_id and tbl_student_paid_account_breakdown.spab_stud_id = tblpetition.StudID and tbl_student_paid_account_breakdown.spab_period_id = tblpetition.AcadID and tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' and tbl_assessment_fee.af_period_id NOT IN('$periodid');";
  $query3 = $conn->query($sql3);
  $student3 = $query3->fetch_assoc();


  $oldacc     = $student3['OldAccount'];
  $netass     = $student2['Discounted Assessment'];
  $otherfee   = $student2['Other Fees'];
  $petition   = $student2['Petition'];
  $additional = $student2['Additional Fee'];

 $currentass = $netass + $otherfee + $oldacc;
                  

  $downpay       = $student2['Down Payment'];
  $totalpaid     = $student2['Total Paid'];
  $totaldiscount = $student2['sd_amount']; 

  $totalpayment = $downpay + $totalpaid;

  $currentbal = $currentass - ($downpay + $totalpaid + $totaldiscount) + $petition + $additional;

  $afid = $student2['af_id'];
                $sql4 = "SELECT af_prelim_percentage, af_midterm_percentage, af_semifinal_percentage, af_final_percentage from tbl_assessment_fee where af_period_id = '$periodid' and af_id = '$afid'";
                $query4 = $conn->query($sql4);
                $student4 = $query4->fetch_assoc();

 // Calculate the installment breakdown.
  if ($totaldiscount > 0) {
      // Discount branch.
      if ($downpay < 2000) {
          // Compute the shortfall required for downpayment.
          $remaining_down = 2000 - $downpay;
          // To ensure the total installments sum to currentbal, subtract the deficit before dividing.
          $installment = ($currentbal - $remaining_down) / 4;
          $balance_prelim    = $installment + $remaining_down;
          $balance_midterm   = $installment;
          $balance_semifinal = $installment;
          $balance_final     = $installment;
      } else {
          // If downpayment meets or exceeds 2000, divide evenly.
          $installment = $currentbal / 4;
          $balance_prelim    = $installment;
          $balance_midterm   = $installment;
          $balance_semifinal = $installment;
          $balance_final     = $installment;
      }
  } else {
      // No discount: Use the original logic based on the downpayment condition.
      $totalcurrbal = $currentass - $downpay + $petition + $additional;

      if ($downpay >= 2000) {
          $total_prelim    = $totalcurrbal * $student4['af_prelim_percentage'];
          $total_midterm   = $totalcurrbal * $student4['af_midterm_percentage'];
          $total_semifinal = $totalcurrbal * $student4['af_semifinal_percentage'];
          $total_final     = $totalcurrbal * $student4['af_final_percentage'];
      } else {
          $withdownpayment      = $totalcurrbal - 2000;
          $totalwithdownpayment = 2000;
          $total_prelim    = $withdownpayment * $student4['af_prelim_percentage'] + $totalwithdownpayment;
          $total_midterm   = $withdownpayment * $student4['af_midterm_percentage'];
          $total_semifinal = $withdownpayment * $student4['af_semifinal_percentage'];
          $total_final     = $withdownpayment * $student4['af_final_percentage'];
      }

      // Deduct any payments already made to determine the remaining installment balances.
      if ($totalpaid > $total_prelim) {
          $subtract_prelim = $totalpaid - $total_prelim;
          if ($subtract_prelim > $total_midterm) {
              $subtract_midterm = $subtract_prelim - $total_midterm;
              if ($subtract_midterm > $total_semifinal) {
                  $subtract_semi = $subtract_midterm - $total_semifinal;
                  if ($subtract_semi > $total_final) {
                      $subtract_final = $subtract_semi - $total_final;
                      if ($subtract_final <= $total_final) {
                          $balance_prelim    = 0;
                          $balance_midterm   = 0;
                          $balance_semifinal = 0;
                          $balance_final     = 0;
                      }
                  } else {
                      $balance_prelim    = 0;
                      $balance_midterm   = 0;
                      $balance_semifinal = 0;
                      $balance_final     = $total_final - $subtract_semi;
                  }
              } else {
                  $balance_prelim    = 0;
                  $balance_midterm   = 0;
                  $balance_semifinal = $total_semifinal - $subtract_midterm;
                  $balance_final     = $total_final;
              }
          } else {
              $balance_prelim    = 0;
              $balance_midterm   = $total_midterm - $subtract_prelim;
              $balance_semifinal = $total_semifinal;
              $balance_final     = $total_final;
          }
      } else {
          $balance_prelim    = $total_prelim - $totalpaid;
          $balance_midterm   = $total_midterm;
          $balance_semifinal = $total_semifinal;
          $balance_final     = $total_final;
      }
  }

?>