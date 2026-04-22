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
       $sql1 = "SELECT cb.cb_code as 'CODE', CONCAT(p.period_name,' - ',p.period_semester) as period ,s.subject_code as 'Subject', s.subject_description as 'Desc' FROM tbl_class_schedule cs, tbl_subject s, tbl_period p, tbl_class_block cb WHERE cs.cssubject_id = s.subject_id and cs.csperiod_id = p.period_id and cb.cb_id = cs.class_block_id and cs.class_schedule_id = '$class_id'";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

      ?>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Subjects Handled</a></li>
        <li class="active">Subjects</li>
      </ol>
    </section>
    <!-- Main content -->
    <section class="content">
     <style>

h1 {
  text-align: center;
}

h2 {
  text-align: center;
}

h3 {
  text-align: center;
}
h4 {
  text-align: center;
}
table td, table th {
  font-size: 12px; /* Adjust the size as needed */
}

</style>
      <div class="row">
         <div class="invoice p-3 mb-3">
                <div class="col-12">
                  <h2 class="page-header">
                    <img src="ggggg.png" width="70" 
                    height="60" style = "position:absolute; left:110px; top:-25px;">
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    <small>Andres-Dizon Bldg., Pioneer Ave., General Santos City</small> 
                  </h2>
                  </div>
                  <h4 style="line-height:10px;">
                    Grades Report - <?php echo $row1['period'];?>
                  </h4>
                  <h4>
                    <?php echo $row1['CODE']." -  ".$row1['Subject']." - ".$row1['Desc'];?>
                  </h4>
              </div>
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">

                 <h5>Date Printed: <?php date_default_timezone_set('Asia/Manila');
                 echo date("Y-m-d H:i:s"); ?> </h5>
              <table id="" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Name</th>
                  <th>Course</th>
                  <th>Year Level</th>
                  <th>Prelim</th>
                  <th>Midterm</th>
                  <th>Semi-finals</th>
                  <th>Finals</th>
                  <th>Average</th>
                  <th>Equivalent</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT t1.sg_student_id 'ID', CONCAT(t4.s_ln, ', ', t4.s_fn, ' ', t4.s_mn) AS 'Name',t5.course_code as 'Course', t1.sg_yearlevel as 'Year Level', t1.sg_prelim as PRELIM, t1.sg_midterm as MIDTERM, t1.sg_semi as SEMI, t1.sg_final as FINAL, t1.sg_average as AVERAGE FROM tbl_students_grades t1 JOIN tbl_class_schedule t3 ON t1.sg_class_id = t3.class_schedule_id AND t3.csperiod_id = t1.sg_period_id JOIN tbl_student t4 ON t1.sg_student_id = t4.s_id_no JOIN tbl_course t5 ON t1.sg_course_id = t5.course_id WHERE t1.sg_class_id = '$class_id' and t1.sg_grade_status = 'Enrolled' order by t4.s_ln;";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['ID'];?></td>
                          <td><?php echo $row['Name'];?></td>
                          <td><?php echo $row['Course'];?></td>
                          <td><?php echo $row['Year Level'];?></td>
                          <td><?php echo $row['PRELIM'];?></td>
                          <td><?php echo $row['MIDTERM'];?> </td>
                          <td><?php echo $row['SEMI'];?> </td>
                          <td><?php echo $row['FINAL'];?> </td>
                          <td><?php echo $row['AVERAGE'];?> </td>
                          <td><?php
                          $finalsg = $row['AVERAGE'];
                           switch ($finalsg) {
                            case '75':
                              echo '3.0';
                              break;
                            case '76':
                              echo '2.9';
                              break;
                            case '77':
                              echo '2.8';
                              break;
                            case '78':
                              echo '2.7';
                              break;
                            case '79':
                              echo '2.6';
                              break;
                            case '80':
                              echo '2.5';
                              break;
                            case '81':
                              echo '2.4';
                              break;
                            case '82':
                              echo '2.3';
                              break;
                            case '83':
                              echo '2.2';
                              break;
                            case '84':
                              echo '2.1';
                              break;
                            case '85':
                              echo '2.0';
                              break;
                            case '86':
                              echo '1.9';
                              break;
                            case '87':
                              echo '1.8';
                              break;
                            case '88':
                              echo '1.7';
                              break;
                            case '89':
                              echo '1.6';
                              break;
                            case '90':
                              echo '1.5';
                              break;
                            case '91':
                              echo '1.4';
                              break;
                            case '92':
                              echo '1.3';
                              break;
                            case '93':
                              echo '1.2';
                              break;
                            case '94':
                              echo '1.1';
                              break;
                            case '95':
                              echo '1.1';
                              break;
                            case '96':
                              echo '1.1';
                              break;
                            case '97':
                              echo '1.1';
                              break;
                            case '98':
                              echo '1.1';
                              break;
                            case '99':
                              echo '1.1';
                              break;
                            case '100':
                              echo '1.1';
                              break;   
                            default:
                              echo '5.0';
                              break;
                          } ?> </td>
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
      <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
                  <h5><strong>Instructor: </strong></h5>
                  <h5 style="margin-top: 30px;">
                  <?php echo $user['emp_first_name'].' '.$user['emp_last_name']; ?>
                  </h5>

      </div>
    </div>
    </section>   
  </div>
  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>
<script>
  window.addEventListener("load", window.print());
</script>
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
