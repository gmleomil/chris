<?php include 'includes/session.php'; ?>
<?php
  $catid = 188;
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
  }
?>
<?php $uid = $user['emp_id']; ?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Submitted Grades</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Subjects Handled</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-warning'></i> Error!</h4>
                  ".$_SESSION['error']."
                </div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-check'></i> Success!</h4>
                  ".$_SESSION['success']."
                </div>";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <div class="input-group col-sm-5">
                <span class="input-group-addon">Academic Period:</span>
                <select class="form-control" id="catlist">
                  <option>--SELECT--</option>
                  <?php
                    $sql = "SELECT DISTINCT(p.period_id), CONCAT(p.period_name, ' - ', p.period_semester) AS period FROM tbl_period p ORDER BY `period` DESC";
                    $query = $conn->query($sql);
                    while($catrow = $query->fetch_assoc()){
                      $selected = ($catid == $catrow['period_id']) ? " selected" : "";
                      echo "<option value='".$catrow['period_id']."' ".$selected.">".$catrow['period']."</option>";
                    }
                  ?>
                </select>
              </div>
              
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>Action</th>
                    <th>Description</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><a href="#updateyrlevel" data-toggle="modal" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i> Update Student Status</a></td>
                    <td>Update student status.</td>
                  </tr>
                  <tr>
                    <td><a href="#updatetable" data-toggle="modal" class="btn btn-danger btn-sm"><i class="fa fa-edit"></i> Update Student Grades Table</a></td>
                    <td>Modify the student grades table.</td>
                  </tr>
                  <tr>
                    <td><a href="#updatesched" data-toggle="modal" class="btn btn-success btn-sm"><i class="fa fa-edit"></i> Update Class Schedule</a></td>
                    <td>Change the class schedule.</td>
                  </tr>
                  <tr>
                    <td><a href="#updatestudsched" data-toggle="modal" class="btn btn-success btn-sm"><i class="fa fa-edit"></i> Update Student Schedule</a></td>
                    <td>Modify student schedules.</td>
                  </tr>
                  <tr>
                    <td><a href="#updategrades" data-toggle="modal" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i> Update Average Grades</a></td>
                    <td>Update students' average grades.</td>
                  </tr>
                  <tr>
                    <td><a href="#changestatus" data-toggle="modal" class="btn btn-success btn-sm"><i class="fa fa-edit"></i> Change Upload Status</a></td>
                    <td>Change the upload status of grades.</td>
                  </tr>
                  <tr>
                    <td><a href="#addcashiering" data-toggle="modal" class="btn btn-success btn-sm"><i class="fa fa-edit"></i> Update Cashiering</a></td>
                    <td>Update Cashiering Table.</td>
                  </tr>
                  
                 
                 
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>   
  </div>
  <?php include 'google_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'updatepage.php';
    }
    else{
      window.location = 'updatepage.php?category='+$(this).val();
    }
  });
});
</script>
</body>
</html>
