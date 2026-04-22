<?php include 'includes/session.php'; ?>
<?php
$catid = 0;
$where = '';
if (isset($_GET['category'])) {
  $catid = (int)$_GET['category'];
  $where = 'WHERE books.category_id = ' . $catid;
}

$uid      = $user['emp_id'];
$class_id = (int)($_GET['id']  ?? 0);
$p_id     = (int)($_GET['pid'] ?? 0);
$d_id     = (int)($_GET['did'] ?? 0);

include 'includes/header.php';
?>
<body class="hold-transition skin-blue sidebar-mini">
<style>
  /* subtle attention-grabbing pulse */
  @keyframes pulse {
    0%   { box-shadow: 0 0 0 0 rgba(255,193,7, .6); }
    70%  { box-shadow: 0 0 0 12px rgba(255,193,7, 0); }
    100% { box-shadow: 0 0 0 0 rgba(255,193,7, 0); }
  }
  .pulse { animation: pulse 1.6s ease-in-out infinite; }
  .pulse-sm { animation: pulse 1.6s ease-in-out infinite; }
</style>

<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <?php
      // Division label
      $persql = "SELECT period_division FROM tbl_period_div WHERE id = ?";
      $perstmt = $conn->prepare($persql);
      $perstmt->bind_param("i", $d_id);
      $perstmt->execute();
      $perrow = $perstmt->get_result()->fetch_assoc();

      // Class & Subject
      $sql1 = "SELECT cs.class_schedule_code as Code, s.subject_code as Subject
               FROM tbl_class_schedule cs
               JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
               WHERE cs.class_schedule_id = ?";
      $stmt1 = $conn->prepare($sql1);
      $stmt1->bind_param("i", $class_id);
      $stmt1->execute();
      $row1 = $stmt1->get_result()->fetch_assoc();
      ?>
      <h1>
        <?php
          echo htmlspecialchars(($perrow['period_division'] ?? 'Division')) . ' - ' .
               htmlspecialchars(($row1['Code'] ?? 'Code')) . ' - ' .
               htmlspecialchars(($row1['Subject'] ?? 'Subject'));
        ?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php">Subjects Handled</a></li>
        <li class="active">Students</li>
      </ol>
    </section>

    <section class="content">
      <?php
      if (isset($_SESSION['error'])) {
        echo "<div class='alert alert-danger'>" . htmlspecialchars($_SESSION['error']) . "</div>";
        unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
        echo "<div class='alert alert-success'>" . htmlspecialchars($_SESSION['success']) . "</div>";
        unset($_SESSION['success']);
      }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-header with-border">
              <?php
              $studentu  = $conn->query("SELECT * FROM tbl_cashier_status WHERE cashier_id = 4")->fetch_assoc();
              $studentus = $conn->query("SELECT * FROM tbl_cashier_status WHERE cashier_id = 5")->fetch_assoc();

              if (($studentu['cashiering_status'] ?? 0) == 1) {
              ?>
                <!-- Enabled Import button; will auto-highlight if any rejected rows -->
                <a id="btnImport" data-enabled="1" href="#addnew" data-toggle="modal"
                   class="btn btn-primary btn-sm btn-flat">
                  <i class="fa fa-plus"></i> Import File
                </a>
              <?php } else { ?>
                <!-- Disabled Import button -->
                <button id="btnImport" data-enabled="0" class="btn btn-primary btn-sm btn-flat" disabled>
                  <i class="fa fa-plus"></i> Import File
                </button>
              <?php } ?>
              <a href="print-gmail.php?id=<?php echo (int)$class_id; ?>" target="_blank" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-print"></i> Print Masterlist
              </a>
              <a href="#exportmasterlist" data-toggle="modal" class="btn btn-success btn-sm btn-flat">
                <i class="fa fa-download"></i> Export Masterlist
              </a>
              <a href="#printpermit" data-toggle="modal" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-print"></i> Permit Monitoring
              </a>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Name</th>
                  <th>Course</th>
                  <th>Year Level</th>
                  <th>Grade</th>
                  <th>Status</th>
                  <th>Action</th>
                </thead>
                <tbody>
                  <?php
                  $sql = "SELECT
                            t1.submission_id AS sid,
                            t1.sg_student_id AS ID,
                            CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS Name,
                            t5.course_code AS Course,
                            t4.s_yr_lvl AS `Year Level`,
                            t1.sg_grade AS GRADE,
                            t1.is_finalized AS STATUS
                          FROM tbl_grade_submissions t1
                          JOIN tbl_class_schedule t3
                            ON t1.sg_class_id = t3.class_schedule_id
                           AND t3.csperiod_id = t1.sg_period_id
                          JOIN tbl_student t4
                            ON t1.sg_student_id = t4.s_id_no
                          JOIN tbl_course t5
                            ON t4.s_course_id = t5.course_id
                          WHERE t1.sg_class_id = ?
                            AND t1.sg_period_id = ?
                            AND t1.div_id = ?
                          ORDER BY t4.s_ln";
                  $stmt = $conn->prepare($sql);
                  $stmt->bind_param("iii", $class_id, $p_id, $d_id);
                  $stmt->execute();
                  $result = $stmt->get_result();
                  while ($row = $result->fetch_assoc()) {
                    $status = (int)$row['STATUS'];
                    // Badges: Pending / Approved / Rejected
                    if ($status === 1) {
                      $status_badge = '<span class="badge bg-green">Approved</span>';
                    } elseif ($status === 2) {
                      $status_badge = '<span class="badge bg-red">Rejected</span>';
                    } else {
                      $status_badge = '<span class="badge bg-yellow">Pending</span>';
                    }

                    // Edit button states:
                    $isApproved = ($status === 1);
                    $isRejected = ($status === 2);

                    // Class for edit button
                    $editClass = 'btn btn-success btn-sm edit btn-flat'; // default (pending)
                    if ($isApproved) {
                      $editClass = 'btn btn-default btn-sm edit btn-flat';
                    } elseif ($isRejected) {
                      $editClass = 'btn btn-warning btn-sm edit btn-flat pulse-sm'; // highlight on rejected
                    }

                    // Attributes for edit button
                    if ($isApproved) {
                      // Disabled when approved
                      $editAttrs = 'disabled aria-disabled="true" title="Already approved"';
                      $editHref  = ''; // no modal when disabled
                    } else {
                      $editAttrs = 'data-toggle="modal" data-target="#editgrade"';
                      $editHref  = 'href="editgrade_modal.php?id=' . urlencode($row['ID']) . '&sid=' . urlencode($row['sid']) . '"';
                    }
                  ?>
                    <tr>
                      <td><?php echo htmlspecialchars($row['ID']); ?></td>
                      <td><?php echo htmlspecialchars($row['Name']); ?></td>
                      <td><?php echo htmlspecialchars($row['Course']); ?></td>
                      <td><?php echo htmlspecialchars($row['Year Level']); ?></td>
                      <td><?php echo htmlspecialchars($row['GRADE']); ?></td>
                      <td class="status-cell"><?php echo $status_badge; ?></td>
                      <td>
                        <button class="<?php echo $editClass; ?>" <?php echo $editAttrs; ?> <?php echo $editHref; ?>>
                          <i class="fa fa-edit"></i> Edit Grade
                        </button>
                      </td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
  $(document).ready(function () {
    // Clean modal cache
    $('#editgrade').on('hide.bs.modal', function () {
      $(this).removeData('bs.modal');
    });

    // If there are any "Rejected" badges, emphasize the Import button (if enabled).
    var hasRejected = $('#example1 .badge.bg-red').length > 0;
    var $btnImport = $('#btnImport');

    if (hasRejected && $btnImport.data('enabled') === 1) {
      $btnImport
        .removeClass('btn-primary')
        .addClass('btn-warning pulse')
        .attr('title', 'Some grades are REJECTED — you may need to re-import/fix.');
    }
  });
</script>
</body>
</html>
