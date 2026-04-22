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
        Enrolled Students
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li>Enrolled Students</li>
        <li class="active">Enrolled</li>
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
                      <th>ID Number</th>
                      <th>Student's Name</th>
                      <th>Year Level</th>
                      <th>Course</th>
                      <th>Scholarship</th>
                      <th>Password</th>
                      <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT s.s_id_no, s.s_fn, s.s_ln, s.s_yr_lvl, c.course_code, s.stud_pass, s.pass_status ,ss.scholar_name FROM tbl_student s, tbl_enrollment e, tbl_course c ,tbl_scholarship_status ss WHERE s.s_id_no = e.estudent_id AND s.s_course_id = c.course_id AND s.s_scholarship = ss.scholar_id AND e.eperiod_id = '$catid';";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['s_id_no'];?></td>
                          <td><?php echo $row['s_fn'].' '.$row['s_ln'];?></td>
                          <td><?php echo $row['s_yr_lvl'];?></td>
                          <td><?php echo $row['course_code'];?> </td>
                          <td><?php echo $row['scholar_name'];?> </td>
                          <?php if ($row['pass_status'] == 0) { ?>
                          <td><span class='label label-danger'>Not Changed</span></td>
                          <?php } else { ?>
                          <td><span class='label label-success'>Changed</span></td>
                          <?php }?>
                          <td> <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#updatestatus" href="updatestatuss_modal.php?id=<?php echo $row['s_id_no'];?>" ><i class='fa fa-edit'></i>Details</button>
                            <button class='btn btn-info btn-sm edit btn-flat' data-toggle="modal" data-target="#updatepass" href="updatepasss_modal.php?id=<?php echo $row['s_id_no'];?>" ><i class='fa fa-edit'></i>Password</button>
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
  <?php include 'updatepass_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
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
    $('#updatestatus').on('hide.bs.modal', function () {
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
