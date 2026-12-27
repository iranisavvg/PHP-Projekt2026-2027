<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	function cms_admin_count($MySQL, $except_id) {
		$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM users WHERE can_access_cms = 1 AND is_active = 1 AND id <> ?");
		mysqli_stmt_bind_param($stmt, "i", $except_id);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_array($result);
		return (int)$row['n'];
	}

	if (isset($_POST['edit']) && isset($_POST['_action_']) && $_POST['_action_'] == 'TRUE') {
		$edit_id = (int)$_POST['edit'];
		$firstname = trim($_POST['firstname']);
		$lastname = trim($_POST['lastname']);
		$email = trim($_POST['email']);
		$username = trim($_POST['username']);
		$country = trim($_POST['country']);
		$is_active = 0;
		$can_access_cms = 0;
		if (isset($_POST['is_active']) && $_POST['is_active'] == '1') { $is_active = 1; }
		if (isset($_POST['can_access_cms']) && $_POST['can_access_cms'] == '1') { $can_access_cms = 1; }

		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
		}
		else if ($firstname == '' || $lastname == '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($username) < 5 || mb_strlen($username) > 10) {
			$_SESSION['message'] = '<p>Provjerite ime, prezime, e-mail i korisničko ime.</p>';
		}
		else if (($is_active == 0 || $can_access_cms == 0) && cms_admin_count($MySQL, $edit_id) == 0) {
			$stmt = mysqli_prepare($MySQL, "SELECT can_access_cms, is_active FROM users WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $edit_id);
			mysqli_stmt_execute($stmt);
			$current = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
			if ($current && $current['can_access_cms'] == 1 && $current['is_active'] == 1) {
				$_SESSION['message'] = '<p>Ne možete ukloniti posljednjeg aktivnog korisnika s pristupom CMS-u.</p>';
			}
		}

		if (!isset($_SESSION['message'])) {
			if ($country == '') { $country_db = null; }
			else { $country_db = $country; }
			$stmt = mysqli_prepare($MySQL, "UPDATE users SET firstname = ?, lastname = ?, email = ?, username = ?, country_code = ?, is_active = ?, can_access_cms = ? WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "sssssiii", $firstname, $lastname, $email, $username, $country_db, $is_active, $can_access_cms, $edit_id);
			if (mysqli_stmt_execute($stmt)) {
				$_SESSION['message'] = '<p>Korisnički profil je spremljen.</p>';
			}
			else {
				$_SESSION['message'] = '<p>E-mail ili korisničko ime već postoji.</p>';
			}
		}
		header("Location: index.php?menu=7&action=1");
		exit;
	}

	if (isset($_POST['delete']) && $_POST['delete'] != '') {
		$delete_id = (int)$_POST['delete'];
		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
		}
		else if (cms_admin_count($MySQL, $delete_id) == 0) {
			$stmt = mysqli_prepare($MySQL, "SELECT can_access_cms, is_active FROM users WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$current = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
			if ($current && $current['can_access_cms'] == 1 && $current['is_active'] == 1) {
				$_SESSION['message'] = '<p>Ne možete obrisati posljednjeg aktivnog korisnika s pristupom CMS-u.</p>';
			}
			else {
				$stmt = mysqli_prepare($MySQL, "DELETE FROM users WHERE id = ? LIMIT 1");
				mysqli_stmt_bind_param($stmt, "i", $delete_id);
				mysqli_stmt_execute($stmt);
				$_SESSION['message'] = '<p>Korisnik je obrisan.</p>';
			}
		}
		else {
			$stmt = mysqli_prepare($MySQL, "DELETE FROM users WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$_SESSION['message'] = '<p>Korisnik je obrisan.</p>';
		}
		header("Location: index.php?menu=7&action=1");
		exit;
	}

	if (isset($_GET['id']) && $_GET['id'] != '') {
		$id = (int)$_GET['id'];
		$stmt = mysqli_prepare($MySQL, "SELECT users.*, countries.country_name FROM users LEFT JOIN countries ON users.country_code = countries.country_code WHERE users.id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		print '
		<h2>Korisnički profil</h2>
		<p><b>Ime:</b> ' . htmlspecialchars($row['firstname']) . '</p>
		<p><b>Prezime:</b> ' . htmlspecialchars($row['lastname']) . '</p>
		<p><b>Korisničko ime:</b> ' . htmlspecialchars($row['username']) . '</p>
		<p><b>E-mail:</b> ' . htmlspecialchars($row['email']) . '</p>
		<p><b>Država:</b> ' . htmlspecialchars($row['country_name']) . '</p>
		<p><b>Aktivan:</b> '; if ($row['is_active'] == 1) { print 'Da'; } else { print 'Ne'; } print '</p>
		<p><b>Pristup CMS-u:</b> '; if ($row['can_access_cms'] == 1) { print 'Da'; } else { print 'Ne'; } print '</p>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	else if (isset($_GET['edit']) && $_GET['edit'] != '') {
		$edit_id = (int)$_GET['edit'];
		$stmt = mysqli_prepare($MySQL, "SELECT * FROM users WHERE id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $edit_id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		print '
		<h2>Uredi korisnički profil</h2>
		<form action="index.php?menu=7&amp;action=1" id="registration_form" name="registration_form" method="POST">
			<input type="hidden" name="_action_" value="TRUE">
			<input type="hidden" name="edit" value="' . $edit_id . '">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="fname">Ime *</label>
			<input type="text" id="fname" name="firstname" value="' . htmlspecialchars($row['firstname']) . '" required>

			<label for="lname">Prezime *</label>
			<input type="text" id="lname" name="lastname" value="' . htmlspecialchars($row['lastname']) . '" required>

			<label for="email">E-mail *</label>
			<input type="email" id="email" name="email" value="' . htmlspecialchars($row['email']) . '" required>

			<label for="username">Korisničko ime * <small>(najmanje 5 i najviše 10 znakova)</small></label>
			<input type="text" id="username" name="username" value="' . htmlspecialchars($row['username']) . '" pattern=".{5,10}" required><br>

			<label for="country">Država</label>
			<select name="country" id="country">
				<option value="">molimo odaberite</option>';
				$result = mysqli_query($MySQL, "SELECT * FROM countries ORDER BY country_name");
				while ($country_row = mysqli_fetch_array($result)) {
					print '<option value="' . htmlspecialchars($country_row['country_code']) . '"';
					if ($row['country_code'] == $country_row['country_code']) { print ' selected'; }
					print '>' . htmlspecialchars($country_row['country_name']) . '</option>';
				}
			print '
			</select>

			<label>Aktivan:</label><br>
			<input type="radio" name="is_active" value="1"'; if ($row['is_active'] == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
			<input type="radio" name="is_active" value="0"'; if ($row['is_active'] == 0) { print ' checked'; } print '> Ne

			<label>Pristup CMS-u:</label><br>
			<input type="radio" name="can_access_cms" value="1"'; if ($row['can_access_cms'] == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
			<input type="radio" name="can_access_cms" value="0"'; if ($row['can_access_cms'] == 0) { print ' checked'; } print '> Ne

			<hr>
			<input type="submit" value="Spremi">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	else if (isset($_GET['delete']) && $_GET['delete'] != '') {
		$delete_id = (int)$_GET['delete'];
		$stmt = mysqli_prepare($MySQL, "SELECT firstname, lastname, username FROM users WHERE id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $delete_id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		print '
		<h2>Brisanje korisnika</h2>
		<p>Želite li obrisati korisnika ' . htmlspecialchars($row['firstname']) . ' ' . htmlspecialchars($row['lastname']) . ' (' . htmlspecialchars($row['username']) . ')?</p>
		<form action="index.php?menu=7&amp;action=1" method="POST">
			<input type="hidden" name="delete" value="' . $delete_id . '">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">
			<input type="submit" value="Obriši">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	else {
		print '
		<h2>Popis korisnika</h2>
		<div id="users">
			<table>
				<thead>
					<tr>
						<th width="16"></th>
						<th width="16"></th>
						<th width="16"></th>
						<th>Ime</th>
						<th>Prezime</th>
						<th>E-mail</th>
						<th>Država</th>
						<th width="16"></th>
					</tr>
				</thead>
				<tbody>';
				$query = "SELECT users.*, countries.country_name FROM users LEFT JOIN countries ON users.country_code = countries.country_code ORDER BY users.id";
				$result = mysqli_query($MySQL, $query);
				while ($row = mysqli_fetch_array($result)) {
					print '
					<tr>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;id=' . $row['id'] . '"><img src="img/user.png" alt="korisnik"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;edit=' . $row['id'] . '"><img src="img/edit.png" alt="uredi"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;delete=' . $row['id'] . '"><img src="img/delete.png" alt="obriši"></a></td>
						<td><strong>' . htmlspecialchars($row['firstname']) . '</strong></td>
						<td><strong>' . htmlspecialchars($row['lastname']) . '</strong></td>
						<td>' . htmlspecialchars($row['email']) . '</td>
						<td>' . htmlspecialchars($row['country_name']) . '</td>
						<td>';
							if ($row['is_active'] == 0) { print '<img src="img/inactive.png" alt="neaktivan" title="neaktivan">'; }
							else { print '<img src="img/active.png" alt="aktivan" title="aktivan">'; }
						print '
						</td>
					</tr>';
				}
			print '
				</tbody>
			</table>
		</div>';
	}
?>
