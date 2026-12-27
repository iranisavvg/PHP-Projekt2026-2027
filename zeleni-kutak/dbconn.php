<?php
	# Stop Hacking attempt
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	# Connect to MySQL database
	$MySQL = mysqli_connect("localhost","root","","zeleni_kutak") or die('Error connecting to MySQL server.');
	mysqli_set_charset($MySQL, "utf8mb4");
?>