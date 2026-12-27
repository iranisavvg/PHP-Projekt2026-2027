<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$login = '';

	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		if (isset($_POST['login'])) { $login = trim($_POST['login']); }
		$password = '';
		if (isset($_POST['password'])) { $password = $_POST['password']; }

		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
			header("Location: index.php?menu=6");
			exit;
		}

		$stmt = mysqli_prepare($MySQL, "SELECT id, firstname, lastname, username, email, password_hash, is_active, can_access_cms FROM users WHERE username = ? OR email = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "ss", $login, $login);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);

		if ($row && $row['is_active'] == 1 && password_verify($password, $row['password_hash'])) {
			session_regenerate_id(true);
			$_SESSION['user']['valid'] = 'true';
			$_SESSION['user']['id'] = $row['id'];
			$_SESSION['user']['firstname'] = $row['firstname'];
			$_SESSION['user']['lastname'] = $row['lastname'];
			$_SESSION['user']['can_access_cms'] = $row['can_access_cms'];
			$_SESSION['message'] = '<p>Dobrodošli, ' . htmlspecialchars($row['firstname']) . ' ' . htmlspecialchars($row['lastname']) . '</p>';
			if ($row['can_access_cms'] == 1) {
				header("Location: index.php?menu=7");
			}
			else {
				header("Location: index.php?menu=1");
			}
			exit;
		}
		else {
			unset($_SESSION['user']);
			$_SESSION['message'] = '<p>Neispravni podaci za prijavu.</p>';
			header("Location: index.php?menu=6");
			exit;
		}
	}

	print '
	<h1>Prijava</h1>
	<div id="signin">
		<form action="index.php?menu=6" name="myForm" id="myForm" method="POST">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="login">Korisničko ime ili e-mail:*</label>
			<input type="text" id="login" name="login" value="' . htmlspecialchars($login) . '" required>

			<label for="password">Lozinka:*</label>
			<input type="password" id="password" name="password" value="" pattern=".{4,}" required>

			<input type="submit" value="Prijavi se">
		</form>
	</div>';
?>
