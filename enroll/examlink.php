<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['emp_id'];?>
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
        Subjects Handled
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Subjects Handled</li>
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
                  <th>Section</th>
                  <th>Subject Code</th>
                  <th>Prelim</th>
                  <th>Midterm</th>
                  <th>Semi-final</th>
                  <th>Finals</th>
                  <th>Action</th>
                  
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT cs.class_schedule_id as 'Code', cb.cb_code as 'Section',s.subject_code as 'SubjCode',s.subject_description as 'SubjectDescription', cs.exam_link as 'ExamLink',cs.exam_link2 as 'ExamLink2',cs.exam_link3 as 'ExamLink3',cs.exam_link4 as 'ExamLink4' FROM tbl_class_schedule cs, tbl_class_block cb, tbl_day_schedule ds, tbl_subject s WHERE cs.class_block_id = cb.cb_id and cs.days_schedule = ds.ds_id and cs.cssubject_id = s.subject_id and cs.csperiod_id = 23 and cs.csemp_id = '$uid'";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['Section'];?></td>
                          <td><?php echo $row['SubjCode'];?></td>
                          <?php 
                          if ($row['ExamLink'] == "") {

                          ?>  
                          <td><span class="label label-danger">no link attached</span></td>
                          <?php
                          }else{
                          ?>
                          <td><span class="label label-success">link attached</span></td>
                          <?php
                          }
                          if ($row['ExamLink2'] == "") {
                          ?>
                          <td><span class="label label-danger">no link attached</span></td>
                          <?php
                          }else{
                          ?>
                          <td><span class="label label-success">link attached</span></td>
                          <?php
                          }if ($row['ExamLink3'] == "") {
                          ?>
                          <td><span class="label label-danger">no link attached</span></td>
                          <?php
                          }else
                          {
                          ?>
                          <td><span class="label label-success">link attached</span></td>
                          <?php
                            }
                            if ($row['ExamLink4'] == "") {
                          ?>
                          <td><span class="label label-danger">no link attached</span></td>
                          <?php
                        }
                          else { ?>
                          <td><span class="label label-success">link attached</span></td>
                          <?php } ?>
                          <td>
                            <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#editlink" href="editlink_modal.php?id=<?php echo $row['Code'];?>" ><i class='fa fa-edit'></i> Add Link</button>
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
  <?php include 'link_modal.php'; ?>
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
</body>
</html>
