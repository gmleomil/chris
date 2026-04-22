<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_POST['print'])){
      $uid = $user['emp_id'];
      $period_id = 210;    // e.g., period id used for both permit and enrollment
      $period = 1;       // for permit, this is div_id
  }
  $period_id = 210;    // e.g., period id used for both permit and enrollment
      $period = 1; 
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <?php 
        $sql1 = "SELECT CONCAT(p.period_name,' - ',p.period_semester) AS period FROM tbl_period p WHERE p.period_id = '$period_id'";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

        $sql2 = "SELECT period_division FROM tbl_period_div WHERE id = '$period'";
        $query2 = $conn->query($sql2);
        $row2 = $query2->fetch_assoc();
      ?>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Combined Permit and Enrollment Report</li>
      </ol>
    </section>
    <!-- Main content -->
    <section class="content">
      <style>
        h1, h2, h3, h4 { text-align: center; }
      </style>
      <div class="row">
        <div class="invoice p-3 mb-3">
          <div class="col-12">
            <h1 class="page-header">
              <img src="ggggg.png" width="80" height="80" style="position:absolute; left:110px; top:-25px;">
              <strong>Cronasia Foundation College Inc.</strong><br>
              <small>Andres-Dizon Bldg., Pioneer Ave., General Santos City</small>
            </h1>
          </div>
          <h4>Combined Permit and Enrollment Report</h4>
          <h4><?php echo $row1['period'];?> - <?php echo $row2['period_division'];?></h4>
        </div>
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <h5>Date Printed: <?php date_default_timezone_set('Asia/Manila'); echo date("Y-m-d H:i:s"); ?></h5>
              
              <?php
              // Combined Query: Using CTEs (requires MySQL 8.0+/MariaDB 10.2+)
              $sqlCombined = "
              WITH
              PermitData AS (
                  SELECT 
                      c.course_code AS Course,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '1st Year%' THEN 1 ELSE 0 END) AS Permit_1st,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '2nd Year%' THEN 1 ELSE 0 END) AS Permit_2nd,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '3rd Year%' THEN 1 ELSE 0 END) AS Permit_3rd,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '4th Year%' THEN 1 ELSE 0 END) AS Permit_4th,
                      COUNT(*) AS Permit_Total
                  FROM tbl_permit p
                  JOIN tbl_student s ON p.student_id = s.s_id_no
                  JOIN tbl_course c ON s.s_course_id = c.course_id
                  WHERE p.period_id = '$period_id'
                    AND p.div_id = '$period'
                  GROUP BY c.course_code
              ),
              EnrollmentData AS (
                  SELECT
                      c.course_code AS Course,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '1st Year%' THEN 1 ELSE 0 END) AS Enroll_1st,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '2nd Year%' THEN 1 ELSE 0 END) AS Enroll_2nd,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '3rd Year%' THEN 1 ELSE 0 END) AS Enroll_3rd,
                      SUM(CASE WHEN s.s_yr_lvl LIKE '4th Year%' THEN 1 ELSE 0 END) AS Enroll_4th,
                      COUNT(*) AS Enroll_Total
                  FROM tbl_enrollment e
                  JOIN tbl_student s ON e.estudent_id = s.s_id_no
                  JOIN tbl_course c ON s.s_course_id = c.course_id
                  WHERE e.eperiod_id = '$period_id'
                  GROUP BY c.course_code
              ),
              CourseList AS (
                  SELECT Course FROM PermitData
                  UNION
                  SELECT Course FROM EnrollmentData
              ),
              DetailRows AS (
                  SELECT
                      cl.Course,
                      COALESCE(p.Permit_1st, 0) AS `1stYear_Permit`,
                      COALESCE(e.Enroll_1st, 0) AS `1stYear_Enrolled`,
                      COALESCE(e.Enroll_1st, 0) - COALESCE(p.Permit_1st, 0) AS `1stYear_Difference`,
                      COALESCE(p.Permit_2nd, 0) AS `2ndYear_Permit`,
                      COALESCE(e.Enroll_2nd, 0) AS `2ndYear_Enrolled`,
                      COALESCE(e.Enroll_2nd, 0) - COALESCE(p.Permit_2nd, 0) AS `2ndYear_Difference`,
                      COALESCE(p.Permit_3rd, 0) AS `3rdYear_Permit`,
                      COALESCE(e.Enroll_3rd, 0) AS `3rdYear_Enrolled`,
                      COALESCE(e.Enroll_3rd, 0) - COALESCE(p.Permit_3rd, 0) AS `3rdYear_Difference`,
                      COALESCE(p.Permit_4th, 0) AS `4thYear_Permit`,
                      COALESCE(e.Enroll_4th, 0) AS `4thYear_Enrolled`,
                      COALESCE(e.Enroll_4th, 0) - COALESCE(p.Permit_4th, 0) AS `4thYear_Difference`,
                      COALESCE(p.Permit_Total, 0) AS `Total_Permit`,
                      COALESCE(e.Enroll_Total, 0) AS `Total_Enrolled`,
                      COALESCE(e.Enroll_Total, 0) - COALESCE(p.Permit_Total, 0) AS `Difference`,
                      CASE 
                        WHEN COALESCE(e.Enroll_Total, 0) = 0 THEN 0
                        ELSE ROUND((COALESCE(p.Permit_Total, 0) * 100.0 / COALESCE(e.Enroll_Total, 0)),2)
                      END AS `Percentage`
                  FROM CourseList cl
                  LEFT JOIN PermitData p ON cl.Course = p.Course
                  LEFT JOIN EnrollmentData e ON cl.Course = e.Course
              )
              SELECT * FROM DetailRows
              UNION ALL
              SELECT
                  'TOTAL' AS Course,
                  SUM(`1stYear_Permit`),
                  SUM(`1stYear_Enrolled`),
                  SUM(`1stYear_Difference`),
                  SUM(`2ndYear_Permit`),
                  SUM(`2ndYear_Enrolled`),
                  SUM(`2ndYear_Difference`),
                  SUM(`3rdYear_Permit`),
                  SUM(`3rdYear_Enrolled`),
                  SUM(`3rdYear_Difference`),
                  SUM(`4thYear_Permit`),
                  SUM(`4thYear_Enrolled`),
                  SUM(`4thYear_Difference`),
                  SUM(`Total_Permit`),
                  SUM(`Total_Enrolled`),
                  SUM(`Difference`),
                  CASE
                    WHEN SUM(`Total_Enrolled`) = 0 THEN 0
                    ELSE ROUND((SUM(`Total_Permit`) * 100.0 / SUM(`Total_Enrolled`)),2)
                  END AS `Percentage`
              FROM DetailRows
              ORDER BY CASE WHEN Course = 'TOTAL' THEN 1 ELSE 0 END, Course
              ";
              
              $queryCombined = $conn->query($sqlCombined);
              ?>
              
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>Course</th>
                    <th>1st Year Permit</th>
                    <th>1st Year Enrolled</th>
                    <th>1st Year Diff</th>
                    <th>2nd Year Permit</th>
                    <th>2nd Year Enrolled</th>
                    <th>2nd Year Diff</th>
                    <th>3rd Year Permit</th>
                    <th>3rd Year Enrolled</th>
                    <th>3rd Year Diff</th>
                    <th>4th Year Permit</th>
                    <th>4th Year Enrolled</th>
                    <th>4th Year Diff</th>
                    <th>Total Permit</th>
                    <th>Total Enrolled</th>
                    <th>Difference</th>
                    <th>Percentage (%)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while($row = $queryCombined->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo $row['Course']; ?></td>
                    <td><?php echo $row['1stYear_Permit']; ?></td>
                    <td><?php echo $row['1stYear_Enrolled']; ?></td>
                    <td><?php echo $row['1stYear_Difference']; ?></td>
                    <td><?php echo $row['2ndYear_Permit']; ?></td>
                    <td><?php echo $row['2ndYear_Enrolled']; ?></td>
                    <td><?php echo $row['2ndYear_Difference']; ?></td>
                    <td><?php echo $row['3rdYear_Permit']; ?></td>
                    <td><?php echo $row['3rdYear_Enrolled']; ?></td>
                    <td><?php echo $row['3rdYear_Difference']; ?></td>
                    <td><?php echo $row['4thYear_Permit']; ?></td>
                    <td><?php echo $row['4thYear_Enrolled']; ?></td>
                    <td><?php echo $row['4thYear_Difference']; ?></td>
                    <td><?php echo $row['Total_Permit']; ?></td>
                    <td><?php echo $row['Total_Enrolled']; ?></td>
                    <td><?php echo $row['Difference']; ?></td>
                    <td><?php echo $row['Percentage']; ?></td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
              
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <!-- Prepared by section -->
        <div class="col-6">
          <h5><strong>Prepared by:</strong></h5>
          <h5 style="margin-top: 30px;"><?php echo $user['emp_first_name'].' '.$user['emp_last_name']; ?></h5>
        </div>
      </div>
    </section>
  </div>
  
  <?php include 'includes/footer.php'; ?>
</div>
<script>
  window.addEventListener("load", window.print());
</script>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
