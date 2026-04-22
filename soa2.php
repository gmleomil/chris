<?php 
include 'includes/session.php'; 

// Ensure student session exists
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit;
}

$stuid = $student['s_id_no'];

// Get the latest period ID
$periodsql = "SELECT e.eperiod_id, CONCAT(p.period_name, ' - ', p.period_semester) as period 
              FROM tbl_enrollment e
              JOIN tbl_period p ON e.eperiod_id = p.period_id 
              WHERE e.estudent_id = '$stuid' 
              ORDER BY e.enrollment_id DESC LIMIT 1";
$periodquery = $conn->query($periodsql);
$periodrow = $periodquery->fetch_assoc();
$periodid = $periodrow['eperiod_id'];

// Get student details
$sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
$query = $conn->query($sql);
$student = $query->fetch_assoc();

// Get course details
$sql1 = "SELECT * FROM tbl_student s
         JOIN tbl_course c ON s.s_course_id = c.course_id
         WHERE s.s_id_no = '$stuid'";
$query1 = $conn->query($sql1);
$student1 = $query1->fetch_assoc();

// Get scholarship status
$sql9 = "SELECT * FROM tbl_student st
         JOIN tbl_scholarship_status ss ON st.s_scholarship = ss.scholar_id
         WHERE s_id_no = '$stuid'";
$query9 = $conn->query($sql9);
$student9 = $query9->fetch_assoc();

// Get fees and adjustments details
$sql2 = "SELECT tbl_assessment_fee.af_id, tbl_assessment_fee.af_subtotal_amount AS 'Assessment',
                ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount',
                ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) AS 'Discounted Assessment',
                tbl_assessment_fee.af_other_fee AS 'Other Fees', tbladditional.Additional AS 'Additional Fee',
                tblpetition.Petition_Amount AS 'Petition', tbl_student_paid_account_breakdown.spab_add_adjusment AS 'Additional Adjustment',
                tbl_student_paid_account_breakdown.spab_less_adjusment AS 'Less Adjustment', tbl_pre_cashiering.amount_paid AS 'Down Payment',
                ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount + tbladditional.Additional - tbl_pre_cashiering.amount_paid AS 'Total Assessment',
                tblsum.total_paid - tbl_pre_cashiering.amount_paid AS 'Total Paid',
                IF(FORMAT((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount + tbladditional.Additional) - tblsum.total_paid,2) < 0,'0.00',
                FORMAT((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount + tbladditional.Additional) - tblsum.total_paid,2)) AS 'Total Balance',
                IF(FORMAT((tblsum.total_paid - tbl_pre_cashiering.amount_paid) - (ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount + tbladditional.Additional - tbl_pre_cashiering.amount_paid),2) < 0 ,'0.00',
                FORMAT((tblsum.total_paid - tbl_pre_cashiering.amount_paid) - (ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount + tbladditional.Additional - tbl_pre_cashiering.amount_paid),2)) AS 'Excess'
        FROM tbl_assessment_fee
        JOIN tbl_pre_cashiering ON tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id
        JOIN tbl_student_paid_account_breakdown ON tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id
        JOIN tbl_assessment_institutional_discount ON tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id
        LEFT JOIN (SELECT SUM(additional_amount) AS Additional FROM tbl_assessment_additional WHERE additional_stud_id = '$stuid') tbladditional ON 1=1
        LEFT JOIN (SELECT SUM(AmountPerStudent) AS Petition_Amount FROM tbl_students_grades WHERE sg_student_id = '$stuid') tblpetition ON 1=1
        WHERE tbl_assessment_fee.af_period_id = '$periodid' AND tbl_pre_cashiering.student_id = '$stuid'";
$query2 = $conn->query($sql2);
$student2 = $query2->fetch_assoc();

// Get old account balance
$sql3 = "SELECT COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2)
                - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee
                + tblpetition.Petition_Amount) ),0) - tblsum.total_paid,0) AS 'OldAccount'
        FROM tbl_assessment_fee
        JOIN tbl_assessment_institutional_discount ON tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id
        LEFT JOIN (SELECT SUM(csh_total_amount) AS total_paid FROM tbl_cashiering WHERE csh_period_id != '$periodid' AND csh_stud_id = '$stuid') tblsum ON 1=1
        WHERE tbl_assessment_fee.af_period_id NOT IN('$periodid') AND tbl_assessment_institutional_discount.aid_student_id = '$stuid'";
$query3 = $conn->query($sql3);
$student3 = $query3->fetch_assoc();

?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
    <div class="wrapper">
        <?php include 'includes/navbar.php'; ?>

        <div class="content-wrapper">
            <div class="container">
                <section class="content">
                    <div class="invoice p-3 mb-3">
                        <h3><strong>Cronasia Foundation College Inc.</strong><br>Statement of Account</h3>
                        
                        <div class="row invoice-info">
                            <div class="col-sm-4 invoice-col">
                                <address>
                                    <strong>Name:</strong> <?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                                    <strong>ID:</strong> <?php echo $student['s_id_no'];?><br>
                                    <strong>Course:</strong> <?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                                    <strong>Scholarship:</strong> <?php echo $student9['scholar_name'];?><br>
                                </address>
                            </div>
                        </div>

                        <table class="table table-striped">
                            <tr><td>OLD ACCOUNTS:</td><td>P <?php echo number_format($student3['OldAccount'], 2); ?></td></tr>
                            <tr><td>Tuition & Misc.</td><td><?php echo number_format($student2['Assessment'], 2); ?></td></tr>
                            <tr><td>LESS: Institutional Discount</td><td><?php echo number_format($student2['Institutional Discount'], 2); ?></td></tr>
                            <tr><td>NET Tuition</td><td><?php echo number_format($student2['Discounted Assessment'], 2); ?></td></tr>
                            <tr><td>Other Fees</td><td><?php echo number_format($student2['Other Fees'], 2); ?></td></tr>
                            <tr><td>Additional Fee</td><td><?php echo number_format($student2['Additional Fee'], 2); ?></td></tr>
                        </table>

                        <div id="watermark"><h4>This is not valid for posting!</h4></div>
                    </div>
                </section>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</body>
</html>
