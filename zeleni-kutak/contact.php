<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$firstname = '';
	$lastname = '';
	$email = '';
	$country = 'HR';
	$newsletter = '0';
	$message = '';
	$errors = array();
	$success = false;

	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		if (isset($_POST['firstname'])) { $firstname = trim($_POST['firstname']); }
		if (isset($_POST['lastname'])) { $lastname = trim($_POST['lastname']); }
		if (isset($_POST['email'])) { $email = trim($_POST['email']); }
		if (isset($_POST['country'])) { $country = trim($_POST['country']); }
		if (isset($_POST['newsletter']) && $_POST['newsletter'] == '1') { $newsletter = '1'; }
		else { $newsletter = '0'; }
		if (isset($_POST['message'])) { $message = trim($_POST['message']); }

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
		if ($country != '') {
			$stmt = mysqli_prepare($MySQL, "SELECT country_code FROM countries WHERE country_code = ?");
			mysqli_stmt_bind_param($stmt, "s", $country);
			mysqli_stmt_execute($stmt);
			$country_result = mysqli_stmt_get_result($stmt);
			if (!mysqli_fetch_array($country_result)) {
				$errors[] = 'Odaberite državu iz popisa.';
			}
		}
		if ($message == '' || mb_strlen($message) > 2000) {
			$errors[] = 'Unesite poruku (najviše 2000 znakova).';
		}

		if (count($errors) == 0) {
			if ($country == '') { $country_db = null; }
			else { $country_db = $country; }
			$newsletter_db = (int)$newsletter;

			$stmt = mysqli_prepare($MySQL, "INSERT INTO contact_messages (firstname, lastname, email, country_code, newsletter, message) VALUES (?, ?, ?, ?, ?, ?)");
			mysqli_stmt_bind_param($stmt, "ssssis", $firstname, $lastname, $email, $country_db, $newsletter_db, $message);
			mysqli_stmt_execute($stmt);

			$success = true;
			$firstname = '';
			$lastname = '';
			$email = '';
			$country = 'HR';
			$newsletter = '0';
			$message = '';
		}
	}

	print '
	<h1>Kontakt</h1>';


		print '
	<div id="contact">
		<p><strong>Zeleni kutak</strong><br>
		Botanički vrt, Marulićev trg 9a, 10000 Zagreb<br>
		E-mail: <a href="mailto:info@zeleni-kutak.hr">info@zeleni-kutak.hr</a></p>
		<iframe src="https://www.google.com/maps?q=Botani%C4%8Dki+vrt+PMF-a+Zagreb&amp;output=embed" title="Interaktivna Google karta Botaničkog vrta PMF-a u Zagrebu" width="100%" height="400" frameborder="0" allowfullscreen></iframe>';


		if ($success) {
			print '<p>Hvala! Vaša poruka je spremljena.</p>';
		}
		if (count($errors) > 0) {
			print '<p><strong>Ispravite sljedeće:</strong></p><ul>';
			foreach ($errors as $error) {
				print '<li>' . htmlspecialchars($error) . '</li>';
			}
			print '</ul>';
		}

		print '
		<form action="index.php?menu=3" id="contact_form" name="contact_form" method="POST">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="fname">Ime *</label>
			<input type="text" id="fname" name="firstname" placeholder="Vaše ime.." required value="' . htmlspecialchars($firstname) . '">

			<label for="lname">Prezime *</label>
			<input type="text" id="lname" name="lastname" placeholder="Vaše prezime.." required value="' . htmlspecialchars($lastname) . '">

			<label for="email">Vaš E-mail *</label>
			<input type="email" id="email" name="email" placeholder="Vaš e-mail.." required value="' . htmlspecialchars($email) . '">

			<label for="country">Država</label>
			<select id="country" name="country">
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

			<label>Želite li primati newsletter?</label>
			<label><input type="radio" name="newsletter" value="1"'; if ($newsletter == '1') { print ' checked'; } print '> Da</label>
			<label><input type="radio" name="newsletter" value="0"'; if ($newsletter == '0') { print ' checked'; } print '> Ne</label>

			<label for="message">Poruka *</label>
			<textarea id="message" name="message" placeholder="Napišite poruku.." style="height:200px" required>' . htmlspecialchars($message) . '</textarea>

			<input type="submit" value="Pošalji">
		</form>
	</div>';
?>
