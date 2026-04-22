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
if(isset($_POST['period'])){
    $divid = $_POST['period'];
  }else
  {
    $divid = $_GET['pid'];
  }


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
        <?php echo $row1['Code']." - ".$row1['Subject'];?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Subjects Handled</a></li>
        <li><a href="#"></i> Students</a></li>
        <li class="active">Exam Monitoring</li>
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
              
            </div>
            <div class="box-body">
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Name</th>
                  <th>Course</th>
                  <th>Year Level</th>
                  <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT DISTINCT(s.s_id_no), CONCAT(s.s_ln, ', ',s.s_fn,' ', s.s_mn) AS 'name', c.course_code, s.s_yr_lvl FROM tbl_student_timer st, tbl_student s, tbl_course c WHERE st.student_id = s.s_id_no AND c.course_id = s.s_course_id AND st.class_id = '$class_id' AND st.div_id = '$divid'";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['s_id_no'];?></td>
                          <td><?php echo $row['name'];?></td>
                          <td><?php echo $row['course_code'];?></td>
                          <td><?php echo $row['s_yr_lvl'];?></td>
                          <td>
                            <button class='btn btn-success btn-sm edit btn-flat' data-toggle="modal" data-target="#resetexam" href="resetexam_modal.php?id=<?php echo $row['s_id_no'];?>&cid=<?php echo $class_id; ?>&pid=<?php echo $divid; ?>"><i class='fa fa-edit'></i> Reset Exam</button>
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
  <?php include 'reset_modal.php'; ?>
  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script type="text/javascript">
  $(document).ready(function() {
    $('#resetexam').on('hide.bs.modal', function () {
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
