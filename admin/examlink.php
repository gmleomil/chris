<?php include 'includes/session.php'; ?>
<?php
  $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $catid = $periodrow['period_id'];
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    //$where = 'WHERE books.category_id = '.$catid;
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
                    $sql = "SELECT cs.class_schedule_id as 'Code', cb.cb_code as 'Section',s.subject_code as 'SubjCode',s.subject_description as 'SubjectDescription', cs.exam_link as 'ExamLink',cs.exam_link2 as 'ExamLink2',cs.exam_link3 as 'ExamLink3',cs.exam_link4 as 'ExamLink4' FROM tbl_class_schedule cs, tbl_class_block cb, tbl_day_schedule ds, tbl_subject s WHERE cs.class_block_id = cb.cb_id and cs.days_schedule = ds.ds_id and cs.cssubject_id = s.subject_id and cs.csperiod_id = '$catid' and cs.csemp_id = '$uid'";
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
                            <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#edittimer" href="edittimer_modal.php?id=<?php echo $row['Code'];?>" ><i class='fa fa-edit'></i> Add Timer</button>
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
  <?php include 'timer_modal.php'; ?>
  <?php include 'link_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script type="text/javascript">
  $(document).ready(function() {
    $('#editlink').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
   $(document).ready(function() {
    $('#edittimer').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
<script>
$(function(){
  $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'examlink.php';
    }
    else{
      window.location = 'examlink.php?category='+$(this).val();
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
