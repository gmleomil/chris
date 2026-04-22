<?php
include 'includes/session.php';


$division_filter = isset($_GET['division']) ? $_GET['division'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$period_filter = isset($_GET['period']) ? $_GET['period'] : '';
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Grade Submission Report</title>
  <link rel="stylesheet" href="../bower_components/bootstrap/dist/css/bootstrap.min.css">
  <style>
    @media print {
      .no-print {
        display: none;
      }
    }
    .header-logo {
      width: 60px;
      height: 60px;
      position: absolute;
      left: 80px;
      top: 10px;
    }
    .text-center {
      text-align: center;
    }
    .text-left {
      text-align: left;
    }
  </style>
</head>
<body onload="window.print()">
  <div class="container-fluid">
    <div class="row">
      <div class="col-xs-12">
        <img src="../ggggg.png" class="header-logo">
        <h3 class="text-center">Cronasia Foundation College Inc.</h3>
        <p class="text-center">Andres-Dizon Bldg., Pioneer Ave., General Santos City</p>
        <hr>
      </div>
      <div class="col-xs-12">
        <h4 class="text-center">
          Grades Report
          <?php 
          if ($period_filter) {
            $getPeriod = $conn->query("SELECT CONCAT(period_name, ' - ', period_semester) as period FROM tbl_period WHERE period_id = '$period_filter'");
            $row1 = $getPeriod->fetch_assoc();
            echo ' - ' . $row1['period'];
          }
          if ($division_filter) {
            $getDiv = $conn->query("SELECT period_division FROM tbl_period_div WHERE id = '$division_filter'");
            $row2 = $getDiv->fetch_assoc();
            echo ' - ' . $row2['period_division'];
          }
          ?>
        </h4>
        <h5 class="text-left">
          <?php date_default_timezone_set('Asia/Manila'); echo 'Date Printed: ' . date('F d, Y h:i A'); ?>
        </h5>
      </div>
      <div class="col-xs-12">
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Instructor</th>
              <th>Status</th>
              <th>Classes Handled</th>
              <th>Grades Uploaded</th>
              <th>Last Uploaded Date</th>
              <th>Completion</th>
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
              $name = $row['emp_last_name'] . ", " . $row['emp_first_name'];
              $status = $row['emp_status'];
              $handled = $row['classes_handled'];
              $uploaded = $row['grades_uploaded'];
              $last = $row['last_uploaded'] ? date('M d, Y h:i A', strtotime($row['last_uploaded'])) : '-';
              $completion = ($uploaded >= $handled) ? 'C' : 'NYC';

              echo "<tr>
                      <td>$name</td>
                      <td>$status</td>
                      <td>$handled</td>
                      <td>$uploaded</td>
                      <td>$last</td>
                      <td>$completion</td>
                    </tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
