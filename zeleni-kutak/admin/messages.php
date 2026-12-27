<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	if (isset($_POST['delete']) && $_POST['delete'] != '') {
		$delete_id = (int)$_POST['delete'];
		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
		}
		else {
			$stmt = mysqli_prepare($MySQL, "DELETE FROM contact_messages WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$_SESSION['message'] = '<p>Kontaktni upit je obrisan.</p>';
		}
		header("Location: index.php?menu=7&action=3");
		exit;
	}

	if (isset($_GET['id']) && $_GET['id'] != '') {
		$id = (int)$_GET['id'];
		$stmt = mysqli_prepare($MySQL, "SELECT contact_messages.*, countries.country_name FROM contact_messages LEFT JOIN countries ON contact_messages.country_code = countries.country_code WHERE contact_messages.id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		if (!$row) {
			print '
			<h2>Kontaktni upit nije pronađen</h2>';
		}
		else {
			print '
			<h2>Kontaktni upit</h2>
			<p><b>Ime:</b> ' . htmlspecialchars($row['firstname']) . '</p>
			<p><b>Prezime:</b> ' . htmlspecialchars($row['lastname']) . '</p>
			<p><b>E-mail:</b> ' . htmlspecialchars($row['email']) . '</p>
			<p><b>Država:</b> ' . htmlspecialchars($row['country_name']) . '</p>
			<p><b>Newsletter:</b> '; if ($row['newsletter'] == 1) { print 'Da'; } else { print 'Ne'; } print '</p>
			<p><b>Poruka:</b><br>' . nl2br(htmlspecialchars($row['message'])) . '</p>
			<p><b>Datum:</b> ' . pickerDateToMysql($row['created_at']) . '</p>';
		}
		print '
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	else if (isset($_GET['delete']) && $_GET['delete'] != '') {
		$delete_id = (int)$_GET['delete'];
		$stmt = mysqli_prepare($MySQL, "SELECT firstname, lastname FROM contact_messages WHERE id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $delete_id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		print '
		<h2>Brisanje kontaktnog upita</h2>
		<p>Želite li obrisati upit koji je poslao/la ' . htmlspecialchars($row['firstname']) . ' ' . htmlspecialchars($row['lastname']) . '?</p>
		<form action="index.php?menu=7&amp;action=3" method="POST">
			<input type="hidden" name="delete" value="' . $delete_id . '">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">
			<input type="submit" value="Obriši">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	else {
		print '
		<h2>Kontaktni upiti</h2>
		<div id="messages">
			<table>
				<thead>
					<tr>
						<th width="16"></th>
						<th width="16"></th>
						<th>Ime</th>
						<th>Prezime</th>
						<th>E-mail</th>
						<th>Država</th>
						<th>Newsletter</th>
						<th>Datum</th>
					</tr>
				</thead>
				<tbody>';
				$query = "SELECT contact_messages.*, countries.country_name FROM contact_messages LEFT JOIN countries ON contact_messages.country_code = countries.country_code ORDER BY contact_messages.created_at DESC, contact_messages.id DESC";
				$result = mysqli_query($MySQL, $query);
				if (mysqli_num_rows($result) == 0) {
					print '
					<tr>
						<td colspan="8">Trenutačno nema kontaktnih upita.</td>
					</tr>';
				}
				while ($row = mysqli_fetch_array($result)) {
					print '
					<tr>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;id=' . $row['id'] . '"><img src="img/user.png" alt="pregled"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;delete=' . $row['id'] . '"><img src="img/delete.png" alt="obriši"></a></td>
						<td><strong>' . htmlspecialchars($row['firstname']) . '</strong></td>
						<td><strong>' . htmlspecialchars($row['lastname']) . '</strong></td>
						<td>' . htmlspecialchars($row['email']) . '</td>
						<td>' . htmlspecialchars($row['country_name']) . '</td>
						<td>'; if ($row['newsletter'] == 1) { print 'Da'; } else { print 'Ne'; } print '</td>
						<td>' . pickerDateToMysql($row['created_at']) . '</td>
					</tr>';
				}
			print '
				</tbody>
			</table>
		</div>';
	}
?>
