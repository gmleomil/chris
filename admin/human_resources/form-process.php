<?php
    require_once('../includes/conn.php');
    require_once('./methods.php');
    $method = new Methods("../includes/conn.php");

    if(isset($_POST['import-time-log'])){

        $fileName = $_FILES['file']['tmp_name'];

        date_default_timezone_set("Asia/Kuala_Lumpur");
        $currentDate = date("Y-m-d");

        if($_FILES['file']['size'] > 0){

            try {
                $file = fopen($fileName, 'r');

                $rowCounter = 0;

                while ( ($column = fgetcsv($file, 1000, ',')) !== FALSE) {
                    if($rowCounter > 0){
                        $bioNumber = $column[0];
                        $date = date("Y-m-d", strtotime($column[1]));
                        $time = date("H:i:s", strtotime($column[1]));

                        $sql = "SELECT * FROM `employee_timelogs_tbl` WHERE `Bio_Number`='$bioNumber' AND `Date_In`='$date'";
                        $query = $conn->query($sql) or die($conn->error);

                        if($query->num_rows > 0){
                            $sql = "UPDATE `employee_timelogs_tbl` SET `Date_Out`='$date',`Time_Out`='$time' WHERE `Bio_Number`='$bioNumber' AND `Date_In`='$date'";
                            $query = $conn->query($sql) or die($conn->error);
                        }
                        else{
                            $sql = "INSERT INTO `employee_timelogs_tbl`(`Bio_Number`, `Date_In`, `Time_In`, `Date_Entered`) VALUES ('$bioNumber','$date','$time','$currentDate')";
                            $query = $conn->query($sql) or die($conn->error);
                        }
                    }
                    else{
                        $rowCounter++;
                    }
                }

                session_start();
                $_SESSION['Message-Alert'] = array("Success!", "Successfully Imported", "success");
                header("Location:".$_SERVER['HTTP_REFERER']);
                exit;

            } catch (Exception $e) {
                session_start();
                $_SESSION['Message-Alert'] = array("Sorry!", $e->getMessage(), "error");
                header("Location:".$_SERVER['HTTP_REFERER']);
                exit;
            }

        }

    }
    elseif (isset($_POST['update-time-in-watch-incentives'])) {
        $id = $_POST['id'];
        $timeIn = $_POST['time-in'];

        try {
            $sql = "UPDATE `timelog_setup_tbl` SET `Watch_Incentives_Time_In`='$timeIn' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['addRecord-outSchoolDuty'])) {
        $bioNumber = $_POST['bio-number'];
        $date = $_POST['date'];
        $remarks = $_POST['remarks'];
        try {
            $sql = "INSERT INTO `out_school_duty_tbl`(`Bio_Number`, `Date`, `Remarks`) VALUES ('$bioNumber','$date','$remarks')";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Added", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        }
    }
    elseif (isset($_POST['updateRecord-outSchoolDuty'])) {
        $id = $_POST['id'];
        $bioNumber = $_POST['bio-number'];
        $date = $_POST['date'];
        $remarks = $_POST['remarks'];
        try {
            $sql = "UPDATE `out_school_duty_tbl` SET `Bio_Number`='$bioNumber',`Date`='$date',`Remarks`='$remarks' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['update-user-account'])) {
        session_start();
        $userId = $_SESSION['user-Id'];
        $firstName = $_POST['firstname'];
        $lastName = $_POST['lastname'];
        $username = $_POST['username'];
        $password = $method->encryptthis($_POST['password']);
        $userType = $_POST['userType'];

        try {
            $sql = "UPDATE `hr_user_tbl` SET `First_Name`='$firstName',`Last_Name`='$lastName',`Username`='$username',`Password`='$password',`User_Type`='$userType' WHERE `Id`='$userId'";
            $query = $conn->query($sql) or die($conn->error);
            echo "<script>alert('Your account has been updated successfully!'); window.location.href='logout.php';</script>";
        } catch (\Throwable $th) {
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['login'])) {
        $username_input = $_POST['username'];
        $password_input = $_POST['password'];

        $sql = "SELECT * FROM `hr_user_tbl`";
        $query = $conn->query($sql) or die($conn->error);

        $loginApproved = false;
        while ($row = $query->fetch_assoc()) {
            echo $username = $row['Username'];
            echo $password = $method->decryptthis($row['Password']);
            if($username_input == $username && $password_input == $password){
                session_start();
                foreach ($row as $key => $value) {
                    $_SESSION['user-'.$key] = $value;
                }
                $_SESSION['user-login-approved'] = $row['Password'];
                $loginApproved = true;
            }
        }

        if($loginApproved == true){
            header("Location:index.php");
            exit;
        }
        else{
            session_start();
            $_SESSION['login-error'] = true;
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        }
    }
    elseif (isset($_POST['update-time-in'])) {
        $id = $_POST['id'];
        $timeIn = $_POST['time-in'];

        try {
            $sql = "UPDATE `timelog_setup_tbl` SET `Time_In`='$timeIn' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['update-time-out'])) {
        $id = $_POST['id'];
        $timeOut = $_POST['time-out'];

        try {
            $sql = "UPDATE `timelog_setup_tbl` SET `Time_Out`='$timeOut' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['update-leave-schedule'])){
        $id = $_POST['id'];
        $bioNumber = $_POST['bio-number'];
        $date = $_POST['date'];
        $reason = $_POST['reason'];
        $leaveType = $_POST['leaveType'];
        try {
            $sql = "UPDATE `employee_leave_tbl` SET `Bio_Number`='$bioNumber',`Date`='$date',`Reason`='$reason',`Leave_Type`='$leaveType' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['add-leave-schedule'])) {
        $bioNumber = $_POST['bio-number'];
        $date = $_POST['date'];
        $reason = $_POST['reason'];
        $leaveType = $_POST['leaveType'];
        try {
            $sql = "INSERT INTO `employee_leave_tbl`(`Bio_Number`, `Date`, `Reason`, `Leave_Type`) VALUES ('$bioNumber','$date','$reason','$leaveType')";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Added", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['update-holiday'])) {
        $id = $_POST['id'];
        $date = $_POST['date'];
        $holiday = $_POST['holiday'];
        try {
            $sql = "UPDATE `holiday_tbl` SET `Date`='$date',`Holiday`='$holiday' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['add-holiday'])) {
        $date = $_POST['date'];
        $holiday = $_POST['holiday'];
        try {
            $sql = "INSERT INTO `holiday_tbl`(`Date`, `Holiday`) VALUES ('$date','$holiday')";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Added", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['add-employee-schedule'])) {
        $bioNumber = $_POST['bio-number'];
        $schedules = $_POST['schedules'];
        $employeeId = $_POST['employee-id'];

        try {
            $sql = "INSERT INTO `employee_date_schedule_tbl`(`Bio_Number`, `Employee_Id`, `Schedule`) VALUES ('$bioNumber','$employeeId','$schedules')";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Added", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $th->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    elseif (isset($_POST['update-employee-schedule'])) {
        $id = $_POST['id'];
        $bioNumber = $_POST['bio-number'];
        $schedules = $_POST['schedules'];
        $employeeId = $_POST['employee-id'];
        try {
            $sql = "UPDATE `employee_date_schedule_tbl` SET `Bio_Number`='$bioNumber',`Employee_Id`='$employeeId',`Schedule`='$schedules' WHERE `Id`='$id'";
            $query = $conn->query($sql) or die($conn->error);
            session_start();
            $_SESSION['Message-Alert'] = array("Success!", "Successfully Updated", "success");
            header("Location:".$_SERVER['HTTP_REFERER']);
            exit;
        } catch (\Throwable $th) {
            session_start();
            $_SESSION['Message-Alert'] = array("Sorry!", $e->getMessage(), "error");
            header("Location:".$_SERVER['HTTP_REFERER']);
        }
    }
    else{
        header("Location:404.php");
        exit;
    }


?>