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
        Pending remittances
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li>Cashiering</li>
        <li class="active">To Claim</li>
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
                    <th>Reference Code</th>
                      <th>Remittance Center</th>
                      <th>Sender's Name</th>
                      <th>Student's Name</th>
                      <th>Purpose</th>
                      <th>Amount</th>
                      <th>Date</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT r.id,r.reference_code AS 'CODE', r.remittance_center AS 'CENTER', r.senders_name AS 'SENDERS', r.mobileNumber AS 'MOBILE', r.purpose AS 'PURPOSE', r.amount AS 'AMOUNT', s.s_fn AS 'FIRSTNAME', s.s_ln AS 'LASTNAME', r.date AS 'DATE' FROM tbl_remittance r, tbl_student s WHERE r.student_id = s.s_id_no AND r.status = 3";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['CODE'];?></td>
                          <td><?php echo $row['CENTER'];?></td>
                          <td><?php echo $row['SENDERS'];?></td>
                          <td><?php echo $row['FIRSTNAME'].' '.$row['LASTNAME'];?></td>
                          <td><?php echo $row['PURPOSE'];?></td>
                          <td><?php echo $row['AMOUNT'];?></td>
                          <td><?php echo $row['DATE'];?> </td>
                          <td>
                            <button class='btn btn-info btn-sm edit btn-flat' data-toggle="modal" data-target="#viewdetails" href="viewdetails_modal.php?id=<?php echo $row['id'];?>" ><i class='fa fa-info'></i> View Details</button>
                            <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updatepending" href="updatependings_modal.php?id=<?php echo $row['id'];?>" ><i class='fa fa-edit'></i> Update Claim</button>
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
  <?php include 'updatepending_modal.php'; ?>
  <?php include 'toclaim_modal.php'; ?>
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
    $('#updatepending').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
<script type="text/javascript">
  $(document).ready(function() {
    $('#viewdetails').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>

</body>
</html>
