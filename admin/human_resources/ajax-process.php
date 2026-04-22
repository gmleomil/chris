<?php
    require_once('methods.php');
    $method = new Methods('../includes/conn.php');
    if(!isset($_POST['action'])){
        header("Location:404.php");
    }
    $action = $_POST['action'];

    switch ($action) {
        case 'getEmployeeName':
            echo $method->getEmployeeName();
            break;
        case 'getEmployeeSchedule':
            echo $method->getEmployeeSchedule();
            break;
        case 'deleteEmployeeSchedule':
            echo $method->deleteEmployeeSchedule();
            break;
        case 'getHoliday':
            echo $method->getHoliday();
            break;
        case 'deleteHoliday':
            echo $method->deleteHoliday();
            break;
        case 'getLeaveSchedule':
            echo $method->getLeaveSchedule();
            break;
        case 'deleteLeaveSchedule':
            echo $method->deleteLeaveSchedule();
            break;
        case 'getAttendanceListWithRange':
            echo $method->getAttendanceListWithRange();
            break;
        case 'getAttendanceListWithKeyword':
            echo $method->getAttendanceListWithKeyword();
            break;
        case 'getTimeIn_TimeOutSchedule':
            echo $method->getTimeIn_TimeOutSchedule();
            break;
        case 'getTimeLogToReset':
            echo $method->getTimeLogToReset();
            break;
        case 'resetTimeLog':
            echo $method->resetTimeLog();
            break;
        case 'getRecordOutSchoolDuty':
            echo $method->getRecordOutSchoolDuty();
            break;
        case 'deleteRecordOutSchoolDuty':
            echo $method->deleteRecordOutSchoolDuty();
            break;
        case 'getWatchIncentivesTimeInSchedule':
            echo $method->getWatchIncentivesTimeInSchedule();
            break;
    }
    
?>