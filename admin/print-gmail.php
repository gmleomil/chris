<?php include 'includes/session.php'; ?>
<?php
  // Inputs
  $catid    = isset($_GET['category']) ? (int)$_GET['category'] : 0;
  $class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

  $uid = $user['emp_id'] ?? 0;

  // Fetch header info (period, subject, etc.) via prepared statement
  $sql1 = "SELECT 
              cb.cb_code AS CODE, 
              CONCAT(p.period_name,' - ',p.period_semester) AS period,
              s.subject_code AS Subject, 
              s.subject_description AS `Desc`
           FROM tbl_class_schedule cs
           JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
           JOIN tbl_period  p ON cs.csperiod_id  = p.period_id
           JOIN tbl_class_block cb ON cb.cb_id    = cs.class_block_id
           WHERE cs.class_schedule_id = ?";
  $stmt1 = $conn->prepare($sql1);
  $stmt1->bind_param("i", $class_id);
  $stmt1->execute();
  $row1 = $stmt1->get_result()->fetch_assoc();
  $stmt1->close();

  // Timezone + printed timestamp
  date_default_timezone_set('Asia/Manila');
  $printedAt = date("Y-m-d H:i:s");

  // Helper for safe email
  function buildInstitutionalEmail($firstName, $lastName){
    $firstTwo = strtolower(substr($firstName ?? '', 0, 2));
    $last     = strtolower($lastName ?? '');
    return $firstTwo . '.' . $last . '@cfci.ph.education';
  }
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">

<style>
  /* ==== Print-optimized styles ==== */
  @media print {
    @page { margin: 18mm 14mm; }
    .no-print { display: none !important; }
    .signature-line { page-break-inside: avoid; }
    thead { display: table-header-group; }  /* repeat table header each page */
    tfoot { display: table-footer-group; }
    .table { font-size: 12px; }
  }

  body {
    background: #fff !important;
  }

  .letterhead {
    display: flex;
    align-items: center;
    gap: 16px;
    border-bottom: 2px solid #222;
    padding-bottom: 12px;
    margin-bottom: 10px;
  }
  .letterhead .brand {
    display: flex;
    align-items: center;
    gap: 16px;
  }
  .letterhead img {
    width: 80px; height: 80px; object-fit: contain;
  }
  .school-text {
    line-height: 1.2;
  }
  .school-title {
    font-size: 22px;
    font-weight: 700;
    letter-spacing: .3px;
  }
  .school-sub {
    font-size: 12px;
    color: #444;
  }

  .report-title {
    text-align: center;
    margin: 6px 0 2px;
    font-size: 18px;
    font-weight: 600;
  }
  .report-subtitle {
    text-align: center;
    margin: 0 0 14px;
    font-size: 14px;
    color: #333;
  }
  .meta {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    margin: 10px 0 8px;
    font-size: 12px;
  }
  .meta div b { font-weight: 600; }

  .table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
  }
  .table thead th {
    background: #f4f6f9;
    border: 1px solid #ccc;
    padding: 8px 8px;
    font-weight: 600;
    font-size: 12px;
    text-transform: uppercase;
  }
  .table tbody td {
    border: 1px solid #ddd;
    padding: 6px 8px;
    vertical-align: middle;
    font-size: 12px;
  }
  .table tbody tr:nth-child(odd) td {
    background: #fafafa;
  }

  .footer-signatures {
    margin-top: 28px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
  }
  .signature-block {
    text-align: left;
  }
  .signature-line {
    margin-top: 42px;
    border-top: 1px solid #333;
    padding-top: 6px;
    display: inline-block;
    min-width: 260px;
  }
  .muted { color: #666; }
</style>

<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper" style="background:#fff;">
    <section class="content-header no-print" style="margin-bottom:0;">
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php">Subjects Handled</a></li>
        <li class="active">Subjects</li>
      </ol>
    </section>

    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">
        <!-- Letterhead -->
        <div class="letterhead">
          <div class="brand">
            <img src="ggggg.png" alt="Cronasia Foundation College Inc. logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <!-- Report Titles -->
        <div class="report-title">Masterlist – <?php echo htmlspecialchars($row1['period'] ?? ''); ?></div>
        <div class="report-subtitle">
          <?php 
            $subLine = trim(
              ($row1['CODE'] ?? '') . ' · ' .
              ($row1['Subject'] ?? '') . 
              ((isset($row1['Desc']) && $row1['Desc'] !== '') ? (' — ' . $row1['Desc']) : '')
            , " ·— ");
            echo htmlspecialchars($subLine);
          ?>
        </div>

        <!-- Meta -->
        <div class="meta">
          <div><b>Date Printed:</b> <?php echo htmlspecialchars($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo htmlspecialchars(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?></div>
        </div>

        <!-- Table -->
        <table class="table">
          <thead>
            <tr>
              <th style="width:110px;">ID Number</th>
              <th>Name</th>
              <th style="width:120px;">Course</th>
              <th style="width:105px;">Year Level</th>
              <th style="width:240px;">Institutional Email</th>
              <th style="width:160px;">Remarks</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $sql = "SELECT 
                        t1.sg_student_id   AS ID,
                        t4.s_ln            AS s_ln,
                        t4.s_fn            AS s_fn,
                        t4.s_mn            AS s_mn,
                        CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS Name,
                        t5.course_code     AS Course,
                        t1.sg_yearlevel    AS `Year Level`,
                        t1.sg_prelim       AS PRELIM,
                        t1.sg_midterm      AS MIDTERM,
                        t1.sg_semi         AS SEMI,
                        t1.sg_final        AS FINAL,
                        t1.sg_average      AS AVERAGE
                      FROM tbl_students_grades t1
                      JOIN tbl_class_schedule t3 
                        ON t1.sg_class_id = t3.class_schedule_id 
                       AND t3.csperiod_id = t1.sg_period_id
                      JOIN tbl_student t4 
                        ON t1.sg_student_id = t4.s_id_no
                      JOIN tbl_course t5 
                        ON t1.sg_course_id = t5.course_id
                      WHERE t1.sg_class_id = ?
                        AND t1.sg_grade_status = 'Enrolled'
                      ORDER BY t4.s_ln";
              $stmt = $conn->prepare($sql);
              $stmt->bind_param("i", $class_id);
              $stmt->execute();
              $result = $stmt->get_result();

              $rowCount = 0;
              while($row = $result->fetch_assoc()){
                $rowCount++;
                $email = buildInstitutionalEmail($row['s_fn'], $row['s_ln']);
            ?>
              <tr>
                <td><?php echo htmlspecialchars($row['ID']); ?></td>
                <td><?php echo htmlspecialchars($row['Name']); ?></td>
                <td><?php echo htmlspecialchars($row['Course']); ?></td>
                <td><?php echo htmlspecialchars($row['Year Level']); ?></td>
                <td><?php echo htmlspecialchars($email); ?></td>
                <td></td>
              </tr>
            <?php } $stmt->close(); ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="6" style="border:0; padding-top:10px;">
                <span class="muted">Total enrolled: <?php echo (int)($rowCount ?? 0); ?></span>
              </td>
            </tr>
          </tfoot>
        </table>

        <!-- Signatures -->
        <div class="footer-signatures">
          <div class="signature-block">
            <div class="muted">Prepared by</div>
            <div class="signature-line">
              <?php echo htmlspecialchars(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?>
            </div>
          </div>
          <div class="signature-block" style="text-align:right;">
            <div class="muted">Checked by</div>
            <div class="signature-line">&nbsp;</div>
          </div>
        </div>

      </div><!-- /.invoice -->
    </section>
  </div>

  <!-- Optional: keep modals if used elsewhere -->
  <?php // include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php // include 'transaction_modal.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
// Trigger print after the page fully loads (proper binding)
window.addEventListener('load', function(){
  window.print();
});
</script>
</body>
</html>
