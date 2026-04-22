<?php include 'includes/session.php'; ?>
<?php
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit();
}

$did = $_GET['did'];
$stuid = $_SESSION['student'];

// Fetch student details in one optimized query
$sql = "SELECT 
            s.s_id_no, s.s_fn, s.s_ln, s.s_yr_lvl,
            c.course_code,
            ss.scholar_name,
            p.period_id, CONCAT(p.period_name, ' - ', p.period_semester) AS period
        FROM tbl_student s
        LEFT JOIN tbl_course c ON s.s_course_id = c.course_id
        LEFT JOIN tbl_scholarship_status ss ON s.s_scholarship = ss.scholar_id
        LEFT JOIN tbl_period p ON p.period_status = 'Active'
        WHERE s.s_id_no = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $stuid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

$periodid = $student['period_id'];

// Fetch exam division details
$sqldiv = "SELECT period_division FROM tbl_period_div WHERE id = ?";
$stmt = $conn->prepare($sqldiv);
$stmt->bind_param("i", $did);
$stmt->execute();
$divs = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch permit number
$sqlpermit = "SELECT permit_no 
              FROM tbl_permit 
              WHERE student_id = ? AND div_id = ? AND period_id = ?";
$stmt = $conn->prepare($sqlpermit);
$stmt->bind_param("sii", $stuid, $did, $periodid);
$stmt->execute();
$permitss = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch student's current semester subjects
$sql5 = "SELECT 
            sub.subject_code AS 'Subject Code',
            sub.subject_description AS 'Subject Desc.',
            sub.subject_units AS 'Units',
            CONCAT(emp.emp_first_name, ' ', emp.emp_last_name) AS 'Instructor'
        FROM tbl_class_schedule cs
        JOIN tbl_class_block cb ON cs.class_block_id = cb.cb_id
        JOIN tbl_subject sub ON cs.cssubject_id = sub.subject_id
        JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
        JOIN tbl_employee emp ON cs.csemp_id = emp.emp_id
        JOIN tbl_students_grades sg ON cs.class_schedule_id = sg.sg_class_id
        JOIN tbl_enrollment e ON e.estudent_id = sg.sg_student_id
        WHERE e.estudent_id = ? AND e.eperiod_id = ? AND sg.sg_period_id = ?";
$stmt = $conn->prepare($sql5);
$stmt->bind_param("sii", $stuid, $periodid, $periodid);
$stmt->execute();
$result5 = $stmt->get_result();
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">

<style>
@page {
    size: 8.5in 6.5in; /* Half of legal-size (8.5" x 13") */
    margin: 0; /* No margins for exact fit */
}

body {
    font-family: Arial, sans-serif;
    font-size: 85%;
    width: 8.5in;
    box-sizing: border-box;
    padding: 10px;
}

.container {
    width: 8.5in;
    border: 2px solid black;
    padding: 10px;
    position: absolute;
    left: 0; /* Align to the left */
    top: 0;
    padding-bottom: 20px; /* Adjust bottom padding for spacing */
}

h3 {
    text-align: center;
    font-size: 130%;
}

.table-bordered {
    border-collapse: collapse;
    width: 100%;
}

.table-bordered th, .table-bordered td {
    border: 1px solid black;
    padding: 5px;
    text-align: left;
}

.logo {
    position: absolute;
    left: 30px;
    top: 10px;
    width: 35px;
    height: 35px;
}

.footer {
    text-align: center;
    font-size: 80%;
    margin-top: 10px;
}

@media print {
    body {
        margin: 0;
        padding: 10px;
    }
    .wrapper, .content-wrapper, .container {
        width: 100%;
        margin: 0 auto;
        position: absolute;
        left: 0; /* Align to the left */
        height: auto; /* Allow the content to expand naturally */
    }
    .footer {
        position: absolute;
        bottom: 0;
        width: 100%;
    }
}
</style>

<div class="wrapper">
    <div class="content-wrapper">
        <div class="container">
            <section class="content">
                <div class="invoice p-3 mb-3">
                    <div class="row">
                        <div class="col-12">
                            <h3>
                                <img src="ggggg.png" class="logo">
                                <strong>Cronasia Foundation College Inc.</strong><br>
                                PERMIT - <?php echo $divs['period_division']; ?>
                            </h3>
                        </div>
                    </div>
                    <div class="row invoice-info">
                        <div class="col-12">
                            <address>
                                <strong>Name of Student: </strong><?php echo $student['s_fn'] . ' ' . $student['s_ln']; ?><br>
                                <strong>ID Number: </strong><?php echo $student['s_id_no']; ?><br>
                                <strong>Course/Year Level: </strong><?php echo $student['course_code'] . ' - ' . $student['s_yr_lvl']; ?><br>
                                <strong>Academic Year: </strong><?php echo $student['period']; ?><br>
                                <strong>Permit No.: </strong><?php echo $permitss['permit_no'] ?? 'N/A'; ?><br>
                            </address>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Description</th>
                                        <th>Instructor</th>
                                        <th>Units</th>
                                        <th>Signature</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student5 = $result5->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $student5['Subject Code']; ?></td>
                                        <td><?php echo $student5['Subject Desc.']; ?></td>
                                        <td><?php echo $student5['Instructor']; ?></td>
                                        <td><?php echo $student5['Units']; ?></td>
                                        <td> </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="footer">
                        <strong>Generated from Cronasia Portal</strong>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
window.addEventListener("load", function() {
    window.print();
});
</script>

</body>
</html>
