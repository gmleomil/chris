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
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        College Instructors
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Instructors</li>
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
              <div class="box-body">
                <div class="input-group col-sm-5">
                        <span class="input-group-addon">Academic Period:</span>
                        <select class="form-control" id="catlist">
                          <option >--SELECT--</option>
                          
                          <?php
                            $studcourse = $student1['course_id'];
                            $studyear = $student1['s_yr_lvl'];
                            $sql = "SELECT DISTINCT(p.period_id),CONCAT(p.period_name,' - ',p.period_semester) as period FROM tbl_period p ORDER BY `period` DESC";
                            $query = $conn->query($sql);
                            while($catrow = $query->fetch_assoc()){
                              $selected = ($catid == $catrow['period_id']) ? " selected" : "";
                              echo "
                                <option value='".$catrow['period_id']."' ".$selected.">".$catrow['period']."</option>
                              ";
                            }
                          ?>
                        </select>
                     </div>
              </div>
              <table id="example1" class="table table-bordered">
                <thead>
                      <th>Employee ID</th>
                      <th>Last Name</th>
                      <th>First Name</th>
                      <th>Evaluation Link</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT emp_id,emp_code,emp_first_name,emp_last_name, evaluation_link FROM tbl_employee WHERE emp_id IN (SELECT cs.csemp_id FROM tbl_class_schedule cs WHERE cs.csperiod_id = '$catid')";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['emp_code'];?></td>
                          <td><?php echo $row['emp_last_name'];?></td>
                          <td><?php echo $row['emp_first_name'];?> </td>
                          <?php if ($row['evaluation_link'] == '') { ?>
                          <td><span class='label label-danger'>Not Available</span></td>
                          <?php } else { ?>
                          <td><span class='label label-success'>Available</span></td>
                          <?php }?>
                          <td> <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updateteacher" href="updateteachers_modal.php?id=<?php echo $row['emp_id'];?>" ><i class='fa fa-edit'></i>Details</button>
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
  <?php include 'updateteacher_modal.php'; ?>
  
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
    $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'teachers.php';
    }
    else{
      window.location = 'teachers.php?category='+$(this).val();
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
    $('#updateteacher').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
 
</script>
</body>
</html>
