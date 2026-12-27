<?php
	# Stop Hacking attempt
	define('__APP__', TRUE);

	# Start session
	session_start();

	# Database connection
	include ("dbconn.php");

	# Variables MUST BE INTEGERS
	if(isset($_GET['menu'])) { $menu = (int)$_GET['menu']; }
	if(isset($_GET['action'])) { $action = (int)$_GET['action']; }

	if (!isset($menu)) { $menu = 1; }

	# Classes & Functions
	include_once("functions.php");

print '
<!DOCTYPE html>
<html lang="hr">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="description" content="Zeleni kutak - portal o sobnom bilju i vrtlarstvu">
		<link rel="stylesheet" href="style.css">
		<link rel="icon" href="favicon.svg" type="image/svg+xml">
		<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
		<title>Zeleni kutak</title>
	</head>
<body>
	<header>
		<div'; if ($menu > 1) { print ' class="hero-subimage"'; } else { print ' class="hero-image"'; } print '>
			<div class="hero-text">
				<p class="hero-title">Zeleni kutak</p>
				<p class="hero-subtitle">Sobno bilje i vrtlarstvo</p>
			</div>
		</div>
		<nav>';
			include("menu.php");
		print '</nav>
	</header>
	<main>';

	if (isset($_SESSION['message'])) {
		print $_SESSION['message'];
		unset($_SESSION['message']);
	}

	# Homepage
	if (!isset($menu) || $menu == 1) { include("home.php"); }

	# News
	else if ($menu == 2) { include("news.php"); }

	# Contact
	else if ($menu == 3) { include("contact.php"); }

	# About us
	else if ($menu == 4) { include("about-us.php"); }

	# Register
	else if ($menu == 5) { include("register.php"); }

	# Signin
	else if ($menu == 6) { include("signin.php"); }

	# Admin webpage
	else if ($menu == 7) { include("admin.php"); }

	print '
	</main>
	<footer>
		<p>Copyright &copy; ' . date("Y") . ' Zeleni kutak</p>
	</footer>
	<script src="app.js"></script>
</body>
</html>';
?>