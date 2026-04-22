<?php 
include 'includes/session.php';
include 'includes/header.php';

if (!isset($_GET['id']) || !isset($_GET['pid'])) {
    $_SESSION['error'] = 'Invalid class or period information.';
    header('Location: subject.php');
    exit();
}

$class_id = intval($_GET['id']);
$p_id = intval($_GET['pid']);
$uid = $user['emp_id'];

// Fetch class details securely
$stmt = $conn->prepare("
    SELECT cs.class_schedule_code AS Code, s.subject_code AS Subject 
    FROM tbl_class_schedule cs 
    JOIN tbl_subject s ON cs.cssubject_id = s.subject_id 
    WHERE cs.class_schedule_id = ?
");
$stmt->bind_param('i', $class_id);
$stmt->execute();
$result = $stmt->get_result();
$class_row = $result->fetch_assoc();

if (!$class_row) {
    $_SESSION['error'] = 'Class not found.';
    header('Location: subject.php');
    exit();
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1><?php echo htmlspecialchars($class_row['Code'] . " - " . $class_row['Subject']); ?></h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Subjects Handled</a></li>
        <li class="active">Class Details</li>
      </ol>
    </section>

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

      <!-- Tabs -->
      <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
          <li class="active"><a href="#materials" data-toggle="tab">Materials</a></li>
          <li><a href="#announcements" data-toggle="tab">Announcements</a></li>
        </ul>

        <div class="tab-content">

          <!-- Materials Tab -->
          <div class="tab-pane active" id="materials">
            <div class="box">
              <div class="box-header with-border">
                <?php 
                $status_result = $conn->query("SELECT upload_status FROM tbl_upload_grades_status LIMIT 1");
                $upload_status = $status_result->fetch_assoc()['upload_status'] ?? 0;
                if ($upload_status == 1): ?>
                  <a href="#addactivity" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                    <i class="fa fa-plus"></i> Add Material
                  </a>
                <?php else: ?>
                  <button class="btn btn-primary btn-sm btn-flat" disabled>
                    <i class="fa fa-plus"></i> Add Material
                  </button>
                <?php endif; ?>
              </div>

             <div class="box-body">
  <table id="example1" class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Date Posted</th>
        <th>Material Name</th>
        <th>Action</th>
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
      $stmt->bind_param('ii', $p_id, $class_id);
      $stmt->execute();
      $materials = $stmt->get_result();

      while ($row = $materials->fetch_assoc()):
        $fileExists = !empty($row['materialLoc']) && file_exists($row['materialLoc']);
      ?>
        <tr>
          <td><?php echo htmlspecialchars($row['dateposted']); ?></td>
          <td><?php echo htmlspecialchars($row['materialName']); ?></td>
          <td>
            <?php if ($fileExists): ?>
              <a href="<?php echo htmlspecialchars($row['materialLoc']); ?>" 
                 class="btn btn-info btn-sm btn-flat" 
                 target="_blank" download>
                 <i class="fa fa-download"></i> Download
              </a>
            <?php else: ?>
              <button class="btn btn-default btn-sm btn-flat" disabled>
                <i class="fa fa-file-o"></i> No File
              </button>
            <?php endif; ?>

            <a href="editmaterial_modal.php?id=<?php echo urlencode($row['id']); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>"
   class="btn btn-success btn-sm btn-flat"
   data-toggle="modal"
   data-target="#editmaterial">
   <i class="fa fa-edit"></i> Edit
</a>

            <a href="deletematerial.php?id=<?php echo urlencode($row['id']); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>" 
               class="btn btn-danger btn-sm btn-flat" 
               onclick="return confirm('Are you sure you want to delete this material?');">
               <i class="fa fa-trash"></i> Delete
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

            </div>
          </div>

          <!-- Announcements Tab -->
          <div class="tab-pane" id="announcements">
            <div class="box">
              <div class="box-header with-border">
                <a href="#addannouncement" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                  <i class="fa fa-bullhorn"></i> Add Announcement
                </a>
                <a href="#addgoogle" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                  <i class="fa fa-google"></i> Add Google Chat Link
                </a>
              </div>

              <div class="box-body">
  <table id="example2" class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Title</th>
        <th>Details</th>
        <th>Date Posted</th>
        <th>Action</th>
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
      $stmt->bind_param('i', $class_id);
      $stmt->execute();
      $announcements = $stmt->get_result();

      while ($row = $announcements->fetch_assoc()):
      ?>
        <tr>
          <td><?php echo htmlspecialchars($row['title']); ?></td>
          <td><?php echo htmlspecialchars($row['content']); ?></td>
          <td><?php echo htmlspecialchars($row['date_posted']); ?></td>
          <td>
            <!-- Edit Button -->
            <a href="editannouncement_modal.php?id=<?php echo urlencode($row['id']); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>"
               class="btn btn-success btn-sm btn-flat"
               data-toggle="modal"
               data-target="#editannouncement">
              <i class="fa fa-edit"></i> Edit
            </a>

            <!-- Delete Button -->
            <a href="deleteannouncement.php?id=<?php echo urlencode($row['id']); ?>&cid=<?php echo urlencode($class_id); ?>&pid=<?php echo urlencode($p_id); ?>"
               class="btn btn-danger btn-sm btn-flat"
               onclick="return confirm('Are you sure you want to delete this announcement?');">
              <i class="fa fa-trash"></i> Delete
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

            </div>
          </div>

        </div>
      </div>
    </section>
  </div>
  <?php include 'material_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>

<!-- Dynamic modal for editing materials -->
<div class="modal fade" id="editmaterial" tabindex="-1" role="dialog" aria-hidden="true"></div>

<!-- Dynamic modal for editing announcements -->
<div class="modal fade" id="editannouncement" tabindex="-1" role="dialog" aria-hidden="true"></div>

</div>

<?php include 'includes/scripts.php'; ?>

<script type="text/javascript">
$(document).ready(function() {
  // Clear modal content after it's closed
  $('#editmaterial, #editannouncement').on('hidden.bs.modal', function () {
    $(this).removeData('bs.modal').find('.modal-content').html('');
  });

  // Load "Edit Material" modal dynamically
  $(document).on('click', '[data-target="#editmaterial"]', function(e) {
    e.preventDefault();
    var url = $(this).attr('href');
    $('#editmaterial').load(url, function() {
      $(this).modal('show');
    });
  });

  // Load "Edit Announcement" modal dynamically
  $(document).on('click', '[data-target="#editannouncement"]', function(e) {
    e.preventDefault();
    var url = $(this).attr('href');
    $('#editannouncement').load(url, function() {
      $(this).modal('show');
    });
  });
});
</script>



</body>
</html>
