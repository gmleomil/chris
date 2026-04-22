<?php
include 'includes/session.php';
include 'includes/header.php';

$division_filter = isset($_GET['division']) ? $_GET['division'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$period_filter = isset($_GET['period']) ? $_GET['period'] : '';
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Grade Submission Report</h1>
    </section>

    <section class="content">
      <?php
      
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success'>".$_SESSION['success']."</div>";
          unset($_SESSION['success']);
        }
      ?>

      <div class="box">
        <div class="box-header with-border">
          <form method="GET" class="form-inline">
            <div class="form-group">
              <label>Academic Period:</label>
              <select name="period" class="form-control">
                <option value="">All</option>
                <?php
                  $period_query = $conn->query("SELECT period_id, CONCAT(period_name, ' - ', period_semester) as period_label FROM tbl_period ORDER BY period_label DESC");
                  while($prow = $period_query->fetch_assoc()){
                    $selected = ($period_filter == $prow['period_id']) ? 'selected' : '';
                    echo "<option value='{$prow['period_id']}' $selected>{$prow['period_label']}</option>";
                  }
                ?>
              </select>
            </div>
            <div class="form-group">
              <label>Division:</label>
              <select name="division" class="form-control">
                <option value="">All</option>
                <?php
                $divquery = $conn->query("SELECT id, period_division FROM tbl_period_div");
                while ($div = $divquery->fetch_assoc()) {
                  $selected = ($division_filter == $div['id']) ? 'selected' : '';
                  echo "<option value='{$div['id']}' $selected>{$div['period_division']}</option>";
                }
                ?>
              </select>
            </div>
            <div class="form-group">
              <label>Status:</label>
              <select name="status" class="form-control">
                <option value="">All</option>
                <option value="1" <?= $status_filter === "1" ? 'selected' : '' ?>>Approved</option>
                <option value="0" <?= $status_filter === "0" ? 'selected' : '' ?>>Pending</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="print_grade_report.php?period=<?= $period_filter ?>&division=<?= $division_filter ?>&status=<?= $status_filter ?>" target="_blank" class="btn btn-danger"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
          </form>
        </div>
        <div class="box-body">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>Instructor</th>
                <th>Status</th>
                <th>Classes Handled</th>
                <th>Grades Uploaded</th>
                <th>Last Uploaded Date</th>
                <th>Completion Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $sql = "SELECT e.emp_last_name, e.emp_first_name, e.emp_status,
                      IFNULL(b.grades_uploaded, 0) AS grades_uploaded,
                      a.classes_handled,
                      b.last_uploaded
                      FROM (
                        SELECT cs.csemp_id AS emp_id, COUNT(cs.class_schedule_id) AS classes_handled
                        FROM tbl_class_schedule cs
                        JOIN tbl_employee e ON e.emp_id = cs.csemp_id
                        WHERE e.is_active = 'Active' AND cs.is_active = 'Active'";

              if ($period_filter !== '') {
                $sql .= " AND cs.csperiod_id = '" . $conn->real_escape_string($period_filter) . "'";
              }

              $sql .= " GROUP BY cs.csemp_id
                      ) a
                      LEFT JOIN (
                        SELECT e.emp_id, COUNT(DISTINCT(gs.sg_class_id)) AS grades_uploaded,
                               MAX(gs.date_submitted) AS last_uploaded
                        FROM tbl_employee e
                        LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id
                        LEFT JOIN tbl_grade_submissions gs ON gs.sg_class_id = cs.class_schedule_id
                        WHERE e.is_active = 'Active'";

              if ($period_filter !== '') {
                $sql .= " AND cs.csperiod_id = '" . $conn->real_escape_string($period_filter) . "'";
              }
              if ($division_filter !== '') {
                $sql .= " AND gs.div_id = '" . $conn->real_escape_string($division_filter) . "'";
              }
              if ($status_filter !== '') {
                $sql .= " AND gs.is_finalized = '" . $conn->real_escape_string($status_filter) . "'";
              }

              $sql .= " GROUP BY e.emp_id
                      ) b ON a.emp_id = b.emp_id
                      JOIN tbl_employee e ON e.emp_id = a.emp_id
                      ORDER BY e.emp_status, e.emp_last_name, e.emp_first_name";

              $query = $conn->query($sql);
              while ($row = $query->fetch_assoc()) {
                $status_text = ($row['grades_uploaded'] >= $row['classes_handled']) ? 'Completed' : 'Not Yet Completed';
                echo "<tr>
                        <td>{$row['emp_last_name']}, {$row['emp_first_name']}</td>
                        <td>{$row['emp_status']}</td>
                        <td>{$row['classes_handled']}</td>
                        <td>{$row['grades_uploaded']}</td>
                        <td>".($row['last_uploaded'] ? date('M d, Y h:i A', strtotime($row['last_uploaded'])) : '-') ."</td>
                        <td>{$status_text}</td>
                      </tr>";
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
