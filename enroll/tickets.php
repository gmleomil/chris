<?php include 'includes/session.php'; ?>
<?php

  $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $catid = $periodrow['period_id'];
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
  //  $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['ua_id'];?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        RESTLESS HERON TICKETS
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li>Restless Heron</li>
        <li class="active">Tickets</li>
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
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <div class="box-header with-border">
              <a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-plus"></i> Import File</a>
              
            </div>
              <div class="box-body">
              </div>
              <table id="example1" class="table table-bordered">
                <thead>
                      <th>Ticket ID </th>
                      <th>Ticket Holder's Name</th>
                      <th>Payment Status</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT * FROM tickets;";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['msuid'];?></td>
                          <td><?php echo $row['first_name'].' '.$row['last_name'];?></td>
                          <?php if ($row['paid'] == 0) { ?>
                          <td><span class='label label-danger'>Not yet paid</span></td>
                          <?php } else { ?>
                          <td><span class='label label-success'>Paid</span></td>
                          <?php }?>
                          <td> <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updatepay" href="updatepay_modal.php?id=<?php echo $row['msuid'];?>" ><i class='fa fa-edit'></i>Update Payment</button>
                          </td>
                        </tr>
                      <?php 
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
  <?php include 'update_pay_modal.php'; ?>
  <?php include 'updatepass_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'import_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
    $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'enrollstudents.php';
    }
    else{
      window.location = 'enrollstudents.php?category='+$(this).val();
    }
    
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#edit').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#delete').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });
});

function getRow(id){
  $.ajax({
    type: 'POST',
    url: 'book_row.php',
    data: {id:id},
    dataType: 'json',
    success: function(response){
      $('.bookid').val(response.bookid);
      $('#edit_isbn').val(response.isbn);
      $('#edit_title').val(response.title);
      $('#catselect').val(response.category_id).html(response.name);
      $('#edit_author').val(response.author);
      $('#edit_publisher').val(response.publisher);
      $('#datepicker_edit').val(response.publish_date);
      $('#del_book').html(response.title);
    }
  });
}
</script>
<script type="text/javascript">
  $(document).ready(function() {
    $('#updatepay').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
  $(document).ready(function() {
    $('#updatepass').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
</body>
</html>
