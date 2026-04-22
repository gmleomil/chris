<?php
    header("Content-Type: application/json");

    if(isset($_GET['key']) && isset($_GET['semesterId']) && isset($_GET['examPeriodId']) && isset($_GET['studentId'])){
       
        $key = $_GET['key'];
        $semesterId = $_GET['semesterId'];
        $examPeriodId = $_GET['examPeriodId'];
        $studentId = $_GET['studentId'];

        if($_GET['key'] == "67a30f408becc" ){

            

            $sql = "SELECT * FROM tbl_permit WHERE period_id = '$semesterId' AND div_id = '$examPeriodId' AND student_id = 'studentId'";
            $querydiv = $conn->query($sqlv);
            $row = $query->fetch_assoc();

        

            $result = ""; // sample 1 or 0

            if($result){
                echo json_encode(["Result" => 1]);
            }
            else{
                echo json_encode(["Result" => 0]);
            }
        }

    }
?>