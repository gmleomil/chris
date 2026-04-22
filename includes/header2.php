<?php 
include 'includes/session.php'; 

// Ensure student session exists
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit;
}

// Function to get the latest enrollment period ID
function getCurrentPeriodId($stuid) {
    global $conn;
    $sql = "SELECT e.eperiod_id FROM tbl_enrollment e 
            JOIN tbl_period p ON e.eperiod_id = p.period_id
            WHERE e.estudent_id = '$stuid' 
            ORDER BY e.enrollment_id DESC LIMIT 1";
    $query = $conn->query($sql);
    if ($query->num_rows > 0) {
        $row = $query->fetch_assoc();
        return $row['eperiod_id'];
    }
    return null;
}

// Function to get student details
function getStudentDetails($stuid) {
    global $conn;
    $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
    $query = $conn->query($sql);
    return $query->fetch_assoc();
}

// Function to get student course details
function getCourseDetails($stuid) {
    global $conn;
    $sql = "SELECT c.course_code, s.s_yr_lvl FROM tbl_student s 
            JOIN tbl_course c ON s.s_course_id = c.course_id 
            WHERE s.s_id_no = '$stuid'";
    $query = $conn->query($sql);
    return $query->fetch_assoc();
}

// Function to get scholarship status
function getScholarshipStatus($stuid) {
    global $conn;
    $sql = "SELECT ss.scholar_name FROM tbl_student s 
            JOIN tbl_scholarship_status ss ON s.s_scholarship = ss.scholar_id 
            WHERE s.s_id_no = '$stuid'";
    $query = $conn->query($sql);
    return $query->fetch_assoc();
}

// Function to get student assessment fees
function getFeesDetails($stuid, $periodid) {
    global $conn;
    $sql = "SELECT af.af_id, af.af_subtotal_amount AS Assessment, 
                   ROUND((af.af_subtotal_amount * aid.aid_percentage),0) AS Institutional_Discount, 
                   ROUND(af.af_subtotal_amount - ROUND((af.af_subtotal_amount * aid.aid_percentage),0),2) AS Discounted_Assessment, 
                   af.af_other_fee AS Other_Fees, 
                   COALESCE(additional.Additional,0) AS Additional_Fee, 
                   COALESCE(petition.Petition_Amount,0) AS Petition,
                   spab.spab_add_adjusment AS Additional_Adjustment,
                   spab.spab_less_adjusment AS Less_Adjustment,
                   pc.amount_paid AS Down_Payment,
                   (af.af_subtotal_amount - ROUND((af.af_subtotal_amount * aid.aid_percentage),0) - spab.spab_less_adjusment + spab.spab_add_adjusment + af.af_other_fee + petition.Petition_Amount + additional.Additional - pc.amount_paid) AS Total_Assessment
            FROM tbl_assessment_fee af
            JOIN tbl_pre_cashiering pc ON af.af_id = pc.ps_ass_id
            JOIN tbl_student_paid_account_breakdown spab ON pc.student_id = spab.spab_stud_id
            JOIN tbl_assessment_institutional_discount aid ON af.af_id = aid.aid_assessment_id
            LEFT JOIN (SELECT SUM(additional_amount) AS Additional FROM tbl_assessment_additional WHERE additional_stud_id = '$stuid') additional ON 1=1
            LEFT JOIN (SELECT SUM(AmountPerStudent) AS Petition_Amount FROM tbl_students_grades WHERE sg_student_id = '$stuid') petition ON 1=1
            WHERE af.af_period_id = '$periodid' AND pc.student_id = '$stuid'";

    $query = $conn->query($sql);
    return $query->fetch_assoc();
}

// Function to get old account balance
function getOldAccount($stuid, $periodid) {
    global $conn;
    $sql = "SELECT COALESCE(SUM(af.af_subtotal_amount - aid.aid_percentage),0) - COALESCE(SUM(tblsum.total_paid),0) AS OldAccount
            FROM tbl_assessment_fee af
            JOIN tbl_assessment_institutional_discount aid ON af.af_id = aid.aid_assessment_id
            LEFT JOIN (SELECT SUM(csh_total_amount) AS total_paid FROM tbl_cashiering WHERE csh_period_id != '$periodid' AND csh_stud_id = '$stuid') tblsum ON 1=1
            WHERE af.af_period_id NOT IN('$periodid') AND aid.aid_student_id = '$stuid'";
    
    $query = $conn->query($sql);
    return $query->fetch_assoc();
}

// Fetch necessary details
$stuid = $_SESSION['student'];
$periodid = getCurrentPeriodId($stuid);
$student = getStudentDetails($stuid);
$courseDetails = getCourseDetails($stuid);
$scholarshipStatus = getScholarshipStatus($stuid);
$feesDetails = getFeesDetails($stuid, $periodid);
$oldAccount = getOldAccount($stuid, $periodid);
?>
