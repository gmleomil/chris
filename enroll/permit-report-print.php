<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_POST['print'])){
    $uid = $user['ua_id'];
    $period_id = $_POST['code'];
    $period = $_POST['period'];
  }
$uid = $user['ua_id'];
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
       $sql1 = "SELECT `period_division` FROM `tbl_period_div` WHERE `status` = 1 ORDER BY `id` DESC LIMIT 1;";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

      ?>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Permit</a></li>
        <li class="active">Permit Report</li>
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
h5 {
  text-align: center;
}

</style>
      <div class="row">
         <div class="invoice p-3 mb-3">
                <div class="col-12">
                  <h1 class="page-header">
                    <img src="ggggg.png" width="80" 
                    height="80" style = "position:absolute; left:110px; top:-25px;">
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    <small>Andres-Dizon Bldg., Pioneer Ave., General Santos City</small> 
                  </h1>
                  </div>
                  <h3 style="line-height:10px;">
                    Permit Report - <?php echo $row1['period_division'];?>
                  </h3>
              </div>
            <h4>Date Printed: <?php date_default_timezone_set('Asia/Manila');
                 echo date("Y-m-d H:i:s"); ?> </h4>
        <div class="col-xs-12">
          <?php 
            $sql2 = "SELECT c.course_id, c.course_code  FROM tbl_course c, tbl_user_dept ue WHERE c.course_id = ue.course_id AND ue.ua_id IN (SELECT ua.ua_id FROM tbl_user_account ua WHERE ua.ua_id = '$uid') ORDER BY c.course_code;";
            $query2 = $conn->query($sql2);
            
            while($row2 = $query2->fetch_assoc()) {
              $courseid = $row2['course_id'];
          ?>
          <div class="box">
            <h4><?php echo $row2['course_code']; ?></h4>
            <div class="box-body">
              <table id="" class="table table-bordered">
                <thead>
                  <th>Year Level</th>
                  <th># of Student Permit</th>
                  <th># of Enrolled Students</th>
                  <th># of No Permit</th>
                  <th>Percentage</th>
                  
                </thead>
               <tbody>
                  <?php
                    $sql = "SELECT COALESCE(permit_query.course_code, enrolled_query.course_code) AS course_code, COALESCE(permit_query.s_yr_lvl, enrolled_query.s_yr_lvl) AS s_yr_lvl, permit_query.permit, enrolled_query.enrolled FROM ( SELECT c.course_code,s.s_yr_lvl, COUNT(s.s_id_no) AS permit FROM tbl_student s LEFT JOIN tbl_course c ON s.s_course_id = c.course_id WHERE s.eval_id = 1 AND c.course_id = '$courseid' GROUP BY c.course_code, s.s_yr_lvl) AS permit_query JOIN ( SELECT NULL AS course_code, s.s_yr_lvl,COUNT(s.s_id_no) AS enrolled FROM tbl_enrollment e JOIN tbl_student s ON e.estudent_id = s.s_id_no WHERE e.eperiod_id = 170 AND s.s_course_id = '$courseid' GROUP BY s.s_yr_lvl) AS enrolled_query ON permit_query.s_yr_lvl = enrolled_query.s_yr_lvl ORDER BY COALESCE(permit_query.course_code, enrolled_query.course_code), COALESCE(permit_query.s_yr_lvl, enrolled_query.s_yr_lvl);";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      $percent = round((($row['permit'])/$row['enrolled'])*100,2);
                      ?>
                        <tr>
                          <td><?php echo $row['s_yr_lvl'];?></td>
                          <td><?php echo $row['permit'];?></td>
                          <td><?php echo $row['enrolled'];?></td>
                          <td><?php echo $row['enrolled'] - $row['permit'];?></td>
                          <td><?php echo $percent;?>%</td>
                        </tr>
                      <?php 
                    
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php } ?>
        </div>
      </div>
      <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
                  <h4><strong>Prepared by: </strong></h4>
                  <h4 style="margin-top: 30px;">
                  <?php echo $user['ua_first_name'].' '.$user['ua_last_name']; ?>
                  </h4>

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
