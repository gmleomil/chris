<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_POST['print'])){
    $uid = $user['emp_id'];
    $period_id = $_POST['code'];
    $period = $_POST['period'];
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
       $sql1 = "SELECT CONCAT(p.period_name,' - ',p.period_semester) as period FROM tbl_period p WHERE p.period_id = '$period_id'";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

        $sql2 = "SELECT period_division FROM tbl_period_div WHERE id = '$period'";
        $query2 = $conn->query($sql2);
        $row2 = $query2->fetch_assoc();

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
                  <h4>
                    Grades Report - <?php echo $row1['period'];?> -  <?php echo $row2['period_division'];?>
                  </h4>
              </div>
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">

                 <h5>Date Printed: <?php date_default_timezone_set('Asia/Manila');
                 echo date("Y-m-d H:i:s"); ?> </h5>
                 <h4>FULL TIME AND FULL TIME PROBATIONARY</h4>
              <table id="" class="table table-bordered">
                <thead>
                  <th>Last Name</th>
                  <th>First Name</th>
                  <th># of Class Schedules Passed</th>
                  <th># of Handled Class</th>
                  
                </thead>
               <tbody>
                  <?php

                  if ($period == 1) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status != 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_prelim != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status != 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  } elseif ($period == 2) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status != 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_midterm != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status != 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }
                  elseif ($period == 3) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status != 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_semi != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status != 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }elseif ($period == 4) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status != 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_final != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status != 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }else {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status != 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_average != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status != 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }
                    
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['emp_last_name'];?></td>
                          <td><?php echo $row['emp_first_name'];?></td>
                          <td><?php echo $row['PASS'];?></td>
                          <td><?php echo $row['hand'];?></td>
                        </tr>
                      <?php 
                    
                  }
                  ?>
                </tbody>
              </table>
              <h4>---PART TIME---</h4>
              <table id="" class="table table-bordered">
                <thead>
                  <th>Last Name</th>
                  <th>First Name</th>
                  <th># of Class Schedules Passed</th>
                  <th># of Handled Class</th>
                  
                </thead>
               <tbody>
                  <?php

                  if ($period == 1) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status = 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_prelim != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status = 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  } elseif ($period == 2) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status = 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_midterm != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status = 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }
                  elseif ($period == 3) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status = 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_semi != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status = 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }elseif ($period == 4) {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status = 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_final != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status = 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }else {
                    $sql = "SELECT e.emp_last_name, e.emp_first_name, IFNULL(COUNT(DISTINCT(g.sg_class_id)), 0) AS PASS, a.hand FROM (SELECT em.emp_id AS id, COUNT(c.class_schedule_id) AS hand FROM tbl_class_schedule c JOIN tbl_employee em ON em.emp_id = c.csemp_id WHERE c.csperiod_id = '$period_id' AND em.is_active = 'Active' AND em.emp_status = 'PART TIME' AND c.is_active = 'Active' GROUP BY em.emp_id ) a JOIN tbl_employee e ON e.emp_id = a.id LEFT JOIN tbl_class_schedule cs ON cs.csemp_id = e.emp_id LEFT JOIN tbl_students_grades g ON g.sg_class_id = cs.class_schedule_id AND g.sg_average != '' AND g.sg_period_id = '$period_id' WHERE e.is_active = 'Active' AND e.emp_status = 'PART TIME' GROUP BY e.emp_id ORDER BY e.emp_last_name;";
                  }
                    
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['emp_last_name'];?></td>
                          <td><?php echo $row['emp_first_name'];?></td>
                          <td><?php echo $row['PASS'];?></td>
                          <td><?php echo $row['hand'];?></td>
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
                  <h5><strong>Prepared by: </strong></h5>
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
