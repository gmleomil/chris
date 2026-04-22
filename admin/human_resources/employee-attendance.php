<?php
    require_once('../includes/conn.php');

    require_once('methods.php');
    $method = new Methods('../includes/conn.php');

    session_start();
    require_once('./includes/security.php');

    date_default_timezone_set("Asia/Kuala_Lumpur");
    $startingDate = date("Y-m-")."01";
    $dateToday = date("Y-m-d");

    $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id`='1'";
    $query = $conn->query($sql) or die($conn->error);
    $row = $query->fetch_assoc();

    //atendance Time
    $time = $row['Time_In'];
    $time2 = "00:15:00";
    $secs = strtotime($time2)-strtotime("00:00:00");
    $timeIn = date("H:i:s",strtotime($time)+$secs);
    $timeOut = $row['Time_Out'];

    $time3 = $row['Watch_Incentives_Time_In'];
    $time4 = "00:15:00";
    $secs = strtotime($time4)-strtotime("00:00:00");
    $watchIncentivesTime = date("H:i:s",strtotime($time3)+$secs);

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <?php require_once('./includes/title.php'); ?>
        <?php require_once('./includes/system_logo.php'); ?>
        <link rel="stylesheet" href="./bootstrap/css/table.style.css">
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" href="css/styles.css">
        <link rel="stylesheet" href="css/all.min.css">
        <script src="js/jquery.min.js"></script>
        <script src="./js/sweetalert.min.js"></script>
        <script src="./js/message-alert.js"></script>
        
        <style>
            a{
                text-decoration: none;
            }
            .menu-tab{
                color: rgb(150,150,150);
            }
            .menu-tab:hover{
                color: white;
            }
            #employee-attendance-tab{
                background-color: rgba(0,0,0,0.3);
                color: white;
            }

            .card-header .btn:hover{
                background-color: rgb(210,210,210);
            }
            .table tbody tr:hover{
                background-color: #a8dfff;
            }
        </style>

   </head>
    <body class="sb-nav-fixed">

        <?php require_once('./includes/top-bar.php'); ?>

        <div id="layoutSidenav">

            <!-- Navigation Bar -->
            <?php require_once('./includes/navbar.php'); ?>

            <div id="layoutSidenav_content">
                <main>
                    <div class="container-fluid px-4 mb-5">
                        <h1 class="mt-4">Employee Attendace</h1>
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item active">Home</li>
                            <li class="breadcrumb-item active">Employee Attendace</li>
                        </ol>

                        <div class="row">
                            <div class="card mb-4 pb-3" style="background-color:#212529;">
                                <div class="card-header mt-2" style="background-color:#3c8dbc;color:white;border:none;">

                                    <div style="width:100%;oveflow:auto;float:right;">

                                        <button id="print-employee-attendance" style="float:right;height:33px;" class="btn btn-light btn-sm rounded-0 d-inline mx-2"><i class="fa-solid fa-print"></i> Print</button>

                                        <button id="go-search-btn" style="float:right;height:33px;" class="btn btn-light btn-sm rounded-0 d-inline mx-2 px-2">Go</button>

                                        <input id="date-range-to" style="float:right;width:152px;height:33px;" class="form-control rounded-0 d-inline border border-secondary" type="date" value="<?php echo $dateToday; ?>">
                                        <label style="float:right;height:33px;line-height:33px;" class="mx-1">To:</label>

                                        <input id="date-range-from" style="float:right;width:152px;height:33px;" class="form-control rounded-0 d-inline border border-secondary" type="date" value="<?php echo $startingDate; ?>">
                                        <label style="float:right;height:33px;line-height:33px;" class="mx-1">From:</label>

                                        <button style="float:right;" class="btn btn-light btn-sm rounded-0 d-inline me-5" data-bs-toggle="modal" data-bs-target="#import-attendance-modal"><i class="fa-solid fa-upload"></i> Import Attendance</button>
                                        
                                    </div>

                                    <div class="mt-5" style="overflow:auto;width:100%;">
                                        <input id="search-input" style="float:right;border:solid 1px gray;" class="p-1 me-2" type="text" placeholder="Search here...">
                                    </div>

                                </div> 
                                <div class="card-body" style="height:430px;overflow:auto;">
                                    <table class="table" style="font-size:10pt;">
                                        <thead style="position:sticky;position:-webkit-sticky;top:-16px;background-color:white;">
                                            <tr>
                                                <th>Bio #</th>
                                                <th>Employee_name</th>
                                                <th>No_of_lates</th>
                                                <th>No_of_hours_late</th>
                                                <th>Absent</th>
                                                <th>Present</th>
                                                <th>Leave</th>
                                                <th>Holiday</th>
                                                <th>Invalid_Logs</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody id="attendance-list-tbody" style="background-color:white;">
                                            <?php
                                                //get current year and month
                                                date_default_timezone_set("Asia/Kuala_Lumpur");
                                                $currentYear = date("Y");
                                                $currentMonth = date("m");
                                                $currentDate = date("Y-m-d");

                                                //set the range of date from start to end
                                                $start = $currentYear."-".$currentMonth."-"."01";
                                                $end = $currentDate;

                                                //select all employee in the list
                                                $sql = "SELECT * FROM `tbl_employee` WHERE `is_active`='Active' AND `emp_code` != ''";
                                                $query = $conn->query($sql) or die($conn->error);

                                                while ($row = $query->fetch_assoc()) {
                                                
                                                    //get the bio number and employee name
                                                    $bioNum = $row['emp_code'];
                                                    $employeeName = $row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name'];

                                                    //get all the attendance of the employee within the range
                                                    $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In` BETWEEN '$start' AND '$end' ";
                                                    $query01 = $conn->query($sql) or die($conn->error);
                                                
                                                    //get the number of lates and watch incentives
                                                    $numberOfLates = 0;
                                                    $latesInSeconds = 0;
                                                    $watchIncentives = 0;
                                                
                                                    $range = $method->dateDifference($start, $end);
                                                    for ($i=0; $i <= $range; $i++) { 

                                                        //add 1 day
                                                        $tempDate=date_create($start);
                                                        date_add($tempDate,date_interval_create_from_date_string("$i days"));
                                                        $thisDate = date_format($tempDate,"Y-m-d");

                                                        //checking the date of the selected date
                                                        $day = date('D', strtotime($thisDate));

                                                        //check if this day is a working day
                                                        $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                                        $query_schedule = $conn->query($sql) or die($conn->error);

                                                        if($query_schedule->num_rows > 0){

                                                            $row_schedule = $query_schedule->fetch_assoc();
                                                            $schedule = explode(",",$row_schedule['Schedule']);

                                                            if(in_array($day, $schedule)){

                                                                //check if this day is a holiday
                                                                $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                                                $query_holiday = $conn->query($sql) or die($conn->error);

                                                                if($query_holiday->num_rows == 0){

                                                                    //check if this is a leave day
                                                                    $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Bio_Number`='$bioNum' AND `Date`='$thisDate'";
                                                                    $query_leave = $conn->query($sql) or die($conn->error);

                                                                    if($query_leave->num_rows == 0){

                                                                        $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate' ";
                                                                        $query01 = $conn->query($sql) or die($conn->error);
                                                                        if($query01->num_rows > 0){
                                                                            $row01 = $query01->fetch_assoc();
                                                                            $exactTimeIn = strtotime($timeIn);
                                                                            $employee_timeIn = strtotime($row01['Time_In']);
                                                                            if($employee_timeIn > $exactTimeIn){
                                                                                $numberOfLates++;
                                                                                $lateDifference = $employee_timeIn - strtotime($time);
                                                                                $latesInSeconds += $lateDifference;
                                                                            }

                                                                            //watch incentives validator
                                                                            if(strtotime($watchIncentivesTime) < $employee_timeIn){
                                                                                $watchIncentives++;
                                                                            }
                                                                        }

                                                                    }
                                                                    else{
                                                                        $row_leave = $query_leave->fetch_assoc();
                                                                        $leaveType = $row_leave['Leave_Type'];

                                                                        switch ($leaveType) {
                                                                            case 'Morning':
                                                                                    $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate' ";
                                                                                    $query_timelog = $conn->query($sql) or die($conn->error);
                                                                                    if($query_timelog->num_rows > 0){
                                                                                        $row_timelog = $query_timelog->fetch_assoc();
                                                                                        $exactTimeIn = strtotime("13:15:00");
                                                                                        $employee_timeIn = strtotime($row_timelog['Time_In']);
                                                                                        if($employee_timeIn > $exactTimeIn){
                                                                                            $numberOfLates++;
                                                                                            $lateDifference = $employee_timeIn - strtotime("13:00:00");
                                                                                            $latesInSeconds += $lateDifference;

                                                                                        }
                                                                                    }
                                                                                break;

                                                                            case 'Afternoon':
                                                                                $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate' ";
                                                                                $query_timelog  = $conn->query($sql) or die($conn->error);
                                                                                if($query_timelog->num_rows > 0){
                                                                                    $row_timelog = $query_timelog ->fetch_assoc();
                                                                                    $exactTimeIn = strtotime($timeIn);
                                                                                    $employee_timeIn = strtotime($row_timelog['Time_In']);
                                                                                    if($employee_timeIn > $exactTimeIn){
                                                                                        $numberOfLates++;
                                                                                        $lateDifference = $employee_timeIn - strtotime($time);
                                                                                        $latesInSeconds += $lateDifference;
                                                                                    }
                                                                                }
                                                                                break;
                                                                        }

                                                                    }

                                                                }

                                                                
                                                            }

                                                        }
                                                        
                                                    }

                                                    // Multiply lates by 2
                                                    $latesInSeconds = $latesInSeconds * 2;
                                                
                                                    //get the number of hours late
                                                    $numberOfHoursLate = 0;
                                                    if($latesInSeconds > 0){
                                                    
                                                        $hours = 0;
                                                        $minutes = 0;
                                                    
                                                        if($latesInSeconds >= 3600){
                                                            $hours = ($latesInSeconds / 60) / 60;
                                                            $hours = (int)$hours;
                                                        }
                                                        if($latesInSeconds >= 60){
                                                            $minutes = ($latesInSeconds / 60) % 60;
                                                        }

                                                        $seconds = $latesInSeconds % 60;

                                                        $output = "";
                                                    
                                                        if($hours == 1){
                                                            $output .= $hours." hour ";
                                                        }
                                                        elseif($hours > 1){
                                                            $output .= $hours." hours ";
                                                        }
                                                        if($minutes == 1){
                                                            $output .= $minutes." minute ";
                                                        }
                                                        elseif($minutes > 1){
                                                            $output .= $minutes." minutes ";
                                                        }
                                                        if($seconds == 1){
                                                            $output .= $seconds." second ";
                                                        }
                                                        elseif($seconds > 1){
                                                            $output .= $seconds." seconds ";
                                                        }
                                                    
                                                        $numberOfHoursLate = $output;
                                                    }
                                                
                                                
                                                    //get the number of present, absent, leave, invalid Logs and holiday
                                                    $present = 0;
                                                    $absent = 0;
                                                    $holiday = 0;
                                                    $leave = 0;
                                                    $invalidLogs = 0;
                                                    $range = $method->dateDifference($start, $end);
                                                    for ($i=0; $i <= $range; $i++) { 

                                                        $tempDate=date_create($start);
                                                        date_add($tempDate,date_interval_create_from_date_string("$i days"));
                                                        $thisDate = date_format($tempDate,"Y-m-d");
                                                        $day = date('D', strtotime($thisDate));
                                                    
                                                        $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                                        $query_schedule = $conn->query($sql) or die($conn->error);

                                                        if($query_schedule->num_rows > 0){

                                                            $row_schedule = $query_schedule->fetch_assoc();
                                                            $schedule = explode(",",$row_schedule['Schedule']);

                                                            $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate'";
                                                            $query_timelog = $conn->query($sql) or die($conn->error);
                                                        
                                                            $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                                            $query_holiday = $conn->query($sql) or die($conn->error);
                                                        
                                                            $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                                            $query_leave = $conn->query($sql) or die($conn->error);

                                                            $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                                                            $query_outSchool = $conn->query($sql) or die($conn->error);

                                                            if(in_array($day, $schedule) && $query_holiday->num_rows > 0){
                                                                if($thisDate <= $end){
                                                                    $holiday++;
                                                                }
                                                            }
                                                            elseif(in_array($day, $schedule) && $query_leave->num_rows > 0){
                                                                if($thisDate <= $end){
                                                                    $row_leave = $query_leave->fetch_assoc();
                                                                    $leaveType = $row_leave['Leave_Type'];
                                                                    if($leaveType == "Whole_Day"){
                                                                        $leave++;
                                                                    }
                                                                    elseif($leaveType == "Morning"){
                                                                        $leave += 0.5;
                                                                        if($query_timelog->num_rows > 0){
                                                                            $row_timeLog = $query_timelog->fetch_assoc();
                                                                            $employeeTimeOut = $row_timeLog['Time_Out'];
                                                                            $employeeDateOut = $row_timeLog['Date_Out'];
                                                                            if($employeeDateOut == "0000-00-00" || $employeeTimeOut == "00:00:00" || strtotime($employeeTimeOut) < strtotime($timeOut)){
                                                                                $invalidLogs++;
                                                                            }
                                                                            else{
                                                                                $present += 0.5;
                                                                            }
                                                                        }
                                                                        else{
                                                                            $absent += 0.5;
                                                                        }
                                                                        
                                                                    }
                                                                    elseif($leaveType == "Afternoon"){
                                                                        $leave += 0.5;
                                                                        if($query_timelog->num_rows > 0){
                                                                            $row_timeLog = $query_timelog->fetch_assoc();
                                                                            $employeeTimeOut = $row_timeLog['Time_Out'];
                                                                            $employeeDateOut = $row_timeLog['Date_Out'];
                                                                            if($employeeDateOut == "0000-00-00" || $employeeTimeOut == "00:00:00" || strtotime($employeeTimeOut) < strtotime("11:30:00")){
                                                                                $invalidLogs++;
                                                                            }
                                                                            else{
                                                                                $present += 0.5;
                                                                            }
                                                                        }
                                                                        else{
                                                                            $absent += 0.5;
                                                                        }
                                                                    }
                                                                }
                                                            }
                                                            elseif(in_array($day, $schedule) && $query_timelog->num_rows > 0){
                                                                $row_timeLog = $query_timelog->fetch_assoc();
                                                                $employeeTimeOut = $row_timeLog['Time_Out'];
                                                                $employeeDateOut = $row_timeLog['Date_Out'];
                                                                if($employeeDateOut == "0000-00-00" || $employeeTimeOut == "00:00:00" || strtotime($employeeTimeOut) < strtotime($timeOut)){
                                                                    $invalidLogs++;
                                                                }
                                                                else{
                                                                    $present++;
                                                                }
                                                            }
                                                            elseif(in_array($day, $schedule) && $query_outSchool->num_rows > 0){
                                                                $present++;
                                                            }
                                                            elseif(in_array($day, $schedule) && $query_timelog->num_rows == 0){
                                                                $absent++;
                                                            }
                                                        
                                                        }
                                                    
                                                    }
                                                
                                                    //check watch incentives
                                                    $status = "";
                                                    if($numberOfLates == 0 && $absent == 0 && $invalidLogs == 0 && $watchIncentives == 0){
                                                        $status = "Watch Incentives";
                                                    }

                                                    //check if no schedule yet
                                                    $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                                                    $query_schedule = $conn->query($sql) or die($conn->error);
                                                    if($query_schedule->num_rows == 0){
                                                        $status = "No Schedule";
                                                        $numberOfLates = 0;
                                                        $numberOfHoursLate = 0;
                                                        $leave = 0;
                                                        $holiday = 0;
                                                    }

                                                    //check the status result
                                                    if($status == "Watch Incentives"){
                                                        $statusResult = "<span class='text-success'>".$status."</span>";
                                                    }else{
                                                        $statusResult = "<span>".$status."</span>";
                                                    }
                                                
                                            ?>

                                                <tr>
                                                    <td><?php echo $bioNum; ?></td>
                                                    <td><?php echo $employeeName; ?></td>
                                                    <td><?php echo $numberOfLates; ?></td>
                                                    <td><?php echo $numberOfHoursLate; ?></td>
                                                    <td><?php echo $absent; ?></td>
                                                    <td><?php echo $present; ?></td>
                                                    <td><?php echo $leave; ?></td>
                                                    <td><?php echo $holiday; ?></td>
                                                    <td><?php echo $invalidLogs; ?></td>
                                                    <td><?php echo $statusResult; ?></td>
                                                </tr>

                                            <?php
                                                }
                                            ?>
                                        </tbody>


                                    </table>
                                </div>
                            </div>

                        </div>

                        <!-- Modal  -->
                        <div class="row">
                            <?php require_once("./modal/employee-attendance-modal.php"); ?>
                        </div>

                    </div>
                </main>
            </div>
        </div>


        <!-- Javascript -->
        <script src="./bootstrap/js/datatables-simple-demo.js"></script>
        <script src="./bootstrap/js/simple-datatables@latest.js"></script>
        <script src="bootstrap/js/bootstrap.min.js"></script>
        <script src="js/scripts.js"></script>
        <script src="./js/employee-attendance.js"></script>
    </body>
</html>
