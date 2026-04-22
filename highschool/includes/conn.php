<?php
	$conn = new mysqli('localhost', 'root', '', 'cfcissmsdbhighschool');

	if ($conn->connect_error) {
	    die("Connection failed: " . $conn->connect_error);
	}

	
?>