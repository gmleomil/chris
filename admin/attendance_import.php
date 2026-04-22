<?php
include 'includes/session.php';
include 'includes/header.php';
date_default_timezone_set('Asia/Manila');
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">
<section class="content-header">
  <h1>Attendance Import (CSV)</h1>
</section>

<section class="content">

<?php if(isset($_SESSION['error'])): ?>
  <div class="alert alert-danger">
    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
  </div>
<?php endif; ?>

<?php if(isset($_SESSION['success'])): ?>
  <div class="alert alert-success">
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
  </div>
<?php endif; ?>

<div class="box">
  <div class="box-header with-border">
    <h3 class="box-title">Upload Attendance CSV</h3>
  </div>

  <form method="POST" action="attendance_import_process.php" enctype="multipart/form-data">
    <div class="box-body">

      <div class="form-group">
        <label>Device</label>
        <select name="device_id" class="form-control" required>
          <option value="">-- Select Device --</option>
          <?php
          $rs = $conn->query("SELECT device_id, device_name, ip_address FROM tbl_bio_device WHERE is_active=1 ORDER BY device_id ASC");
          while($d = $rs->fetch_assoc()){
            $id = (int)$d['device_id'];
            $nm = htmlspecialchars($d['device_name'].' ('.$d['ip_address'].')');
            echo "<option value='{$id}'>{$nm}</option>";
          }
          ?>
        </select>
      </div>

      <div class="form-group">
        <label>CSV File</label>
        <input type="file" name="att_file" class="form-control" accept=".csv" required>
        <p class="help-block">
          Format expected:<br>
          BIO Number,Attendance Logs,Other ,Other .1,Other .2,Other
        </p>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="dry_run" value="1">
          Dry Run (Preview only, no insert)
        </label>
      </div>

    </div>

    <div class="box-footer">
      <button type="submit" class="btn btn-primary">
        <i class="fa fa-upload"></i> Import Attendance
      </button>
    </div>
  </form>

</div>
</section>
</div>

<?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>