<?php include 'includes/session.php'; ?>

<?php
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit();
}

$stuid = $_SESSION['student'];

// Fetch student details along with course and scholarship information
$sql = "SELECT 
            s.*, 
            c.course_code, 
            ss.scholar_name 
        FROM tbl_student s
        LEFT JOIN tbl_course c ON s.s_course_id = c.course_id
        LEFT JOIN tbl_scholarship_status ss ON s.s_scholarship = ss.scholar_id
        WHERE s.s_id_no = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $stuid);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get active academic period
$sql_period = "SELECT period_id, CONCAT(period_name, ' - ', period_semester) AS period 
               FROM tbl_period 
               WHERE period_status = 'Active'";
$periodquery = $conn->query($sql_period);
$periodrow = $periodquery->fetch_assoc();
$periodid = $periodrow['period_id'];

// Fetch all exam periods dynamically
$sql_exams = "SELECT * FROM tbl_period_div WHERE id != 5 ORDER BY id";
$exam_query = $conn->query($sql_exams);
$exams = [];
while ($row = $exam_query->fetch_assoc()) {
    $exams[] = $row;
}
?>

<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<style>
    .f {
        font-size: 120%;
    }
    .responsive {
        width: 40px;
        height: 40px;
        display: block;
        margin-left: 280px;
        margin-right: auto;
    }
    h3 {
        text-align: center;
    }
</style>

<div class="wrapper">
    <?php include 'includes/navbar.php'; ?>

    <div class="content-wrapper">
        <div class="container">
            <section class="content">
                <div class="invoice p-3 mb-3">
                    <?php
                    if (isset($_SESSION['error'])) {
                        echo "<div class='alert alert-danger'>{$_SESSION['error']}</div>";
                        unset($_SESSION['error']);
                    }
                    ?>

                    <div class="row">
                        <div class="col-12">
                            <h3>
                                <strong>Cronasia Foundation College Inc.</strong><br>
                                PERMIT
                            </h3>
                        </div>
                    </div>

                    <div class="row invoice-info">
                        <div class="col-sm-4 invoice-col">
                            <address>
                                <strong>Name of Student: </strong><?php echo $student['s_fn'] . ' ' . $student['s_ln']; ?><br>
                                <strong>ID Number: </strong><?php echo $student['s_id_no']; ?><br>
                                <strong>Course/Year Level: </strong><?php echo $student['course_code'] . ' - ' . $student['s_yr_lvl']; ?><br>
                                <strong>Academic Year: </strong><?php echo $periodrow['period']; ?><br>
                                <strong>Scholarship Status: </strong><?php echo $student['scholar_name']; ?><br>
                            </address>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <p class="lead">Instructions:</p>
                            <p class="text well well-sm" style="margin-top: 10px;">
                                Click "Enter Exam" then input your Official Receipt Number. Your OR will be activated 6 hours after payment or upon receipt by Ma’am Claudjean or Ma’am Tine. For queries, please contact Mr. Leomil Jay Duran.
                            </p>
                        </div>
                        <div class="col-12 table-responsive">
                            <table class="table table-striped">
                                <thead>
                                <tr>
                                    <th>Examination</th>
                                    <th>Date of Exam</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($exams as $exam): ?>
                                    <tr>
                                        <td><?php echo strtoupper($exam['period_division']); ?></td>
                                        <td><?php echo date("F Y", strtotime($exam['exam_date'])); ?></td>
                                        <td>
                                            <span class="label label-<?php echo ($exam['status'] == 0) ? 'danger' : 'success'; ?>">
                                                <?php echo ($exam['status'] == 0) ? 'Not Available' : 'Available'; ?>
                                            </span>
                                        </td>
                                        <td>
    <?php 
    // Check if the student is already in the permit table for the exam division and active period
    $sql_check_permit = "SELECT * FROM tbl_permit 
                         WHERE student_id = ? 
                         AND div_id = ? 
                         AND period_id = ?";
    $stmt_check = $conn->prepare($sql_check_permit);
    $stmt_check->bind_param("sii", $stuid, $exam['id'], $periodid);
    $stmt_check->execute();
    $permit_result = $stmt_check->get_result();
    $stmt_check->close();

    // If the permit exists for this exam and period, provide direct access to the exam
    if ($permit_result->num_rows > 0): ?>
        <!-- Direct Access to Exam -->
        <button onclick="window.location='permit.php?did=<?php echo $exam['id']; ?>'" 
                class='btn btn-success btn-sm edit btn-flat'>
            <i class='fa fa-user'></i> Enter Exam
        </button>
    <?php else: ?>
        <?php if ($exam['status'] == 0): ?>
            <!-- Exam is not available -->
            <button class='btn btn-success btn-sm edit btn-flat' type="button" disabled>
                <i class='fa fa-user'></i> Enter Exam
            </button>
        <?php else: ?>
            <!-- Evaluation Required: Open Modal -->
            <button class='btn btn-success btn-sm edit btn-flat' type="button" data-target="#addeval" data-toggle="modal" data-id="<?php echo $exam['id']; ?>">
    <i class='fa fa-user'></i> Enter Exam
</button>
        <?php endif; ?>
    <?php endif; ?>
</td>
    
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </section>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <?php include 'addor.php'; ?>
    <?php include 'addevaluate.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
    $('button[data-target="#addeval"]').on('click', function() {
        // Get the exam ID from the data-id attribute of the button
        var examId = $(this).data('id');
        
        // Set the exam ID to the hidden input inside the modal
        $('#examId').val(examId);
        
        // Optionally, if you want to preselect the exam period, do it here
        // You can fetch the exam period (Prelim, Midterm, Finals) dynamically if needed
        var examPeriod = $(this).data('examperiod'); // Assuming you set this in data-examperiod on button
        $('#exam_period').val(examPeriod);  // Set the dropdown to the correct exam period (Prelim, Midterm, Finals)
    });
</script>
</body>
</html>
