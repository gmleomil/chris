<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php 
$userId = $user['emp_id'];


//get last date upload
    $sql = "SELECT `Date_In` FROM `employee_timelogs_tbl` ORDER BY `Date_In` DESC";
    $query = $conn->query($sql) or die($conn->error);
    $row = $query->fetch_assoc();
    $lastDateIn = $row['Date_In'];

    //get the starting date
    $startingDate = date_create($lastDateIn);
    date_sub($startingDate, date_interval_create_from_date_string("20 days"));
    $startingDate = date_format($startingDate, "Y-m-d");

    //get employee bio number and status
    $bioNum = $user['emp_code'];;
    $sql = "SELECT `emp_status` FROM `tbl_employee` WHERE `emp_code`='$bioNum'";
    $query_empData = $conn->query($sql) or die($conn->error);
    $row_empData = $query_empData->fetch_assoc();
    $employeeStatus = $row_empData['emp_status']; 

    //get company official time in and out
    $sql = "SELECT * FROM `timelog_setup_tbl`";
    $query_time = $conn->query($sql) or die($conn->error);
    $row_time = $query_time->fetch_assoc();
    $officialTimeIn = ($employeeStatus == "PROBATIONARY") ? $row_time['Probationary_Time_In'] : $row_time['Time_In'];
    $add15Min = "00:15:00";
    $secs = strtotime($add15Min)-strtotime("00:00:00");
    $officialTimeIn = date("H:i:s",strtotime($officialTimeIn)+$secs);
    $officialTimeOut = $row_time['Time_Out'];
    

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
      
      <h1>
       EMPLOYEE TIMELOG
      </h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">employee timelog</li>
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
       <h4 class="py-3">Last Update: <span class="text-danger"><?php echo $lastUpdate; ?></span></h3>
      <div class="row">
        <div class="col-xs-12">

          <div class="box">
            <div class="box-body">
             <table class="table table-bordered" id="example1">
                <thead>
                    <tr>
                        <th>Bio</th>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Time_In</th>
                        <th>Time_Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        for ($i=20; $i >= 0; $i--) { 
                            $thisDate=date_create($startingDate);
                            date_add($thisDate,date_interval_create_from_date_string($i . " days"));
                            $thisDate = date_format($thisDate,"Y-m-d");
                            
                            $thisDay = strtotime($thisDate);
                            $thisDay = date('D', $thisDay);

                            $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate'";
                            $query = $conn->query($sql) or die($conn->error);
                            $totalResult = $query->num_rows;

                            //check half duty schedule
                            $sql = "SELECT * FROM `halfduty_schedules_tbl` WHERE `Date`='$thisDate'";
                            $query_halfDuty = $conn->query($sql) or die($conn->error);
                            if($query_halfDuty->num_rows > 0){
                                $row_halfDuty = $query_halfDuty->fetch_assoc();
                                switch ($row_halfDuty['Duty_Schedule']) {
                                    case 'Morning':
                                        $officialTimeOut = "11:30:00";
                                        break;
                                    case 'Afternoon':
                                        $officialTimeIn = "13:15:00";
                                        break;
                                }
                            }

                            //check if half leave
                            $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                            $query_leave = $conn->query($sql) or die($conn->error);
                            if($query_leave->num_rows > 0){
                                $row_leave = $query_leave->fetch_assoc();
                                switch ($row_leave['Leave_Type']) {
                                    case 'Morning':
                                        $officialTimeIn = "13:15:00";
                                        break;
                                    case 'Afternoon':
                                        $officialTimeOut = "11:30:00";
                                        break;
                                }
                            }

                            if($totalResult){
                                $row = $query->fetch_assoc();
                                $timeIn = $row['Time_In'];
                                $timeOut = $row['Time_Out'];

                                //check Tardiness
                                if($timeIn > $officialTimeIn){
                                    $late = strtotime($timeIn) - strtotime($officialTimeIn);
                                }
                                else{
                                    $late = 0;
                                }

                                if($timeIn == "0000-00-00" || $timeOut == "0000-00-00" || $timeOut < $officialTimeOut){
                                    //check WFH
                                    $sql = "SELECT * FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                    $query_wfh = $conn->query($sql) or die($conn->error);
                                    if($query_wfh->num_rows){
                                        $row_wfh = $query_wfh->fetch_assoc();
                                        $employeeSchedule = explode(',', $row_wfh['Schedule']);
                                    }
                                    else{
                                        $employeeSchedule = ['Mon','Tue','Wed','Thu','Fri','Sat'];
                                    }
                                    
                                    //check class suspension
                                    $sql = "SELECT * FROM `class_suspension_tbl` WHERE `Date`='$thisDate'";
                                    $query_suspension = $conn->query($sql) or die($conn->error);
                                    
                                    //check holidays
                                    $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                    $query_holiday = $conn->query($sql) or die($conn->error);

                                    //check offsite duty
                                    $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                    $query_offsite = $conn->query($sql) or die($conn->error);

                                    //check leave
                                    $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                    $query_leave = $conn->query($sql) or die($conn->error);

                                    if(in_array($thisDay, $employeeSchedule) == false && $thisDay == "Sun"){
                                        $status = "<span class='label label-success'>Sunday</span>";
                                    }
                                    elseif(in_array($thisDay, $employeeSchedule) == false && $thisDay != "Sun") {
                                        $status = "<span class='label label-success'>WFH</span>";
                                    }
                                    elseif($query_suspension->num_rows > 0){
                                        $status = "<span class='label label-success'>Class Suspension</span>";
                                    }
                                    elseif($query_holiday->num_rows > 0) {
                                        $status = "<span class='label label-success'>Holiday</span>";
                                    }
                                    elseif($query_offsite->num_rows > 0) {
                                        $status = "<span class='label label-success'>Off-site Duty</span>";
                                    }
                                    elseif($query_leave->num_rows > 0) {
                                        $row_leave = $query_leave->fetch_assoc();
                                        $status = "<span class='label label-success'>Leave {$row_leave['Leave_Type']}</span>";
                                    }
                                    else{
                                        $status = "<span class='label label-danger'>Invalid Logs</span>";
                                    }

                                }
                                else{
                                    //check WFH
                                    $sql = "SELECT * FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                    $query_wfh = $conn->query($sql) or die($conn->error);
                                    if($query_wfh->num_rows){
                                        $row_wfh = $query_wfh->fetch_assoc();
                                        $employeeSchedule = explode(',', $row_wfh['Schedule']);
                                    }
                                    else{
                                        $employeeSchedule = ['Mon','Tue','Wed','Thu','Fri','Sat'];
                                    }
                                    
                                    //check class suspension
                                    $sql = "SELECT * FROM `class_suspension_tbl` WHERE `Date`='$thisDate'";
                                    $query_suspension = $conn->query($sql) or die($conn->error);
                                    
                                    //check holidays
                                    $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                    $query_holiday = $conn->query($sql) or die($conn->error);

                                    //check offsite duty
                                    $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                    $query_offsite = $conn->query($sql) or die($conn->error);

                                    //check leave
                                    $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                    $query_leave = $conn->query($sql) or die($conn->error);

                                    if(in_array($thisDay, $employeeSchedule) == false && $thisDay == "Sun"){
                                        $status = "<span class='label label-success'>Sunday</span>";
                                    }
                                    elseif(in_array($thisDay, $employeeSchedule) == false && $thisDay != "Sun") {
                                        $status = "<span class='label label-success'>WFH</span>";
                                    }
                                    elseif($query_suspension->num_rows > 0){
                                        $status = "<span class='label label-success'>Class Suspension</span>";
                                    }
                                    elseif($query_holiday->num_rows > 0) {
                                        $status = "<span class='label label-success'>Holiday</span>";
                                    }
                                    elseif($query_offsite->num_rows > 0) {
                                        $status = "<span class='label label-success'>Off-site Duty</span>";
                                    }
                                    elseif($query_leave->num_rows > 0) {
                                        $row_leave = $query_leave->fetch_assoc();
                                        $status = "<span class='label label-success'>Leave {$row_leave['Leave_Type']}</span>";
                                    }
                                    elseif($late > 0) {
                                        $status = "<span class='label label-danger'>Tardiness</span>";
                                    }
                                    else{
                                        $status = "<span class='label label-success'>Present</span>";
                                    }
                                }
                            }
                            else{
                                $timeIn = "00:00:00";
                                $timeOut = "00:00:00";

                                //check WFH
                                $sql = "SELECT * FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                $query_wfh = $conn->query($sql) or die($conn->error);
                                if($query_wfh->num_rows){
                                    $row_wfh = $query_wfh->fetch_assoc();
                                    $employeeSchedule = explode(',', $row_wfh['Schedule']);
                                }
                                else{
                                    $employeeSchedule = ['Mon','Tue','Wed','Thu','Fri','Sat'];
                                }
                                
                                //check class suspension
                                $sql = "SELECT * FROM `class_suspension_tbl` WHERE `Date`='$thisDate'";
                                $query_suspension = $conn->query($sql) or die($conn->error);
                                
                                //check holidays
                                $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                $query_holiday = $conn->query($sql) or die($conn->error);

                                //check offsite duty
                                $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                $query_offsite = $conn->query($sql) or die($conn->error);

                                //check leave
                                $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                $query_leave = $conn->query($sql) or die($conn->error);

                                if(in_array($thisDay, $employeeSchedule) == false && $thisDay == "Sun"){
                                    $status = "<span class='label label-success'>Sunday</span>";
                                }
                                elseif(in_array($thisDay, $employeeSchedule) == false && $thisDay != "Sun") {
                                    $status = "<span class='label label-success'>WFH</span>";
                                }
                                elseif($query_suspension->num_rows > 0){
                                    $status = "<span class='label label-success'>Class Suspension</span>";
                                }
                                elseif($query_holiday->num_rows > 0) {
                                    $status = "<span class='label label-success'>Holiday</span>";
                                }
                                elseif($query_offsite->num_rows > 0) {
                                    $status = "<span class='label label-success'>Off-site Duty</span>";
                                }
                                elseif($query_leave->num_rows > 0) {
                                    $row_leave = $query_leave->fetch_assoc();
                                    $status = "<span class='label label-success'>Leave {$row_leave['Leave_Type']}</span>";
                                }
                                else{
                                    $status = "<span class='label label-danger'>Absent</span>";
                                }

                            }
                    ?>

                    <tr>
                        <td><?= $bioNum; ?></td>
                        <td><?= $thisDate; ?></td>
                        <td><?= $thisDay; ?></td>
                        <td>
                            <?php
                                if($timeIn == "00:00:00"){
                                    echo "--:--:--";
                                }
                                else{
                                    $timeIn = new DateTime($timeIn);
                                    echo $timeIn->format('g:i a');
                                }
                            ?>
                        </td>
                        <td>
                            <?php
                                if($timeOut == "00:00:00"){
                                    echo "--:--:--";
                                }
                                else{
                                    $timeOut = new DateTime($timeOut);
                                    echo $timeOut->format('g:i a');
                                }
                            ?>
                        </td>
                        <td><?= $status; ?></td>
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
