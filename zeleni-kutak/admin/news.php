<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$all_categories = getCategoriesMap($MySQL, false);
	$category_options = getCategoryTreeOptions($all_categories);

	$allowed_tags = '<p><strong><em><h2><h3><ul><ol><li><blockquote>';
	$form_mode = '';
	$form_error = '';
	$form_title = '';
	$form_description = '';
	$form_published = 1;
	$form_category_id = 0;
	$form_picture = '';
	$form_id = 0;

	# Add or edit news
	if (isset($_POST['_action_']) && ($_POST['_action_'] == 'add_news' || $_POST['_action_'] == 'edit_news')) {
		$is_edit = ($_POST['_action_'] == 'edit_news');
		$form_id = 0;
		if ($is_edit && isset($_POST['edit'])) { $form_id = (int)$_POST['edit']; }
		$form_title = trim($_POST['title']);
		$form_description = cleanArticleHtml(trim($_POST['description']));
		$form_published = 0;
		if (isset($_POST['is_published']) && $_POST['is_published'] == '1') { $form_published = 1; }
		$form_category_id = (isset($_POST['category_id']) && $_POST['category_id'] !== '') ? (int)$_POST['category_id'] : 0;

		$old_picture = '';
		$old = null;
		if ($is_edit) {
			$stmt = mysqli_prepare($MySQL, "SELECT picture FROM news WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $form_id);
			mysqli_stmt_execute($stmt);
			$old = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
			if ($old) { $old_picture = $old['picture']; }
			$form_picture = $old_picture;
		}

		$new_picture = '';
		$has_upload = isset($_FILES['picture']) && $_FILES['picture']['error'] != UPLOAD_ERR_NO_FILE;

		if (!checkCsrf()) {
			$form_error = 'Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.';
		}
		else if ($is_edit && !$old) {
			$form_error = 'Tražena novost ne postoji.';
		}
		else if ($form_title == '' || mb_strlen($form_title) > 255) {
			$form_error = 'Unesite naslov (najviše 255 znakova).';
		}
		else if (trim(strip_tags($form_description)) == '') {
			$form_error = 'Unesite sadržaj novosti.';
		}
		else if ($form_category_id > 0 && !isset($all_categories[$form_category_id])) {
			$form_error = 'Odabrana kategorija ne postoji.';
		}
		else if ($has_upload) {
			if ($_FILES['picture']['error'] != UPLOAD_ERR_OK) {
				$form_error = 'Slika nije prenesena. Pokušajte ponovno.';
			}
			else if ($_FILES['picture']['size'] > 5 * 1024 * 1024) {
				$form_error = 'Slika smije biti najviše 5 MB.';
			}
			else {
				$info = @getimagesize($_FILES['picture']['tmp_name']);
				if ($info == false || ($info[2] != IMAGETYPE_JPEG && $info[2] != IMAGETYPE_PNG && $info[2] != IMAGETYPE_GIF)) {
					$form_error = 'Slika mora biti u formatu JPG, PNG ili GIF.';
				}
			}
		}

		if ($form_error == '') {
			$category_param = ($form_category_id > 0) ? $form_category_id : null;
			if ($is_edit) {
				$stmt = mysqli_prepare($MySQL, "UPDATE news SET title = ?, description = ?, is_published = ?, category_id = ? WHERE id = ? LIMIT 1");
				mysqli_stmt_bind_param($stmt, "ssiii", $form_title, $form_description, $form_published, $category_param, $form_id);
				mysqli_stmt_execute($stmt);
				$ID = $form_id;
			}
			else {
				$author_id = (int)$_SESSION['user']['id'];
				$stmt = mysqli_prepare($MySQL, "INSERT INTO news (title, description, is_published, author_id, category_id) VALUES (?, ?, ?, ?, ?)");
				mysqli_stmt_bind_param($stmt, "ssiii", $form_title, $form_description, $form_published, $author_id, $category_param);
				mysqli_stmt_execute($stmt);
				$ID = mysqli_insert_id($MySQL);
			}

			if ($has_upload) {
				$info = @getimagesize($_FILES['picture']['tmp_name']);
				$ext = '.jpg';
				if ($info[2] == IMAGETYPE_PNG) { $ext = '.png'; }
				else if ($info[2] == IMAGETYPE_GIF) { $ext = '.gif'; }
				$new_picture = $ID . '-' . rand(1, 100) . $ext;
				if (move_uploaded_file($_FILES['picture']['tmp_name'], "img/news/" . $new_picture)) {
					$stmt = mysqli_prepare($MySQL, "UPDATE news SET picture = ? WHERE id = ? LIMIT 1");
					mysqli_stmt_bind_param($stmt, "si", $new_picture, $ID);
					mysqli_stmt_execute($stmt);
					if ($is_edit && $old_picture != '' && $old_picture != $new_picture) {
						$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM news WHERE picture = ?");
						mysqli_stmt_bind_param($stmt, "s", $old_picture);
						mysqli_stmt_execute($stmt);
						$used = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
						if ($used['n'] == 0 && is_file("img/news/" . $old_picture)) {
							unlink("img/news/" . $old_picture);
						}
					}
				}
			}

			if ($is_edit) { $_SESSION['message'] = '<p>Novost je spremljena.</p>'; }
			else { $_SESSION['message'] = '<p>Novost je dodana.</p>'; }
			header("Location: index.php?menu=7&action=2");
			exit;
		}
		else {
			if ($is_edit) { $form_mode = 'edit'; }
			else { $form_mode = 'add'; }
		}
	}

	# Delete news
	if (isset($_POST['delete']) && $_POST['delete'] != '') {
		$delete_id = (int)$_POST['delete'];
		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
		}
		else {
			$stmt = mysqli_prepare($MySQL, "SELECT picture FROM news WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

			$stmt = mysqli_prepare($MySQL, "DELETE FROM news WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);

			if ($row && $row['picture'] != '') {
				$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM news WHERE picture = ?");
				mysqli_stmt_bind_param($stmt, "s", $row['picture']);
				mysqli_stmt_execute($stmt);
				$used = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
				if ($used['n'] == 0 && is_file("img/news/" . $row['picture'])) {
					unlink("img/news/" . $row['picture']);
				}
			}
			$_SESSION['message'] = '<p>Novost je obrisana.</p>';
		}
		header("Location: index.php?menu=7&action=2");
		exit;
	}

	# Show news
	if ($form_mode == '' && isset($_GET['id']) && $_GET['id'] != '') {
		$id = (int)$_GET['id'];
		$stmt = mysqli_prepare($MySQL, "SELECT * FROM news WHERE id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		if (!$row) {
			print '
			<h2>Novost nije pronađena</h2>
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
		else {
			if ($row['picture'] == '') { $picture = 'img/no-image.jpg'; }
			else { $picture = 'img/news/' . $row['picture']; }
			$cat_label = 'Bez kategorije';
			if (!empty($row['category_id']) && isset($all_categories[(int)$row['category_id']])) {
				$path = getCategoryPath($all_categories, (int)$row['category_id']);
				$names = array();
				foreach ($path as $p) { $names[] = $p['name']; }
				$cat_label = implode(' / ', $names);
			}
			print '
			<h2>Pregled novosti</h2>
			<div class="news">
				<img src="' . htmlspecialchars($picture) . '" alt="' . htmlspecialchars($row['title']) . '" title="' . htmlspecialchars($row['title']) . '">
				<h2>' . htmlspecialchars($row['title']) . '</h2>
				' . cleanArticleHtml($row['description']) . '
				<time datetime="' . $row['published_at'] . '">' . pickerDateToMysql($row['published_at']) . '</time>
				<hr>
			</div>
			<p><b>Kategorija:</b> ' . htmlspecialchars($cat_label) . '</p>
			<p><b>Objavljeno:</b> '; if ($row['is_published'] == 1) { print 'Da'; } else { print 'Ne'; } print '</p>
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
	}
	# Add news form
	else if ($form_mode == 'add' || ($form_mode == '' && isset($_GET['add']) && $_GET['add'] != '')) {
		print '
		<h2>Dodaj novost</h2>';
		if ($form_error != '') { print '<p>' . htmlspecialchars($form_error) . '</p>'; }
		print '
		<form action="index.php?menu=7&amp;action=2" id="news_form" name="news_form" method="POST" enctype="multipart/form-data">
			<input type="hidden" name="_action_" value="add_news">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="title">Naslov *</label>
			<input type="text" id="title" name="title" value="' . htmlspecialchars($form_title) . '" placeholder="Naslov novosti.." required>

			<label for="category_id">Kategorija</label>
			<select id="category_id" name="category_id">
				<option value="">-- Bez kategorije --</option>';
				foreach ($category_options as $opt) {
					$suffix = ($opt['is_active'] == 0) ? ' (neaktivna)' : '';
					print '
				<option value="' . $opt['id'] . '"';
					if ($form_category_id == $opt['id']) { print ' selected'; }
					print '>' . htmlspecialchars($opt['label'] . $suffix) . '</option>';
				}
			print '
			</select>

			<label for="description">Sadržaj *</label>
			<textarea id="description" name="description" placeholder="Sadržaj novosti.." style="height:200px" required>' . htmlspecialchars($form_description) . '</textarea>

			<label for="picture">Slika</label>
			<input type="file" id="picture" name="picture">

			<label>Objavljeno:</label><br>
			<input type="radio" name="is_published" value="1"'; if ($form_published == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
			<input type="radio" name="is_published" value="0"'; if ($form_published == 0) { print ' checked'; } print '> Ne

			<hr>

			<input type="submit" value="Spremi">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	# Edit news form
	else if ($form_mode == 'edit' || ($form_mode == '' && isset($_GET['edit']) && $_GET['edit'] != '')) {
		if ($form_mode == '') {
			$form_id = (int)$_GET['edit'];
			$stmt = mysqli_prepare($MySQL, "SELECT * FROM news WHERE id = ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "i", $form_id);
			mysqli_stmt_execute($stmt);
			$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
			if ($row) {
				$form_title = $row['title'];
				$form_description = $row['description'];
				$form_published = $row['is_published'];
				$form_category_id = ($row['category_id'] === null) ? 0 : (int)$row['category_id'];
				$form_picture = $row['picture'];
			}
		}
		print '
		<h2>Uredi novost</h2>';
		if ($form_error != '') { print '<p>' . htmlspecialchars($form_error) . '</p>'; }
		if ($form_picture != '') {
			print '
			<div class="news">
				<img src="img/news/' . htmlspecialchars($form_picture) . '" alt="' . htmlspecialchars($form_title) . '">
			</div>';
		}
		print '
		<form action="index.php?menu=7&amp;action=2" id="news_form_edit" name="news_form_edit" method="POST" enctype="multipart/form-data">
			<input type="hidden" name="_action_" value="edit_news">
			<input type="hidden" name="edit" value="' . $form_id . '">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="title">Naslov *</label>
			<input type="text" id="title" name="title" value="' . htmlspecialchars($form_title) . '" placeholder="Naslov novosti.." required>

			<label for="category_id">Kategorija</label>
			<select id="category_id" name="category_id">
				<option value="">-- Bez kategorije --</option>';
				foreach ($category_options as $opt) {
					$suffix = ($opt['is_active'] == 0) ? ' (neaktivna)' : '';
					print '
				<option value="' . $opt['id'] . '"';
					if ($form_category_id == $opt['id']) { print ' selected'; }
					print '>' . htmlspecialchars($opt['label'] . $suffix) . '</option>';
				}
			print '
			</select>

			<label for="description">Sadržaj *</label>
			<textarea id="description" name="description" placeholder="Sadržaj novosti.." style="height:200px" required>' . htmlspecialchars($form_description) . '</textarea>

			<label for="picture">Slika <small>(ostavite prazno ako ne mijenjate sliku)</small></label>
			<input type="file" id="picture" name="picture">

			<label>Objavljeno:</label><br>
			<input type="radio" name="is_published" value="1"'; if ($form_published == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
			<input type="radio" name="is_published" value="0"'; if ($form_published == 0) { print ' checked'; } print '> Ne

			<hr>

			<input type="submit" value="Spremi">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	# Delete confirmation
	else if (isset($_GET['delete']) && $_GET['delete'] != '') {
		$delete_id = (int)$_GET['delete'];
		$stmt = mysqli_prepare($MySQL, "SELECT title FROM news WHERE id = ? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $delete_id);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
		print '
		<h2>Brisanje novosti</h2>
		<p>Želite li obrisati novost ' . htmlspecialchars($row['title']) . '?</p>
		<form action="index.php?menu=7&amp;action=2" method="POST">
			<input type="hidden" name="delete" value="' . $delete_id . '">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">
			<input type="submit" value="Obriši">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	# News list
	else {
		print '
		<h2>Popis novosti</h2>
		<div id="news">
			<table>
				<thead>
					<tr>
						<th width="16"></th>
						<th width="16"></th>
						<th width="16"></th>
						<th>Naslov</th>
						<th>Kategorija</th>
						<th>Sadržaj</th>
						<th>Datum</th>
						<th width="16"></th>
					</tr>
				</thead>
				<tbody>';
				$query = "SELECT news.*, categories.name AS category_name FROM news LEFT JOIN categories ON news.category_id = categories.id ORDER BY news.published_at DESC, news.id DESC";
				$result = mysqli_query($MySQL, $query);
				while ($row = mysqli_fetch_array($result)) {
					$cat_name = ($row['category_name'] != '') ? $row['category_name'] : '—';
					print '
					<tr>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;id=' . $row['id'] . '"><img src="img/user.png" alt="pregled"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;edit=' . $row['id'] . '"><img src="img/edit.png" alt="uredi"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;delete=' . $row['id'] . '"><img src="img/delete.png" alt="obriši"></a></td>
						<td>' . htmlspecialchars($row['title']) . '</td>
						<td>' . htmlspecialchars($cat_name) . '</td>
						<td>';
						if (strlen(strip_tags($row['description'])) > 160) {
							echo htmlspecialchars(substr(strip_tags($row['description']), 0, 160)) . '...';
						} else {
							echo htmlspecialchars(strip_tags($row['description']));
						}
						print '
						</td>
						<td>' . pickerDateToMysql($row['published_at']) . '</td>
						<td>';
							if ($row['is_published'] == 0) { print '<img src="img/inactive.png" alt="arhivirano" title="arhivirano">'; }
							else { print '<img src="img/active.png" alt="objavljeno" title="objavljeno">'; }
						print '
						</td>
					</tr>';
				}
			print '
				</tbody>
			</table>
			<a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;add=true" class="AddLink">Dodaj novost</a>
		</div>';
	}
?>
