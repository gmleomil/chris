<?php include 'includes/session.php'; ?>

<?php
  // Default period
  $catid = 188;

  if (isset($_GET['category'])) {
    $catid = (int) $_GET['category'];
  }

  $uid = $user['emp_id'];
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">

    <section class="content-header">
      <h1>Submitted Grades</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Submitted Grades</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if (isset($_SESSION['error'])) {
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".$_SESSION['error']."
            </div>
          ";
          unset($_SESSION['error']);
        }

        if (isset($_SESSION['success'])) {
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".$_SESSION['success']."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">

              <!-- Period Selection + Buttons -->
              <div class="row" style="margin-bottom: 20px;">

                <div class="col-sm-6">
                  <div class="input-group">
                    <span class="input-group-addon">Academic Period:</span>
                    <select class="form-control" id="catlist">
                      <option value="0">--SELECT--</option>

                      <?php
                        $sql = "SELECT p.period_id, CONCAT(p.period_name, ' - ', p.period_semester) AS period
                                FROM tbl_period p ORDER BY period DESC";
                        $query = $conn->query($sql);
                        while ($row = $query->fetch_assoc()) {
                          $selected = ($catid == $row['period_id']) ? "selected" : "";
                          echo "<option value='".$row['period_id']."' $selected>".$row['period']."</option>";
                        }
                      ?>

                    </select>
                  </div>
                </div>

                <div class="col-sm-6">
                  <div class="pull-right">
                    <a href="#printgrade" data-toggle="modal" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-print"></i> Print Report
                    </a>
                    <a href="#exportgrade" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                      <i class="fa fa-download"></i> Export Grades
                    </a>
                    <a href="#exportgraderevise" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                      <i class="fa fa-download"></i> Export Revised Grades
                    </a>
                  </div>
                </div>

              </div>

            </div><!-- /.box-body -->
          </div><!-- /.box -->
        </div><!-- /.col -->
      </div><!-- /.row -->

    </section>
  </div>

  <?php include 'google_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>

</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(document).ready(function() {
  $('#catlist').on('change', function() {
    var val = $(this).val();
    if (val == 0) {
      window.location = 'dlgrade.php';
    } else {
      window.location = 'dlgrade.php?category=' + val;
    }
  });
});
</script>

</body>
</html>
