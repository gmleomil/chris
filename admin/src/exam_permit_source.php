<?php
    header("Content-Type: application/json");
    
	$conn = new mysqli('localhost', 'u924083808_cronasia', 'ruYM+Ngk!7I', 'u924083808_cronasiasoa');

	if ($conn->connect_error) {
	    die("Connection failed: " . $conn->connect_error);
	}

    

    if(isset($_GET['key']) && isset($_GET['semesterId']) && isset($_GET['examPeriodId']) && isset($_GET['studentId'])){
       
        $key = $_GET['key'];
        $semesterId = $_GET['semesterId'];
        $examPeriodId = $_GET['examPeriodId'];
        $studentId = $_GET['studentId'];

        if($_GET['key'] == "67a30f408becc" ){      
                 
            $sql = "SELECT COUNT(*) AS `resultCount` FROM `tbl_permit` WHERE `period_id` = '$semesterId' AND `div_id` = '$examPeriodId' AND `student_id` = '$studentId'";
            $query = $conn->query($sql);
            
            $row = $query->fetch_assoc();
            $result = $row['resultCount']; // sample 1 or 0

            if($result){
                echo json_encode(["Result" => 1]);
            }
            else{
                echo json_encode(["Result" => 0]);
            }
        }

    }
?>