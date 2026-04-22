<?php include 'includes/session.php'; ?>
<?php
// Get active academic period
$periodsql = "SELECT period_id FROM tbl_period WHERE period_status = 'Active'";
$periodquery = $conn->query($periodsql);
$periodrow = $periodquery->fetch_assoc();
$catid = $periodrow['period_id'];

// Check if a specific category (period) is selected
if (isset($_GET['category'])) {
  $catid = $_GET['category'];
}

$uid = $user['emp_id'];
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content-header">
      <h1>Subjects Handled</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Subjects Handled</li>
      </ol>
    </section>

    <section class="content">
      <?php
      if (isset($_SESSION['error'])) {
        echo "
          <div class='alert alert-danger alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
            <h4><i class='icon fa fa-warning'></i> Error!</h4>
            " . $_SESSION['error'] . "
          </div>
        ";
        unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
        echo "
          <div class='alert alert-success alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
            <h4><i class='icon fa fa-check'></i> Success!</h4>
            " . $_SESSION['success'] . "
          </div>
        ";
        unset($_SESSION['success']);
      }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box box-primary">
            <div class="box-body">

              <!-- Academic Period Dropdown -->
              <div class="input-group col-sm-5" style="margin-bottom:15px;">
                <span class="input-group-addon">Academic Period:</span>
                <select class="form-control" id="catlist">
                  <option value="0">-- SELECT --</option>
                  <?php
                  $sql = "SELECT DISTINCT(p.period_id), CONCAT(p.period_name,' - ',p.period_semester) as period 
                          FROM tbl_period p ORDER BY period DESC";
                  $query = $conn->query($sql);
                  while ($catrow = $query->fetch_assoc()) {
                    $selected = ($catid == $catrow['period_id']) ? "selected" : "";
                    echo "<option value='" . $catrow['period_id'] . "' $selected>" . $catrow['period'] . "</option>";
                  }
                  ?>
                </select>
              </div>

              <!-- Subjects Table -->
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Section</th>
                    <th>Subject Code</th>
                    <th>Subject Description</th>
                    <th>Day</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                <?php
                  $sql = "SELECT cs.class_schedule_id AS Code, 
                                 cb.cb_code AS Section, 
                                 s.subject_code AS SubjCode, 
                                 s.subject_description AS SubjectDescription, 
                                 ds.ds_code AS Day, 
                                 cs.time_start_schedule AS StartTime, 
                                 cs.time_end_schedule AS EndTime
                          FROM tbl_class_schedule cs
                          JOIN tbl_class_block cb ON cs.class_block_id = cb.cb_id
                          JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
                          JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
                          WHERE cs.csperiod_id = '$catid' 
                          AND cs.is_active = 'Active' 
                          AND cs.csemp_id = '$uid'";
                  $query = $conn->query($sql);
                  while ($row = $query->fetch_assoc()) {
                    echo "
                      <tr>
                        <td>{$row['Section']}</td>
                        <td>{$row['SubjCode']}</td>
                        <td>{$row['SubjectDescription']}</td>
                        <td>{$row['Day']}</td>
                        <td>{$row['StartTime']}</td>
                        <td>{$row['EndTime']}</td>
                        <td>
                          <button onclick=\"window.location='substudent.php?id={$row['Code']}&pid={$catid}'\" class='btn btn-info btn-sm btn-flat'>
                            <i class='fa fa-users'></i> View Grades
                          </button>
                          <button onclick=\"window.location='submaterial.php?id={$row['Code']}&pid={$catid}'\" class='btn btn-success btn-sm btn-flat'>
                            <i class='fa fa-book'></i> Materials & Announcements
                          </button>
                        </td>
                      </tr>
                    ";
                  }
                ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  // change academic period
  $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'subjectfinal.php';
    } else {
      window.location = 'subjectfinal.php?category=' + $(this).val();
    }
  });
});
</script>
</body>
</html>
