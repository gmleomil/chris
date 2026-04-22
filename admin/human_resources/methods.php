<?php
    class Methods{

        var $connect;

        public function __construct($path){
            if(empty($path)){
                require('../includes/conn.php');
                $this->connect = $conn;
            }
            else{
                require($path);
                $this->connect = $conn;
            }
        }

        function getWatchIncentivesTimeInSchedule(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id` = '$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode($row);
        }

        function deleteRecordOutSchoolDuty(){
            try {
                $id = $_POST['id'];
                $sql = "DELETE FROM `out_school_duty_tbl` WHERE `Id`='$id'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                return "Deleted";
            } catch (\Throwable $th) {
                return $th->getMessage();
            }
        }

        function getRecordOutSchoolDuty(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Id`='$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode($row);
        }

        function resetTimeLog(){
            try {
                $date = $_POST['date'];
                $sql = "DELETE FROM employee_timelogs_tbl WHERE `Date_Entered`='$date'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                return "Deleted";
            } catch (\Throwable $th) {
                return $th->getMessage();
            }
        }

        function getTimeLogToReset(){
            $date = $_POST['date'];
            $sql = "SELECT * FROM `employee_timelogs_tbl` INNER JOIN `tbl_employee` ON `tbl_employee`.`emp_code`=`employee_timelogs_tbl`.`Bio_Number` WHERE `Date_Entered` = '$date'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $total = $query->num_rows;
            
            $output = "";
            while ($row = $query->fetch_assoc()) {
                $output .= "
                    <tr>
                        <td>".$row['Bio_Number']."</td>
                        <td>".$row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name']."</td>
                        <td>".$row['Date_In']." ".$row['Time_In']."</td>
                        <td>".$row['Date_Out']." ".$row['Time_Out']."</td>

                    </tr>
                ";
            }

            if($total > 0){
                return json_encode(array($output,$total));
            }
            else{
                $output .= "<tr> <td class='text-center p-3' colspan='4'>No data entry found.</td> </tr>";
                return json_encode(array($output,$total));
            }

        }

        function getTimeIn_TimeOutSchedule(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id` = '$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode($row);
        }

        function getAttendanceListWithKeyword(){

                //get Time In Schedule
                $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id`='1'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                $row = $query->fetch_assoc();

                $time = $row['Time_In'];
                $time2 = "00:15:00";
                $secs = strtotime($time2)-strtotime("00:00:00");
                $timeIn = date("H:i:s",strtotime($time)+$secs);
                $timeOut = $row['Time_Out'];

                $time3 = $row['Watch_Incentives_Time_In'];
                $time4 = "00:15:00";
                $secs = strtotime($time4)-strtotime("00:00:00");
                $watchIncentivesTime = date("H:i:s",strtotime($time3)+$secs);

                //set the range of date from start to end
                $start = $_POST['from'];
                $end = $_POST['to'];
                $keyword = $_POST['keyword'];

                //select all employee in the list
                $sql = "SELECT * FROM `tbl_employee` WHERE `is_active`='Active' AND `emp_code` != '' AND `emp_first_name` LIKE '%$keyword%' || `is_active`='Active' AND `emp_code` != '' AND `emp_middle_name` LIKE '%$keyword%' || `is_active`='Active' AND `emp_code` != '' AND `emp_last_name` LIKE '%$keyword%' || `is_active`='Active' AND `emp_code` != '' AND `emp_code` = '$keyword'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                $totalRows = $query->num_rows;

                $generalOutput = "";
                while ($row = $query->fetch_assoc()) {
                    //get the bio number and employee name
                    $bioNum = $row['emp_code'];
                    $employeeName = $row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name'];

                    //get all the attendance of the employee within the range
                    $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In` BETWEEN '$start' AND '$end' ";
                    $query01 = $this->connect->query($sql) or die($this->connect->error);
                
                    //get the number of lates and watch incentives
                    $numberOfLates = 0;
                    $latesInSeconds = 0;
                    $watchIncentives = 0;
                
                    $range = $this->dateDifference($start, $end);
                    for ($i=0; $i <= $range; $i++) { 

                        //add 1 day
                        $tempDate=date_create($start);
                        date_add($tempDate,date_interval_create_from_date_string("$i days"));
                        $thisDate = date_format($tempDate,"Y-m-d");

                        //checking the date of the selected date
                        $day = date('D', strtotime($thisDate));

                        //check if this day is a working day
                        $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                        $query_schedule = $this->connect->query($sql) or die($this->connect->error);

                        if($query_schedule->num_rows > 0){

                            $row_schedule = $query_schedule->fetch_assoc();
                            $schedule = explode(",",$row_schedule['Schedule']);

                            if(in_array($day, $schedule) && $day != "Sun"){

                                //check if this day is a holiday
                                $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                                $query_holiday = $this->connect->query($sql) or die($this->connect->error);

                                if($query_holiday->num_rows == 0){

                                    //check if this is a leave day
                                    $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Bio_Number`='$bioNum' AND `Date`='$thisDate'";
                                    $query_leave = $this->connect->query($sql) or die($this->connect->error);

                                    if($query_leave->num_rows == 0){

                                        $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate' ";
                                        $query01 = $this->connect->query($sql) or die($this->connect->error);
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
                                                    $query_timelog = $this->connect->query($sql) or die($this->connect->error);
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
                                                $query_timelog  = $this->connect->query($sql) or die($this->connect->error);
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
                    $range = $this->dateDifference($start, $end);
                    for ($i=0; $i <= $range; $i++) { 

                        $tempDate=date_create($start);
                        date_add($tempDate,date_interval_create_from_date_string("$i days"));
                        $thisDate = date_format($tempDate,"Y-m-d");
                        $day = date('D', strtotime($thisDate));
                    
                        $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                        $query_schedule = $this->connect->query($sql) or die($this->connect->error);

                        if($query_schedule->num_rows > 0){

                            $row_schedule = $query_schedule->fetch_assoc();
                            $schedule = explode(",",$row_schedule['Schedule']);

                            $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate'";
                            $query_timelog = $this->connect->query($sql) or die($this->connect->error);
                        
                            $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                            $query_holiday = $this->connect->query($sql) or die($this->connect->error);
                        
                            $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                            $query_leave = $this->connect->query($sql) or die($this->connect->error);

                            $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                            $query_outSchool = $this->connect->query($sql) or die($this->connect->error);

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
                                                if($day != "Sun"){
                                                    $invalidLogs++;
                                                }
                                                else{
                                                    $present += 0.5;
                                                }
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
                                                if($day != "Sun"){
                                                    $invalidLogs++;
                                                }
                                                else{
                                                    $present += 0.5;
                                                }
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
                                    if($day != "Sun"){
                                        $invalidLogs++;
                                    }
                                    else{
                                        $present++;
                                    }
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
                    $query_schedule = $this->connect->query($sql) or die($this->connect->error);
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

                    $generalOutput.= "
                                <tr>
                                    <td>$bioNum</td>
                                    <td>$employeeName</td>
                                    <td>$numberOfLates</td>
                                    <td>$numberOfHoursLate</td>
                                    <td>$absent</td>
                                    <td>$present</td>
                                    <td>$leave</td>
                                    <td>$holiday</td>
                                    <td>$invalidLogs</td>
                                    <td>$statusResult</td>
                                </tr>
                            ";

                }

                if($totalRows > 0){
                    return $generalOutput;
                }
                else{
                    return "<td class='text-center p-3' style='font-size:12pt;' colspan='10'>No data found.</td>";
                }
        }

        function getAttendanceListWithRange(){

            //get time in schedule
            $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id`='1'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();

            $time = $row['Time_In'];
            $time2 = "00:15:00";
            $secs = strtotime($time2)-strtotime("00:00:00");
            $timeIn = date("H:i:s",strtotime($time)+$secs);
            $timeOut = $row['Time_Out'];

            $time3 = $row['Watch_Incentives_Time_In'];
            $time4 = "00:15:00";
            $secs = strtotime($time4)-strtotime("00:00:00");
            $watchIncentivesTime = date("H:i:s",strtotime($time3)+$secs);

            //set the range of date from start to end
            $start = $_POST['from'];
            $end = $_POST['to'];

            //select all employee in the list
            $sql = "SELECT * FROM `tbl_employee` WHERE `is_active`='Active' AND `emp_code` != ''";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $totalRows = $query->num_rows;

            $generalOutput = "";
            while ($row = $query->fetch_assoc()) {
                //get the bio number and employee name
                $bioNum = $row['emp_code'];
                $employeeName = $row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name'];

                //get all the attendance of the employee within the range
                $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In` BETWEEN '$start' AND '$end' ";
                $query01 = $this->connect->query($sql) or die($this->connect->error);
            
                //get the number of lates and watch incentives
                $numberOfLates = 0;
                $latesInSeconds = 0;
                $watchIncentives = 0;
            
                $range = $this->dateDifference($start, $end);
                for ($i=0; $i <= $range; $i++) { 

                    //add 1 day
                    $tempDate=date_create($start);
                    date_add($tempDate,date_interval_create_from_date_string("$i days"));
                    $thisDate = date_format($tempDate,"Y-m-d");

                    //checking the date of the selected date
                    $day = date('D', strtotime($thisDate));

                    //check if this day is a working day
                    $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                    $query_schedule = $this->connect->query($sql) or die($this->connect->error);

                    if($query_schedule->num_rows > 0){

                        $row_schedule = $query_schedule->fetch_assoc();
                        $schedule = explode(",",$row_schedule['Schedule']);

                        if(in_array($day, $schedule) && $day != "Sun"){

                            //check if this day is a holiday
                            $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                            $query_holiday = $this->connect->query($sql) or die($this->connect->error);

                            if($query_holiday->num_rows == 0){

                                //check if this is a leave day
                                $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Bio_Number`='$bioNum' AND `Date`='$thisDate'";
                                $query_leave = $this->connect->query($sql) or die($this->connect->error);

                                if($query_leave->num_rows == 0){

                                    $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate' ";
                                    $query01 = $this->connect->query($sql) or die($this->connect->error);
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
                                                $query_timelog = $this->connect->query($sql) or die($this->connect->error);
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
                                            $query_timelog  = $this->connect->query($sql) or die($this->connect->error);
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
                $range = $this->dateDifference($start, $end);
                for ($i=0; $i <= $range; $i++) { 

                    $tempDate=date_create($start);
                    date_add($tempDate,date_interval_create_from_date_string("$i days"));
                    $thisDate = date_format($tempDate,"Y-m-d");
                    $day = date('D', strtotime($thisDate));
                
                    $sql = "SELECT `Schedule` FROM `employee_date_schedule_tbl` WHERE `Bio_Number`='$bioNum'";
                    $query_schedule = $this->connect->query($sql) or die($this->connect->error);

                    if($query_schedule->num_rows > 0){

                        $row_schedule = $query_schedule->fetch_assoc();
                        $schedule = explode(",",$row_schedule['Schedule']);

                        $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNum' AND `Date_In`='$thisDate'";
                        $query_timelog = $this->connect->query($sql) or die($this->connect->error);
                    
                        $sql = "SELECT * FROM `holiday_tbl` WHERE `Date`='$thisDate'";
                        $query_holiday = $this->connect->query($sql) or die($this->connect->error);
                    
                        $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                        $query_leave = $this->connect->query($sql) or die($this->connect->error);

                        $sql = "SELECT * FROM `out_school_duty_tbl` WHERE `Date`='$thisDate' AND `Bio_Number`='$bioNum'";
                        $query_outSchool = $this->connect->query($sql) or die($this->connect->error);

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
                                            if($day != "Sun"){
                                                $invalidLogs++;
                                            }
                                            else{
                                                $present += 0.5;
                                            }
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
                                            if($day != "Sun"){
                                                $invalidLogs++;
                                            }
                                            else{
                                                $present += 0.5;
                                            }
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
                                if($day != "Sun"){
                                    $invalidLogs++;
                                }
                                else{
                                    $present++;
                                }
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
                $query_schedule = $this->connect->query($sql) or die($this->connect->error);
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


                $generalOutput.="
                            <tr>
                                <td>$bioNum</td>
                                <td>$employeeName</td>
                                <td>$numberOfLates</td>
                                <td>$numberOfHoursLate</td>
                                <td>$absent</td>
                                <td>$present</td>
                                <td>$leave</td>
                                <td>$holiday</td>
                                <td>$invalidLogs</td>
                                <td>$statusResult</td>
                            </tr>
                        ";
            }

            if($totalRows > 0){
                return $generalOutput;
            }
            else{
                return "<td class='text-center p-3' style='font-size:12pt;' colspan='10'>No data found.</td>";
            }

        }

        function deleteLeaveSchedule(){
            $id = $_POST['id'];
            try {
                $sql = "DELETE FROM `employee_leave_tbl` WHERE `Id`='$id'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                return "Deleted";
            } catch (\Throwable $th) {
                return $th->getMessage();
            }
        }

        function getLeaveSchedule(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `employee_leave_tbl` WHERE `Id` = '$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode($row);
        }

        function deleteHoliday(){
            $id = $_POST['id'];
            try {
                $sql = "DELETE FROM `holiday_tbl` WHERE `Id`='$id'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                return "Deleted";
            } catch (\Throwable $th) {
                return $th->getMessage();
            }
        }

        function getHoliday(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `holiday_tbl` WHERE `Id` = '$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode($row);
        }

        function getEmployeeName(){
            $bioNumber = $_POST['bioNumber'];
            $sql = "SELECT * FROM `tbl_employee` WHERE `emp_code` = '$bioNumber'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $total = $query->num_rows;
            if($total){
                $row = $query->fetch_assoc();
                return json_encode(array($row['emp_first_name'], $row['emp_middle_name'], $row['emp_last_name'], $row['emp_id']));
            }
            else{
                return "No data!";
            }
        }
        function getEmployeeSchedule(){
            $id = $_POST['id'];
            $sql = "SELECT * FROM `employee_date_schedule_tbl` INNER JOIN `tbl_employee` ON `tbl_employee`.`emp_id`=`employee_date_schedule_tbl`.`Employee_Id` WHERE `employee_date_schedule_tbl`.`Id` = '$id'";
            $query = $this->connect->query($sql) or die($this->connect->error);
            $row = $query->fetch_assoc();
            return json_encode(array($row['emp_first_name'], $row['emp_middle_name'], $row['emp_last_name'], $row['emp_id'], $row['Bio_Number'], $row['Schedule'], $row['Id']));
        }
        function deleteEmployeeSchedule(){
            $id = $_POST['id'];
            try {
                $sql = "DELETE FROM `employee_date_schedule_tbl` WHERE `Id`='$id'";
                $query = $this->connect->query($sql) or die($this->connect->error);
                return "Deleted";
            } catch (\Throwable $th) {
                return $th->getMessage();
            }
        }

        function format_interval(DateInterval $interval) {
            $result = "";
            if ($interval->y) { $result .= $interval->format("%y years "); }
            if ($interval->m) { $result .= $interval->format("%m months "); }
            if ($interval->d) { $result .= $interval->format("%d days "); }
            if ($interval->h) { $result .= $interval->format("%h hours "); }
            if ($interval->i) { $result .= $interval->format("%i minutes "); }
            if ($interval->s) { $result .= $interval->format("%s seconds "); }
            return $result;
        }

        function dateDifference($from, $to) {
            $difference = (new DateTime($to))->diff(new DateTime($from))->days;
            return $difference;
        }

        function decryptthis($data) {
            $key = "hgayueihryl3422akjdhgfybcnzjmsk938764Ghseski";
    
            $encryption_key = base64_decode($key);
    
            list($encrypted_data, $iv) = array_pad(explode("::", base64_decode(base64_decode($data)), 2),2,null);
    
            return openssl_decrypt($encrypted_data, "aes-256-cbc", $encryption_key, 0, $iv);
    
        }

        function encryptthis($data) {
            $key = "hgayueihryl3422akjdhgfybcnzjmsk938764Ghseski";
    
            $encryption_key = base64_decode($key);
    
            $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length("aes-256-cbc"));
    
            $encrypted = openssl_encrypt($data, "aes-256-cbc", $encryption_key, 0, $iv);
    
            // return base64_encode($encrypted . "::" . $iv);
            return base64_encode(base64_encode($encrypted . "::" . $iv));
    
        }
        
    }
?>