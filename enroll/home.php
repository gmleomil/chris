<?php include 'includes/session.php'; ?>
<?php 
  include 'includes/timezone.php'; 
  $today = date('Y-m-d');
  $year = date('Y');
  if(isset($_GET['year'])){
    $year = $_GET['year'];
  }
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
      <h1>
        Dashboard
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Dashboard</li>
      </ol>
    </section>

    <!-- Main content -->
    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".$_SESSION['error']."
            </div>
          ";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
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
      <!-- Small boxes (Stat box) -->
      <div class="row">
        <?php if ($_SESSION['account_type'] == 'Cashier') {
        ?>
        <div class="col-lg-3 col-xs-6">
          <!-- small box -->
          <div class="small-box bg-green">
            <div class="inner">
              <?php
                $uid = $user['ua_id'];
                $sql = "SELECT r.id,r.reference_code AS 'CODE', r.remittance_center AS 'CENTER', r.senders_name AS 'SENDERS', r.mobileNumber AS 'MOBILE', r.purpose AS 'PURPOSE', r.amount AS 'AMOUNT', s.s_fn AS 'FIRSTNAME', s.s_ln AS 'LASTNAME' FROM tbl_remittance r, tbl_student s WHERE r.student_id = s.s_id_no AND r.status = 9";
                $query = $conn->query($sql);

                echo "<h3>".$query->num_rows."</h3>";
              ?>
          
              <p>To claim</p>
            </div>
            <div class="icon">
              <i class="fa fa-money"></i>
            </div>
            <a href="toclaim.php" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
          </div>

        </div>
        <div class="col-lg-3 col-xs-6">
          <!-- small box -->
          <div class="small-box bg-blue">
            <div class="inner">
              <?php
                $sql1 = "SELECT r.id,r.reference_code AS 'CODE', r.remittance_center AS 'CENTER', r.senders_name AS 'SENDERS', r.mobileNumber AS 'MOBILE', r.purpose AS 'PURPOSE', r.amount AS 'AMOUNT', s.s_fn AS 'FIRSTNAME', s.s_ln AS 'LASTNAME' FROM tbl_remittance r, tbl_student s WHERE r.student_id = s.s_id_no AND r.status = 10";
                $query1 = $conn->query($sql1);

                echo "<h3>".$query1->num_rows."</h3>";
                
              ?>

              <p>Received</p>
            </div>
            <div class="icon">
              <i class="fa fa-pie-chart"></i>
            </div>
            <a href="receiveclaim.php" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
          </div>
        </div>
        <?php 
      }
      else{
        ?>
        <div class="col-lg-3 col-xs-6">
          <!-- small box -->
          <div class="small-box bg-green">
            <div class="inner">
              <?php
                $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
                $periodquery = $conn->query($periodsql);
                $periodrow = $periodquery->fetch_assoc();
                $catid = $periodrow['period_id'];
                $uid = $user['ua_id'];
                $sql = "SELECT COUNT(enrollment_id) as stud FROM tbl_enrollment WHERE eperiod_id = '$catid';";
                $query = $conn->query($sql);
                $row = $query->fetch_assoc();

                echo "<h3>".$row['stud']."</h3>";
              ?>
          
              <p>Enrolled</p>
            </div>
            <div class="icon">
              <i class="fa fa-graduation-cap"></i>
            </div>
            <a href="pendingstudents.php" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
          </div>

        </div>
      <?php }?>
        <!-- ./col -->
      </div>
      <!-- /.row -->
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Welcome to Cronasia's Enrollment Portal</h3>
              
              <div class="box-body">
              <a href="permit-report-print.php" target="_blank" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-print"></i> Print Permit</a>

        </div>
            </div>
           
          </div>
        </div>
      </div>

      </section>
      <!-- right col -->
    </div>
  	<?php include 'includes/footer.php'; ?>

</div>
<!-- ./wrapper -->

<!-- Chart Data -->

<!-- End Chart Data -->
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#select_year').change(function(){
    window.location.href = 'home.php?year='+$(this).val();
  });
});
</script>
</body>
</html>
