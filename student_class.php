<?php
include 'includes/session.php';
include 'includes/header.php';

if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
    header('Location: index.php');
    exit();
}

$stuid = $student['s_id_no'];

if (!isset($_GET['cid']) || !isset($_GET['pid'])) {
    $_SESSION['error'] = 'Invalid class or period information.';
    header('Location: student_schedule.php');
    exit();
}

$class_id = (int)$_GET['cid'];
$p_id     = (int)$_GET['pid'];

if ($class_id <= 0 || $p_id <= 0) {
    $_SESSION['error'] = 'Invalid class or period.';
    header('Location: student_schedule.php');
    exit();
}

/* -----------------------------
   Helpers (safe links/buttons)
------------------------------ */
function normalize_url($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }
    return $url;
}

function is_valid_url($url) {
    return (bool)filter_var($url, FILTER_VALIDATE_URL);
}

function link_button($url, $label, $btnClass = 'btn-primary', $icon = 'fa-link') {
    $u = normalize_url($url);
    $lbl = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

    if ($u === '' || !is_valid_url($u)) {
        // disabled button if missing/invalid
        return '<button type="button" class="btn ' . htmlspecialchars($btnClass) . ' btn-sm btn-flat" disabled>
                  <i class="fa ' . htmlspecialchars($icon) . '"></i> ' . $lbl . '
                </button>';
    }

    $esc = htmlspecialchars($u, ENT_QUOTES, 'UTF-8');
    return '<a href="' . $esc . '" target="_blank" rel="noopener noreferrer"
               class="btn ' . htmlspecialchars($btnClass) . ' btn-sm btn-flat">
              <i class="fa ' . htmlspecialchars($icon) . '"></i> ' . $lbl . '
            </a>';
}

/* -----------------------------
   SECURITY CHECK: student must be enrolled
------------------------------ */
$stmt = $conn->prepare("
    SELECT 1
    FROM tbl_students_grades
    WHERE sg_student_id = ?
      AND sg_class_id = ?
      AND sg_period_id = ?
      AND sg_grade_status = 'Enrolled'
    LIMIT 1
");
$stmt->bind_param("sii", $stuid, $class_id, $p_id);
$stmt->execute();
$allowed = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$allowed) {
    $_SESSION['error'] = 'Unauthorized access to class materials.';
    header('Location: schedule.php');
    exit();
}

/* -----------------------------
   Fetch class header info
   NOTE: room column assumed cs.csroom; change if different.
------------------------------ */
$stmt = $conn->prepare("
    SELECT 
        cs.class_schedule_code AS Code,
        s.subject_code AS Subject,
        s.subject_description AS SubjectDesc,
        ds.ds_code AS Days,
        cs.time_start_schedule AS StartTime,
        cs.time_end_schedule AS EndTime,
        CONCAT(e.emp_first_name,' ',e.emp_last_name) AS Teacher,
        cs.googleclassroom AS GoogleClassroom,
        cs.messenger AS Messenger
    FROM tbl_class_schedule cs
    JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
    LEFT JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
    LEFT JOIN tbl_employee e ON cs.csemp_id = e.emp_id
    WHERE cs.class_schedule_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class_row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$class_row) {
    $_SESSION['error'] = 'Class not found.';
    header('Location: schedule.php');
    exit();
}

// Base directory of admin folder for physical file checking
$adminBase = realpath(__DIR__ . '/admin'); // portal/college/admin
?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">
      <section class="content">

        <?php
        if (isset($_SESSION['error'])) {
            echo "<div class='alert alert-danger alert-dismissible'>
                    <button type='button' class='close' data-dismiss='alert'>&times;</button>
                    <h4><i class='icon fa fa-warning'></i> Error!</h4>{$_SESSION['error']}
                  </div>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo "<div class='alert alert-success alert-dismissible'>
                    <button type='button' class='close' data-dismiss='alert'>&times;</button>
                    <h4><i class='icon fa fa-check'></i> Success!</h4>{$_SESSION['success']}
                  </div>";
            unset($_SESSION['success']);
        }
        ?>

        <!-- Header box -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title">
              <?php echo htmlspecialchars(($class_row['Code'] ?? '') . " - " . ($class_row['Subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </h3>

            <div class="box-tools pull-right">
              <a href="schedule.php" class="btn btn-default btn-sm btn-flat">
                <i class="fa fa-arrow-left"></i> Back to Schedule
              </a>
            </div>
          </div>

          <div class="box-body">
            <div class="row">

              <div class="col-md-6">
                <p style="margin:0 0 6px;">
                  <strong>Subject:</strong>
                  <?php echo htmlspecialchars(($class_row['Subject'] ?? '') . ' - ' . ($class_row['SubjectDesc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p style="margin:0 0 6px;">
                  <strong>Teacher:</strong>
                  <?php echo htmlspecialchars($class_row['Teacher'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                </p>
              </div>

              <div class="col-md-6">
                <p style="margin:0 0 6px;">
                  <strong>Schedule:</strong>
                  <?php
                    $days = $class_row['Days'] ?? 'N/A';
                    $time = trim(($class_row['StartTime'] ?? '') . ' - ' . ($class_row['EndTime'] ?? ''));
                    echo htmlspecialchars(trim($days . ' ' . $time), ENT_QUOTES, 'UTF-8');
                  ?>
                </p>
                <p style="margin:0 0 6px;">
                  <strong>Room:</strong>
                  <?php echo htmlspecialchars($class_row['Room'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                </p>
              </div>

            </div>

            <!-- Buttons row -->
            <div class="row" style="margin-top:10px;">
              <div class="col-md-12">
                <strong>Class Links:</strong>
                <div style="margin-top:6px;">
                  <?php
                    // Google Classroom button (green)
                    echo link_button($class_row['GoogleClassroom'] ?? '', 'Google Classroom', 'btn-success', 'fa-google');

                    echo " ";

                    // Messenger button (blue)
                    echo link_button($class_row['Messenger'] ?? '', 'Messenger', 'btn-primary', 'fa-comment');
                  ?>
                </div>
                <small class="text-muted" style="display:block;margin-top:6px;">
                  Buttons are disabled if the link is not set in the class schedule.
                </small>
              </div>
            </div>

          </div>
        </div>

        <!-- Tabs -->
        <div class="nav-tabs-custom">
          <ul class="nav nav-tabs">
            <li class="active">
              <a href="#materials" data-toggle="tab"><i class="fa fa-folder-open"></i> Materials</a>
            </li>
            <li>
              <a href="#announcements" data-toggle="tab"><i class="fa fa-bullhorn"></i> Announcements</a>
            </li>
          </ul>

          <div class="tab-content">

            <!-- MATERIALS TAB -->
            <div class="tab-pane active" id="materials">
              <div class="box">
                <div class="box-body">
                  <table id="materialsTable" class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th>Date Posted</th>
                        <th>Material Name</th>
                        <th style="width:240px;">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                    <?php
                    $stmt = $conn->prepare("
                      SELECT id, materialName, materialLoc, dateposted
                      FROM tbl_material
                      WHERE period_id = ? AND class_id = ?
                      ORDER BY dateposted DESC
                    ");
                    $stmt->bind_param("ii", $p_id, $class_id);
                    $stmt->execute();
                    $materials = $stmt->get_result();

                    while ($row = $materials->fetch_assoc()):
                        $mid = (int)$row['id'];
                        $loc = trim((string)$row['materialLoc']);

                        // Physical check: portal/college/admin + uploads/materials/...
                        $fileExists = false;
                        if ($loc !== '' && $adminBase !== false) {
                            $serverPath = $adminBase . '/' . ltrim($loc, '/');
                            $fileExists = is_file($serverPath);
                        }
                    ?>
                      <tr>
                        <td><?php echo htmlspecialchars($row['dateposted'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['materialName'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                          <?php if ($fileExists): ?>
                            <!-- SECURE VIEW (inline) -->
                            <a href="download_material.php?mid=<?php echo urlencode($mid); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>&mode=view"
                               class="btn btn-success btn-sm btn-flat"
                               target="_blank">
                              <i class="fa fa-eye"></i> View
                            </a>

                            <!-- SECURE DOWNLOAD (attachment) -->
                            <a href="download_material.php?mid=<?php echo urlencode($mid); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>&mode=download"
                               class="btn btn-info btn-sm btn-flat">
                              <i class="fa fa-download"></i> Download
                            </a>
                          <?php else: ?>
                            <span class="label label-danger">File missing</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endwhile;
                    $stmt->close();
                    ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- ANNOUNCEMENTS TAB -->
            <div class="tab-pane" id="announcements">
              <div class="box">
                <div class="box-body">
                  <table id="annTable" class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th>Title</th>
                        <th>Details</th>
                        <th>Date Posted</th>
                      </tr>
                    </thead>
                    <tbody>
                    <?php
                    $stmt = $conn->prepare("
                      SELECT id, title, content, date_posted
                      FROM tbl_class_announcements
                      WHERE class_id = ?
                      ORDER BY date_posted DESC
                    ");
                    $stmt->bind_param("i", $class_id);
                    $stmt->execute();
                    $announcements = $stmt->get_result();

                    while ($row = $announcements->fetch_assoc()):
                    ?>
                      <tr>
                        <td><?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['date_posted'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                      </tr>
                    <?php endwhile;
                    $stmt->close();
                    ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

          </div><!-- /.tab-content -->
        </div><!-- /.nav-tabs-custom -->

      </section>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function () {
  // Init Materials immediately
  var materialsDT = $('#materialsTable').DataTable({
    responsive: true,
    autoWidth: false,
    order: [[0, 'desc']],
    pageLength: 10
  });

  // Init Announcements only when tab opens (fix hidden tab width)
  var annDT = null;
  $('a[href="#announcements"]').on('shown.bs.tab', function () {
    if (!annDT) {
      annDT = $('#annTable').DataTable({
        responsive: true,
        autoWidth: false,
        order: [[2, 'desc']],
        pageLength: 10
      });
    }
  });

  // Recalc sizing when switching tabs
  $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
    $.fn.dataTable.tables({visible: true, api: true})
      .columns.adjust()
      .responsive.recalc();
  });
});
</script>

</body>
</html>
