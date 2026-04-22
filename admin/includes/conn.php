<?php
	$conn = new mysqli('localhost', 'root', '', 'hris');

	if ($conn->connect_error) {
	    die("Connection failed: " . $conn->connect_error);
	}

	
?>