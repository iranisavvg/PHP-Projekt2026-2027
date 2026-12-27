<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	if (isset($_SESSION['user']['valid']) && $_SESSION['user']['valid'] == 'true' && isset($_SESSION['user']['can_access_cms']) && $_SESSION['user']['can_access_cms'] == 1) {
		if (!isset($action)) { $action = 1; }
		print '
		<h1>Administracija</h1>
		<div id="admin">
			<ul>
				<li><a href="index.php?menu=7&amp;action=1">Korisnici</a></li>
				<li><a href="index.php?menu=7&amp;action=2">Novosti</a></li>
				<li><a href="index.php?menu=7&amp;action=3">Kontakt upiti</a></li>
				<li><a href="index.php?menu=7&amp;action=4">Kategorije</a></li>
			</ul>';
			if ($action == 1) { include("admin/users.php"); }
			else if ($action == 2) { include("admin/news.php"); }
			else if ($action == 3) { include("admin/messages.php"); }
			else if ($action == 4) { include("admin/categories.php"); }
		print '
		</div>';
	}
	else if (isset($_SESSION['user']['valid']) && $_SESSION['user']['valid'] == 'true') {
		$_SESSION['message'] = '<p>Nemate pristup administraciji.</p>';
		header("Location: index.php?menu=1");
		exit;
	}
	else {
		$_SESSION['message'] = '<p>Prijavite se svojim korisničkim podacima!</p>';
		header("Location: index.php?menu=6");
		exit;
	}
?>
