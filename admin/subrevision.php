<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['emp_id'];
$class_id = $_GET['id'];
$p_id = $_GET['pid'];

?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <?php 
       $sql1 = "SELECT cs.class_schedule_code as 'Code', s.subject_code as 'Subject' FROM tbl_class_schedule cs, tbl_subject s WHERE cs.cssubject_id = s.subject_id and cs.class_schedule_id = '$class_id'";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

      ?>
      <h1>
       Revise Grades  <?php echo $row1['Code']." - ".$row1['Subject'];?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Subjects Handled</a></li>
        <li class="active">Students</li>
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
            <div class="box-header with-border">
              <?php 
              $sqlu = "SELECT * FROM tbl_cashier_status WHERE cashier_id = 6";
              $queryu = $conn->query($sqlu);
              $studentu = $queryu->fetch_assoc();

              if ($studentu['cashiering_status'] == 1) {
            
              ?>
              <button href="#addnewrevision" data-toggle="modal" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-plus"></i> Import File</button>
              <?php }
                else{ ?>
                  <button href="#addnewrevision" data-toggle="modal" class="btn btn-primary btn-sm btn-flat" disabled><i class="fa fa-plus"></i> Import File</button>
                   <?php } ?>
              <a href="#exportmasterlistrevision" data-toggle="modal" class="btn btn-success btn-sm btn-flat"><i class="fa fa-download"></i> Export Masterlist</a>
              <a href="revision-print.php?id=<?php echo $class_id;?>&pid=<?php echo $p_id?>" target="_blank" class="btn btn-default btn-sm btn-flat"><i class="fa fa-print"></i> Print Revision Grades</a>
            </div>
            <div class="box-body">
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Name</th>
                  <th>Course</th>
                  <th>Year Level</th>
                  <th>Grades</th>
                  <th>Revised Grades</th>
                  <th>Status</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT t1.sg_student_id 'ID', CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS 'Name',t5.course_code as 'Course', t1.sg_yearlevel as 'Year Level', t1.sg_average as AVERAGE, r.revise_grades as REVISE, r.status FROM tbl_students_grades t1 JOIN tbl_class_schedule t3 ON t1.sg_class_id = t3.class_schedule_id AND t3.csperiod_id = t1.sg_period_id JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no JOIN tbl_course t5 ON t1.sg_course_id = t5.course_id JOIN tbl_revisegrades r ON r.class_id = t1.sg_class_id AND r.student_id = t1.sg_student_id WHERE t1.sg_class_id = '$class_id' and t1.sg_period_id = '$p_id' and t1.sg_grade_status = 'Enrolled' order by t4.s_ln;";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['ID'];?></td>
                          <td><?php echo $row['Name'];?></td>
                          <td><?php echo $row['Course'];?></td>
                          <td><?php echo $row['Year Level'];?></td>
                          <td><?php echo $row['AVERAGE'];?> </td>
                          <td><?php echo $row['REVISE'];?> </td>
                          <td>
        <?php 
          if ($row['status'] == 1) {
              echo 'Uploaded';
          } else {
              echo 'Not Uploaded';
          }
        ?>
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
  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script type="text/javascript">
  $(document).ready(function() {
    $('#editgrade').on('hide.bs.modal', function () {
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
