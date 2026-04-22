<?php include 'includes/session.php'; ?>
<?php
  $catid = 143;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
  }
?>
<?php $uid = $user['emp_id'];?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>
  <div class="content-wrapper">
    <section class="content-header">
      <h1>SETTINGS PAGE</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Settings</li>
      </ol>
    </section>
    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>".$_SESSION['error']."</div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>".$_SESSION['success']."</div>";
          unset($_SESSION['success']);
        }
      ?>
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>Settings</th>
                  <th>Status</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT * FROM tbl_cashier_status";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      $status = $row['cashiering_status'] == 1 ? 'Active' : 'Inactive';
                      $btnClass = $row['cashiering_status'] == 1 ? 'btn-success' : 'btn-danger';
                      echo "<tr>
                              <td>".$row['name']."</td>
                              <td>
                                <button class='btn ".$btnClass." btn-sm toggle-status' data-id='".$row['cashier_id']."' data-status='".$row['cashiering_status']."'>
                                  $status
                                </button>
                              </td>
                            </tr>";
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

  $(document).on('click', '.toggle-status', function(){
    var button = $(this);
    var id = button.data('id');
    var currentStatus = button.data('status');
    var newStatus = currentStatus == 1 ? 0 : 1; // Toggle status

    $.ajax({
      type: 'POST',
      url: 'update_status.php',
      data: {id: id, status: newStatus},
      success: function(response){
        if(response == 'success'){
          if(newStatus == 1){
            button.removeClass('btn-danger').addClass('btn-success').text('Active');
          } else {
            button.removeClass('btn-success').addClass('btn-danger').text('Inactive');
          }
          button.data('status', newStatus);
        } else {
          alert('Failed to update status');
        }
      }
    });
  });
});
</script>
</body>
</html>
