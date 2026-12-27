<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$firstname = '';
	$lastname = '';
	$email = '';
	$username = '';
	$country = '';
	$errors = array();
	$success = false;

	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		if (isset($_POST['firstname'])) { $firstname = trim($_POST['firstname']); }
		if (isset($_POST['lastname'])) { $lastname = trim($_POST['lastname']); }
		if (isset($_POST['email'])) { $email = trim($_POST['email']); }
		if (isset($_POST['username'])) { $username = trim($_POST['username']); }
		if (isset($_POST['country'])) { $country = trim($_POST['country']); }
		$password = '';
		$password2 = '';
		if (isset($_POST['password'])) { $password = $_POST['password']; }
		if (isset($_POST['password2'])) { $password2 = $_POST['password2']; }

		if (!checkCsrf()) {
			$errors[] = 'Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.';
		}
		if ($firstname == '' || mb_strlen($firstname) > 100) {
			$errors[] = 'Unesite ime (najviše 100 znakova).';
		}
		if ($lastname == '' || mb_strlen($lastname) > 100) {
			$errors[] = 'Unesite prezime (najviše 100 znakova).';
		}
		if ($email == '' || mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$errors[] = 'Unesite ispravnu e-mail adresu.';
		}
		if (mb_strlen($username) < 5 || mb_strlen($username) > 10) {
			$errors[] = 'Korisničko ime mora imati najmanje 5 i najviše 10 znakova.';
		}
		if (strlen($password) < 4) {
			$errors[] = 'Lozinka mora imati najmanje 4 znaka.';
		}
		if ($password != $password2) {
			$errors[] = 'Lozinke se ne podudaraju.';
		}
		if ($country != '') {
			$stmt = mysqli_prepare($MySQL, "SELECT country_code FROM countries WHERE country_code = ?");
			mysqli_stmt_bind_param($stmt, "s", $country);
			mysqli_stmt_execute($stmt);
			$country_result = mysqli_stmt_get_result($stmt);
			if (!mysqli_fetch_array($country_result)) {
				$errors[] = 'Odaberite državu iz popisa.';
			}
		}

		if (count($errors) == 0) {
			$stmt = mysqli_prepare($MySQL, "SELECT id FROM users WHERE email = ? OR username = ?");
			mysqli_stmt_bind_param($stmt, "ss", $email, $username);
			mysqli_stmt_execute($stmt);
			$exists = mysqli_stmt_get_result($stmt);
			if (mysqli_fetch_array($exists)) {
				$errors[] = 'Korisnik s ovim e-mailom ili korisničkim imenom već postoji!';
			}
		}

		if (count($errors) == 0) {
			$pass_hash = password_hash($password, PASSWORD_DEFAULT);
			if ($country == '') { $country_db = null; }
			else { $country_db = $country; }

			$stmt = mysqli_prepare($MySQL, "INSERT INTO users (firstname, lastname, email, username, password_hash, country_code, is_active, can_access_cms) VALUES (?, ?, ?, ?, ?, ?, 1, 0)");
			mysqli_stmt_bind_param($stmt, "ssssss", $firstname, $lastname, $email, $username, $pass_hash, $country_db);
			mysqli_stmt_execute($stmt);

			$success = true;
		}
	}

	print '
	<h1>Registracija</h1>
	<div id="register">';

	if ($success) {
		print '<p>' . htmlspecialchars(ucfirst(strtolower($firstname))) . ' ' . htmlspecialchars(ucfirst(strtolower($lastname))) . ', hvala na registraciji.</p>';
	}
	else {
		if (count($errors) > 0) {
			print '<p><strong>Ispravite sljedeće:</strong></p><ul>';
			foreach ($errors as $error) {
				print '<li>' . htmlspecialchars($error) . '</li>';
			}
			print '</ul>';
		}

		print '
		<form action="index.php?menu=5" id="registration_form" name="registration_form" method="POST">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="fname">Ime *</label>
			<input type="text" id="fname" name="firstname" placeholder="Vaše ime.." required value="' . htmlspecialchars($firstname) . '">

			<label for="lname">Prezime *</label>
			<input type="text" id="lname" name="lastname" placeholder="Vaše prezime.." required value="' . htmlspecialchars($lastname) . '">

			<label for="email">Vaš E-mail *</label>
			<input type="email" id="email" name="email" placeholder="Vaš e-mail.." required value="' . htmlspecialchars($email) . '">

			<label for="username">Korisničko ime:* <small>(Korisničko ime mora imati najmanje 5 i najviše 10 znakova)</small></label>
			<input type="text" id="username" name="username" pattern=".{5,10}" placeholder="Korisničko ime.." required value="' . htmlspecialchars($username) . '"><br>

			<label for="password">Lozinka:* <small>(Lozinka mora imati najmanje 4 znaka)</small></label>
			<input type="password" id="password" name="password" placeholder="Lozinka.." pattern=".{4,}" required>

			<label for="password2">Potvrda lozinke *</label>
			<input type="password" id="password2" name="password2" placeholder="Ponovite lozinku.." pattern=".{4,}" required>

			<label for="country">Država:</label>
			<select name="country" id="country">
				<option value="">molimo odaberite</option>';
				$query = "SELECT * FROM countries ORDER BY country_name";
				$result = mysqli_query($MySQL, $query);
				while ($row = mysqli_fetch_array($result)) {
					print '<option value="' . htmlspecialchars($row['country_code']) . '"';
					if ($country == $row['country_code']) { print ' selected'; }
					print '>' . htmlspecialchars($row['country_name']) . '</option>';
				}
			print '
			</select>

			<input type="submit" value="Registriraj se">
		</form>';
	}

	print '
	</div>';
?>