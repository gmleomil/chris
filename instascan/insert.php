<?php
session_start();
$conn = new mysqli('localhost', 'u924083808_cronasia', 'ruYM+Ngk!7I', 'u924083808_cronasiasoa');

if($conn->connect_error){
	die("Connection Failed" .$conn->connect_error);

}
if(isset($_POST['submit'])){
date_default_timezone_set('Asia/Manila');
$text =$_POST['scanned_text'];
$date =date('Y-m-d');
$time =date('H:i:s');

$sql = "SELECT * FROM tickets WHERE msuid='$text'";
$query=$conn->query($sql);

if ($query->num_rows>0){

$sql1 = "SELECT * FROM tickets WHERE msuid='$text' AND paid = 1";
$query1=$conn->query($sql1);
 
if ($query1->num_rows>0){
	$sql2 = "UPDATE tickets SET status = 1, date = '$date' WHERE msuid = '$text'";
	$query2=$conn->query($sql2);
	echo '
				<script type = "text/javascript">
					alert("Successfully Scanned!");
					window.location = "index.php";
				</script>
			';
	

}	else {
	echo '
				<script type = "text/javascript">
					alert("Not yet paid!");
					window.location = "index.php";
				</script>
			';
	
}
	
}
else{
	
		echo '
				<script type = "text/javascript">
					alert("No QR Code Found");
					window.location = "index.php";
				</script>
			';
		

      
}

}else{
	echo '
				<script type = "text/javascript">
					alert("Please Scan Qr Code");
					window.location = "indx.php";
				</script>
			';
	
     }

$conn->close();
?>