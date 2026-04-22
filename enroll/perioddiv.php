<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['ua_id'];?>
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
        Exam Division
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li>Manage Settings</li>
        <li class="active">Exam Division</li>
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
              <table id="example1" class="table table-bordered">
                <thead>
                      <th>Examination ID</th>
                      <th>Examination Division</th>
                      <th>Active Status</th>
                      <th>Exam Status</th>
                      <th>Exam Date Start</th>
                      <th>Exam Date End</th>
                      <th>Exam Date</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT * FROM tbl_period_div";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['id'];?></td>
                          <td><?php echo $row['period_division'];?></td>
                          <?php 
                          if ($row['status'] == 0) {
                         ?>  
                    <td><span class="label label-danger">close</span></td>
                      <?php
                      }else { ?>
                    <td><span class="label label-success">open</span></td>
                  <?php } 
                      if ($row['exam_status'] == 0) {
                    ?>  
                    <td><span class="label label-danger">close</span></td>
                      <?php
                      }else { ?>
                    <td><span class="label label-success">open</span></td>
                  <?php } ?>
                          <td><?php echo $row['exam_start'];?></td>
                          <td><?php echo $row['exam_end'];?></td>
                          <td><?php echo $row['exam_date'];?></td>
                          <td> <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updateexperiod" href="updateexperiods_modal.php?id=<?php echo $row['id'];?>" ><i class='fa fa-edit'></i>Edit Details</button>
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
  <?php include 'updateexperiod_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#select_category').change(function(){
    var value = $(this).val();
    if(value == 0){
      window.location = 'book.php';
    }
    else{
      window.location = 'book.php?category='+value;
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
    $('#updateexperiod').on('hide.bs.modal', function () {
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
