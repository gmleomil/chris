<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('index.php');
  }


  $periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $periodid = $periodrow['period_id'];
  $timer_value = 0;
  $did = $_GET['id'];
  $cid = $_GET['cid'];
  $stuid = $student['s_id_no'];
  $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
  $query = $conn->query($sql);
  $student = $query->fetch_assoc();

  $sqle = "SELECT (class_schedule_id) As 'ClassSchedule_ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', CONCAT(e.emp_first_name,' ',e.emp_last_name) as 'Instructor', exam_link, exam_link2, exam_link3, exam_link4 from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_employee e where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.csemp_id = e.emp_id and class_schedule_id = '$cid'";
  $querye = $conn->query($sqle);
  $rowe = $querye->fetch_assoc();

    // Timer value not set in session, retrieve it from the database
    $sqltimer = "SELECT timer FROM tbl_student_timer WHERE class_id = '$cid' AND student_id = '$stuid' AND div_id = '$did'"; // Assuming timer value is stored in a table named timer_table
    $resulttimer = $conn->query($sqltimer);

    if ($resulttimer->num_rows > 0) {
        // Timer value found in the database
        $rowtimer = $resulttimer->fetch_assoc();
        $timer_value = $rowtimer['timer'];

        if (!isset($_SESSION['timer_set'])) {
          $_SESSION['timer_set'] = true;
          echo "<script>localStorage.setItem('timer', $timer_value);</script>";
        }
    } else {
        // No timer value found in the database, initialize timer to a default value
        $timer_value = 3600; // 1 hour (in seconds)
}

$conn->close();
?>
<?php include 'includes/header.php'; ?>
<body>
<style>
  body, html {
    margin: 0;
    padding: 0;
    height: 100%;
  }

  #container {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
  }

  #timerDisplay {
    font-size: 24px;
    text-align: center;
    margin-top: 20px;
  }

  #googleFormContainer {
    width: 100%;
    height: calc(100% - 80px); /* Adjust for timer display and button */
    position: relative;
  }

  #googleForm {
    width: 100%;
    height: 100%;
    border: 2px solid #000;
  }

  #notification {
    display: none;
    text-align: center;
    font-size: 18px;
    color: red;
  }
  
  #backButton {
    position: absolute;
    top: 10px;
    left: 10px;
    font-size: 16px;
    background-color: #007bff;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
}

#backButton:hover {
    background-color: #0056b3;
}
   iframe{
            width: 700px;
            height: 100%;
        }

        @media screen and (max-width: 570px) {
            iframe{
                width: 100%;
            }
        }

</style>
<div id="container">
  <div id="title"><h3><?php echo $rowe['Subject Desc.'];?></h3></div>
  <div id="timerDisplay">Timer: </div>
  <div id="notification">Time is up!</div>
  <a href="permit.php?did=<?php echo $did; ?>" id="backButton" onclick="clearSessionTimer(); localStorage.removeItem('timer');">Back</a>
  <div id="googleFormContainer" style="width:100%; height: 100dvh; border: solid 1px black; text-align: center;">
    <?php if ($did == 1) { 
            echo $rowe['exam_link'];
       } else if($did == 2){
            echo $rowe['exam_link2'];
       }else if ($did == 3) { 
            echo $rowe['exam_link3'];  
       }else {
            echo $rowe['exam_link4'];
         }
       ?>
  </div>
</div>

<script>
// Set the duration of the timer in seconds

var timerDuration = localStorage.getItem('timer') ? parseInt(localStorage.getItem('timer')) : 3600;
var timerDisplay = document.getElementById('timerDisplay');
var googleForm = document.getElementById('googleForm');
var notification = document.getElementById('notification');

// Start the countdown timer
var countdown = setInterval(function() {
  var hours = Math.floor(timerDuration / 3600);
  var minutes = Math.floor((timerDuration % 3600) / 60);
  var seconds = timerDuration % 60;

  // Display the timer in HH:MM:SS format
  timerDisplay.textContent = 'Timer: ' + hours + 'h ' + minutes + 'm ' + seconds + 's';

  if (timerDuration <= 0) {
    clearInterval(countdown);
    googleForm.style.display = 'none';
    notification.style.display = 'block';
  } else {
    timerDuration--;

    localStorage.setItem('timer', timerDuration);
  }
}, 1000);

function clearSessionTimer() {
    <?php if(isset($_SESSION['timer_set']) && $_SESSION['timer_set']) { ?>
        <?php unset($_SESSION['timer_set']); ?>
    <?php } ?>
}

</script>

</body>
</html>