<?php include 'includes/session.php'; ?>
<?php
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('location: index.php');
    exit();
}

if (isset($_GET['class_id'])) {
    $class_id = $_GET['class_id'];
    $student_id = $_SESSION['student']; // Assuming student ID is stored in session

    // Fetch class details
    $sql_class_details = "SELECT 
        cs.class_schedule_id as 'Code', 
        cb.cb_code as 'Section', 
        s.subject_code as 'SubjCode', 
        s.subject_description as 'SubjectDescription', 
        ds.ds_code as 'Day', 
        cs.time_start_schedule as 'StartTime', 
        cs.time_end_schedule as 'EndTime', 
        CONCAT(e.emp_first_name, ' ', e.emp_last_name) AS teacher_name, 
        cs.messenger 
        FROM tbl_class_schedule cs
        JOIN tbl_class_block cb ON cs.class_block_id = cb.cb_id
        JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
        JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
        JOIN tbl_employee e ON cs.csemp_id = e.emp_id
        WHERE cs.class_schedule_id = '$class_id' 
        AND cs.is_active = 'Active'";
    $query_class_details = $conn->query($sql_class_details);

    if ($query_class_details->num_rows > 0) {
        $class_details = $query_class_details->fetch_assoc();
    } else {
        echo "<script>alert('Class not found'); window.location.href='index.php';</script>";
        exit;
    }

    // Fetch total and done materials
    $sql_progress = "SELECT 
        COUNT(*) AS total_materials,
        SUM(CASE WHEN ms.status = 'Done' THEN 1 ELSE 0 END) AS done_materials
        FROM rem_material m
        LEFT JOIN rem_material_status ms 
        ON m.id = ms.material_id AND ms.student_id = '$student_id'
        WHERE m.class_id = '$class_id'";
    $query_progress = $conn->query($sql_progress);
    $progress_data = $query_progress->fetch_assoc();

    $total_materials = $progress_data['total_materials'];
    $done_materials = $progress_data['done_materials'];
    $progress_percentage = $total_materials > 0 ? round(($done_materials / $total_materials) * 100, 1) : 0;

    // Fetch announcements
    $sql_announcements = "SELECT * FROM rem_announcement 
        WHERE class_id = '$class_id' 
        ORDER BY date_posted DESC";
    $query_announcements = $conn->query($sql_announcements);

    // Fetch materials
    $sql_materials = "SELECT 
        m.id, 
        m.activityName, 
        m.activity, 
        m.dateposted, 
        m.materialLink, 
        IF(ms.status IS NULL, 
            IF(m.activity = 'Video', 'Not Watched', 'Not Done'), 
            IF(m.activity = 'Video', 'Watched', 'Done')) AS material_status 
        FROM rem_material m 
        LEFT JOIN rem_material_status ms 
        ON m.id = ms.material_id AND ms.student_id = '$student_id' 
        WHERE m.class_id = '$class_id' 
        ORDER BY m.dateposted DESC";
    $query_materials = $conn->query($sql_materials);
} else {
    header('location: index.php');
    exit();
}
?>
<?php include 'includes/header.php'; ?>
<style>
    body {
        font-family: Arial, sans-serif;
        background-color: #f9f9f9;
    }
    h2 {
        text-align: center;
        margin-bottom: 20px;
    }
    .info-section, .materials-section, .announcements-section {
        margin-top: 20px;
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .material {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #ddd;
    }
    .material-details {
        flex: 1;
        margin-left: 10px;
    }
    .material-details h4 {
        margin: 0;
        font-size: 16px;
        color: #333;
    }
    .material-details p {
        margin: 0;
        font-size: 12px;
        color: #888;
    }
    .announcement {
        margin-bottom: 15px;
        padding: 10px;
        border-left: 4px solid #007bff;
        background-color: #f8f9fa;
    }
    .announcement h4 {
        margin: 0 0 5px;
        font-size: 16px;
        color: #333;
    }
    .announcement p {
        margin: 0;
        font-size: 14px;
        color: #666;
    }
    .announcement .date {
        font-size: 12px;
        color: #999;
    }
    .progress-section {
        margin-bottom: 20px;
        font-size: 16px;
        text-align: center;
    }
    .material-status button {
        padding: 5px 10px;
        border-radius: 4px;
        border: none;
        font-size: 12px;
        cursor: pointer;
    }
    .material-status button.done {
        background-color: #28a745;
        color: #fff;
        cursor: not-allowed;
    }
    .material-status button.not-done {
        background-color: #dc3545;
        color: #fff;
    }
    .material-status a {
        text-decoration: none;
        padding: 5px 10px;
        background-color: #007bff;
        color: #fff;
        border-radius: 4px;
    }
    .material-status a:hover {
        background-color: #0056b3;
    }
</style>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>

<div class="content-wrapper">
    <div class="container">
        <section class="content">

            <!-- Class Info -->
            <div class="info-section">
                <h2>Class Details</h2>
                <p><strong>Class Name:</strong> <?php echo $class_details['Section'].' - '.$class_details['SubjCode']; ?></p>
                <p><strong>Teacher:</strong> <?php echo $class_details['teacher_name']; ?></p>
                <p><strong>Schedule:</strong> <?php echo $class_details['Day'].' '.$class_details['StartTime'].' - '.$class_details['EndTime']; ?></p>
                <p><strong>Google Chat Link:</strong> 
                    <?php 
                    if (!empty($class_details['messenger'])) {
                        echo '<a href="'.$class_details['messenger'].'" target="_blank">'.$class_details['SubjCode'].'</a>';
                    } else {
                        echo 'Not Available';
                    }
                    ?>
                </p>
            </div>

            <!-- Progress -->
            <div class="progress-section">
                <p><strong>Progress:</strong> <?php echo $done_materials; ?> / <?php echo $total_materials; ?> (<?php echo $progress_percentage; ?>%)</p>
            </div>

            <!-- Announcements -->
            <div class="announcements-section">
                <h2>Announcements</h2>
                <?php if ($query_announcements->num_rows > 0): ?>
                    <?php while ($announcement = $query_announcements->fetch_assoc()): ?>
                        <div class="announcement">
                            <h4><?php echo $announcement['title']; ?></h4>
                            <p><?php echo $announcement['content']; ?></p>
                            <span class="date">Posted on: <?php echo $announcement['date_posted']; ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No announcements available for this class.</p>
                <?php endif; ?>
            </div>

            <!-- Materials -->
            <div class="materials-section">
                <h2>Class Materials</h2>
                <?php if ($query_materials->num_rows > 0): ?>
                    <div>
                        <?php while ($material = $query_materials->fetch_assoc()): ?>
                            <?php
                                $activityType = $material['activity'];
                                $fileLink = $material['materialLink'];
                                $fileName = basename($fileLink);
                                $fileExtension = strtolower(pathinfo($fileLink, PATHINFO_EXTENSION));
                            ?>
                            <div class="material">
                                <div class="material-details">
                                    <h4>
                                        <?php if ($activityType === 'Video'): ?>
                                            <a href="view_video.php?material_id=<?php echo $material['id']; ?>"> Play Video</a>
                                        <?php elseif ($fileExtension === 'pdf'): ?>
                                            <a href="<?php echo $fileLink; ?>" target="_blank">
                                                View PDF (<?php echo htmlspecialchars($fileName); ?>)
                                            </a> |
                                            <a href="<?php echo $fileLink; ?>" download>
                                                Download
                                            </a>
                                        <?php else: ?>
                                            <a href="<?php echo $fileLink; ?>" target="_blank">
                                                <?php echo htmlspecialchars($material['activityName']); ?>
                                            </a>
                                        <?php endif; ?>
                                    </h4>
                                    <p><?php echo $activityType; ?> - Posted <?php echo $material['dateposted']; ?></p>
                                </div>
                                <div class="material-status">
                                    <?php if ($activityType === 'Video'): ?>
                                        <button class="done" disabled><?php echo $material['material_status']; ?></button>
                                    <?php else: ?>
                                        <?php if ($material['material_status'] === 'Done'): ?>
                                            <button class="done" disabled>Done</button>
                                        <?php else: ?>
                                            <button class="not-done" onclick="toggleStatus(<?php echo $material['id']; ?>, <?php echo $student_id; ?>)">Not Done</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p>No materials available for this class.</p>
                <?php endif; ?>
            </div>

        </section>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
function toggleStatus(materialId, studentId) {
    fetch('update_material_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `material_id=${materialId}&student_id=${studentId}`
    })
    .then(response => response.text())
    .then(result => {
        if (result === 'success') {
            window.location.reload();
        } else {
            alert('Failed to update status.');
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>
</body>
</html>
