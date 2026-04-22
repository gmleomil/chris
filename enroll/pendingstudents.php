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
        Pending Students
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li>Enrolled Students</li>
        <li class="active">Pending</li>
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
                      <th>OR Number</th>
                      <th>ID Number</th>
                      <th>Student's Name</th>
                      <th>Year Level</th>
                      <th>Date</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $id = $user['ua_id'];
                    $sql = "SELECT r.reference_code AS 'CODE', s.s_fn AS 'FIRSTNAME', r.ornumber AS 'OR', s.s_ln AS 'LASTNAME', r.date AS 'DATE',s.s_id_no AS 'ID',s.s_yr_lvl AS 'YEAR LEVEL',s.s_course_id FROM tbl_remittance r, tbl_student s WHERE r.student_id = s.s_id_no AND s.enrollment_stat != 4 AND r.status = 9 AND s.s_course_id IN (SELECT u.course_id FROM tbl_user_dept u WHERE u.ua_id = '$id')";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['CODE'];?></td>
                          <td><?php echo $row['OR'];?></td>
                          <td><?php echo $row['ID'];?></td>
                          <td><?php echo $row['FIRSTNAME'].' '.$row['LASTNAME'];?></td>
                          <td><?php echo $row['YEAR LEVEL'];?></td>
                          <td><?php echo $row['DATE'];?> </td>
                          <td>
                            <button class='btn btn-info btn-sm edit btn-flat' data-toggle="modal" data-target="#viewsubjects" href="viewsubjects_modal.php?id=<?php echo $row['ID'];?>" ><i class='fa fa-info'></i> View Details</button>
                            <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updatestatus" href="updatestatuss_modal.php?id=<?php echo $row['ID'];?>" ><i class='fa fa-edit'></i> Update Status</button>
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
  <?php include 'updatestatus_modal.php'; ?>
  <?php include 'view_subjects_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script type="text/javascript">
	$(document).ready(function() {
    $('#viewsubjects').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
<script type="text/javascript">
	$(document).ready(function() {
    $('#updatestatus').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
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
</body>
</html>
