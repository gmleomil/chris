<?php
	$conn = new mysqli('localhost', 'root', '', 'cfcissmsdbs');

	if ($conn->connect_error) {
	    die("Connection failed: " . $conn->connect_error);
	}

	
?>