<?php
include 'includes/session.php';
include 'includes/header.php';
require 'vendor/autoload.php'; // Load dependencies
use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_POST['upload'])) {
    $file = $_FILES['excel_file']['tmp_name'];
    $spreadsheet = IOFactory::load($file);
    $worksheet = $spreadsheet->getActiveSheet();
    $data = $worksheet->toArray();
    $_SESSION['excel_data'] = $data;
}

if (isset($_POST['confirm'])) {
    if (isset($_SESSION['excel_data'])) {
        $data = $_SESSION['excel_data'];
        unset($_SESSION['excel_data']);
        
        foreach ($data as $index => $row) {
            if ($index == 0) continue; // Skip header row
            
            $id = $row[0];
            $name = $row[1];
            $course = $row[2];
            $year_level = $row[3];
            $average = $row[4];
            $revised_grades = $row[5];
            
            $sql = "INSERT INTO tbl_students_grades (sg_student_id, sg_name, sg_course, sg_yearlevel, sg_average, revised_grades) VALUES ('$id', '$name', '$course', '$year_level', '$average', '$revised_grades')";
            $conn->query($sql);
        }
        $_SESSION['success'] = "Data inserted successfully!";
    }
}
?>

<body>
<div class="wrapper">
    <?php include 'includes/navbar.php'; ?>
    <?php include 'includes/menubar.php'; ?>

    <div class="content-wrapper">
        <section class="content-header">
            <h1>Import Incentives</h1>
        </section>
        <section class="content">
            <?php
            if (isset($_SESSION['error'])) {
                echo "<div class='alert alert-danger'>" . $_SESSION['error'] . "</div>";
                unset($_SESSION['error']);
            }
            if (isset($_SESSION['success'])) {
                echo "<div class='alert alert-success'>" . $_SESSION['success'] . "</div>";
                unset($_SESSION['success']);
            }
            ?>
            <form method="POST" enctype="multipart/form-data">
                <input type="file" name="excel_file" required>
                <button type="submit" name="upload" class="btn btn-primary">Upload</button>
            </form>

            <?php if (isset($_SESSION['excel_data'])): ?>
                <h2>Preview Data</h2>
                <form method="POST">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Grades</th>
                            <th>Revised Grades</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($_SESSION['excel_data'] as $index => $row): ?>
                            <?php if ($index == 0) continue; ?>
                            <tr>
                                <td><?php echo $row[0]; ?></td>
                                <td><?php echo $row[1]; ?></td>
                                <td><?php echo $row[2]; ?></td>
                                <td><?php echo $row[3]; ?></td>
                                <td><?php echo $row[4]; ?></td>
                                <td><?php echo $row[5]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <button type="submit" name="confirm" class="btn btn-success">Confirm & Insert</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
</body>
</html>
