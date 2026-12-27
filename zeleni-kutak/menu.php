<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	print '
	<button type="button" class="burgermenu" aria-label="Izbornik" aria-expanded="false">
		<div class="line1"></div>
		<div class="line2"></div>
		<div class="line3"></div>
	</button>
	<ul class="nav-links">
		<li><a href="index.php?menu=1"'; if ($menu == 1) { print ' class="active"'; } print '>Početna</a></li>
		<li><a href="index.php?menu=2"'; if ($menu == 2) { print ' class="active"'; } print '>Novosti</a></li>
		<li><a href="index.php?menu=3"'; if ($menu == 3) { print ' class="active"'; } print '>Kontakt</a></li>
		<li><a href="index.php?menu=4"'; if ($menu == 4) { print ' class="active"'; } print '>O nama</a></li>';
		if (!isset($_SESSION['user']['valid']) || $_SESSION['user']['valid'] == 'false') {
			print '
			<li><a href="index.php?menu=5"'; if ($menu == 5) { print ' class="active"'; } print '>Registracija</a></li>
			<li><a href="index.php?menu=6"'; if ($menu == 6) { print ' class="active"'; } print '>Prijava</a></li>';
		}
		else if ($_SESSION['user']['valid'] == 'true') {
			if (isset($_SESSION['user']['can_access_cms']) && $_SESSION['user']['can_access_cms'] == 1) {
				print '
			<li><a href="index.php?menu=7"'; if ($menu == 7) { print ' class="active"'; } print '>Admin</a></li>';
			}
			print '
			<li><a href="signout.php">Odjava</a></li>';
		}
		print '
	</ul>';
?>