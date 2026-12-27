<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$all_categories = getCategoriesMap($MySQL, false);

	$form_mode = '';
	$form_error = '';
	$form_id = 0;
	$form_name = '';
	$form_slug = '';
	$form_parent_id = 0;
	$form_active = 1;

	# Add or edit category
	if (isset($_POST['_action_']) && ($_POST['_action_'] == 'add_category' || $_POST['_action_'] == 'edit_category')) {
		$is_edit = ($_POST['_action_'] == 'edit_category');
		if ($is_edit && isset($_POST['edit'])) { $form_id = (int)$_POST['edit']; }
		$form_name = trim($_POST['name']);
		$raw_slug = isset($_POST['slug']) ? trim($_POST['slug']) : '';
		$form_slug = ($raw_slug != '') ? makeSlug($raw_slug) : makeSlug($form_name);
		$form_parent_id = (isset($_POST['parent_id']) && $_POST['parent_id'] !== '') ? (int)$_POST['parent_id'] : 0;
		$form_active = (isset($_POST['is_active']) && $_POST['is_active'] == '1') ? 1 : 0;

		if (!checkCsrf()) {
			$form_error = 'Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.';
		}
		else if ($is_edit && !isset($all_categories[$form_id])) {
			$form_error = 'Tražena kategorija ne postoji.';
		}
		else if ($form_name == '' || mb_strlen($form_name) > 100) {
			$form_error = 'Unesite naziv kategorije (najviše 100 znakova).';
		}
		else if ($form_slug == '' || mb_strlen($form_slug) > 120) {
			$form_error = 'Unesite ispravan slug kategorije (najviše 120 znakova).';
		}
		else if ($form_parent_id > 0 && !isset($all_categories[$form_parent_id])) {
			$form_error = 'Odabrana nadređena kategorija ne postoji.';
		}
		else if ($is_edit && $form_parent_id == $form_id) {
			$form_error = 'Kategorija ne može biti sama sebi nadređena.';
		}
		else if ($is_edit && $form_parent_id > 0 && in_array($form_parent_id, getCategoryDescendantIds($all_categories, $form_id))) {
			$form_error = 'Odabrana nadređena kategorija stvara kružnu vezu u hijerarhiji.';
		}
		else {
			$stmt = mysqli_prepare($MySQL, "SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1");
			mysqli_stmt_bind_param($stmt, "si", $form_slug, $form_id);
			mysqli_stmt_execute($stmt);
			$slug_row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));
			if ($slug_row) {
				$form_error = 'Kategorija s tim slugom već postoji. Unesite drugi naziv ili slug.';
			}
		}

		if ($form_error == '') {
			$parent_param = ($form_parent_id > 0) ? $form_parent_id : null;
			if ($is_edit) {
				$stmt = mysqli_prepare($MySQL, "UPDATE categories SET name = ?, slug = ?, parent_id = ?, is_active = ? WHERE id = ? LIMIT 1");
				mysqli_stmt_bind_param($stmt, "ssiii", $form_name, $form_slug, $parent_param, $form_active, $form_id);
				mysqli_stmt_execute($stmt);
				$_SESSION['message'] = '<p>Kategorija je spremljena.</p>';
			}
			else {
				$stmt = mysqli_prepare($MySQL, "INSERT INTO categories (name, slug, parent_id, is_active) VALUES (?, ?, ?, ?)");
				mysqli_stmt_bind_param($stmt, "ssii", $form_name, $form_slug, $parent_param, $form_active);
				mysqli_stmt_execute($stmt);
				$_SESSION['message'] = '<p>Kategorija je dodana.</p>';
			}
			header("Location: index.php?menu=7&action=4");
			exit;
		}
		else {
			if ($is_edit) { $form_mode = 'edit'; }
			else { $form_mode = 'add'; }
		}
	}

	# Delete category
	if (isset($_POST['delete']) && $_POST['delete'] != '') {
		$delete_id = (int)$_POST['delete'];
		if (!checkCsrf()) {
			$_SESSION['message'] = '<p>Sigurnosni token nije valjan. Osvježite stranicu i pokušajte ponovno.</p>';
		}
		else {
			$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM categories WHERE parent_id = ?");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$child_row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

			$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM news WHERE category_id = ?");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$news_row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

			if ($child_row['n'] > 0 || $news_row['n'] > 0) {
				$_SESSION['message'] = '<p>Kategorija se ne može obrisati jer sadrži potkategorije (' . (int)$child_row['n'] . ') ili dodijeljene članke (' . (int)$news_row['n'] . '). Najprije premjestite članke i potkategorije.</p>';
			}
			else {
				$stmt = mysqli_prepare($MySQL, "DELETE FROM categories WHERE id = ? LIMIT 1");
				mysqli_stmt_bind_param($stmt, "i", $delete_id);
				mysqli_stmt_execute($stmt);
				$_SESSION['message'] = '<p>Kategorija je obrisana.</p>';
			}
		}
		header("Location: index.php?menu=7&action=4");
		exit;
	}

	$tree_options = getCategoryTreeOptions($all_categories);

	# Add category form
	if ($form_mode == 'add' || ($form_mode == '' && isset($_GET['add']) && $_GET['add'] != '')) {
		print '
		<h2>Dodaj kategoriju</h2>';
		if ($form_error != '') { print '<p>' . htmlspecialchars($form_error) . '</p>'; }
		print '
		<form action="index.php?menu=7&amp;action=4" id="category_form" name="category_form" method="POST">
			<input type="hidden" name="_action_" value="add_category">
			<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

			<label for="name">Naziv *</label>
			<input type="text" id="name" name="name" value="' . htmlspecialchars($form_name) . '" placeholder="Naziv kategorije.." required>

			<label for="slug">Slug <small>(ostavite prazno za automatsko generiranje)</small></label>
			<input type="text" id="slug" name="slug" value="' . htmlspecialchars($form_slug) . '" placeholder="npr. sobno-bilje">

			<label for="parent_id">Nadređena kategorija</label>
			<select id="parent_id" name="parent_id">
				<option value="">-- Glavna kategorija --</option>';
				foreach ($tree_options as $opt) {
					print '
				<option value="' . $opt['id'] . '"';
					if ($form_parent_id == $opt['id']) { print ' selected'; }
					print '>' . htmlspecialchars($opt['label']) . '</option>';
				}
			print '
			</select>

			<label>Aktivna:</label><br>
			<input type="radio" name="is_active" value="1"'; if ($form_active == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
			<input type="radio" name="is_active" value="0"'; if ($form_active == 0) { print ' checked'; } print '> Ne

			<hr>

			<input type="submit" value="Spremi">
		</form>
		<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
	}
	# Edit category form
	else if ($form_mode == 'edit' || ($form_mode == '' && isset($_GET['edit']) && $_GET['edit'] != '')) {
		if ($form_mode == '') {
			$form_id = (int)$_GET['edit'];
			if (isset($all_categories[$form_id])) {
				$cat = $all_categories[$form_id];
				$form_name = $cat['name'];
				$form_slug = $cat['slug'];
				$form_parent_id = ($cat['parent_id'] === null) ? 0 : (int)$cat['parent_id'];
				$form_active = $cat['is_active'];
			}
		}
		if (!isset($all_categories[$form_id])) {
			print '
			<h2>Kategorija nije pronađena</h2>
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
		else {
			print '
			<h2>Uredi kategoriju</h2>';
			if ($form_error != '') { print '<p>' . htmlspecialchars($form_error) . '</p>'; }
			print '
			<form action="index.php?menu=7&amp;action=4" id="category_form_edit" name="category_form_edit" method="POST">
				<input type="hidden" name="_action_" value="edit_category">
				<input type="hidden" name="edit" value="' . $form_id . '">
				<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">

				<label for="name">Naziv *</label>
				<input type="text" id="name" name="name" value="' . htmlspecialchars($form_name) . '" placeholder="Naziv kategorije.." required>

				<label for="slug">Slug <small>(ostavite prazno za automatsko generiranje)</small></label>
				<input type="text" id="slug" name="slug" value="' . htmlspecialchars($form_slug) . '" placeholder="npr. sobno-bilje">

				<label for="parent_id">Nadređena kategorija</label>
				<select id="parent_id" name="parent_id">
					<option value="">-- Glavna kategorija --</option>';
					foreach ($tree_options as $opt) {
						print '
					<option value="' . $opt['id'] . '"';
						if ($form_parent_id == $opt['id']) { print ' selected'; }
						print '>' . htmlspecialchars($opt['label']) . '</option>';
					}
				print '
				</select>

				<label>Aktivna:</label><br>
				<input type="radio" name="is_active" value="1"'; if ($form_active == 1) { print ' checked'; } print '> Da &nbsp;&nbsp;
				<input type="radio" name="is_active" value="0"'; if ($form_active == 0) { print ' checked'; } print '> Ne

				<hr>

				<input type="submit" value="Spremi">
			</form>
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
	}
	# Delete confirmation
	else if (isset($_GET['delete']) && $_GET['delete'] != '') {
		$delete_id = (int)$_GET['delete'];
		if (!isset($all_categories[$delete_id])) {
			print '
			<h2>Kategorija nije pronađena</h2>
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
		else {
			$cat = $all_categories[$delete_id];
			$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM categories WHERE parent_id = ?");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$child_row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

			$stmt = mysqli_prepare($MySQL, "SELECT COUNT(*) AS n FROM news WHERE category_id = ?");
			mysqli_stmt_bind_param($stmt, "i", $delete_id);
			mysqli_stmt_execute($stmt);
			$news_row = mysqli_fetch_array(mysqli_stmt_get_result($stmt));

			print '
			<h2>Brisanje kategorije</h2>';
			if ($child_row['n'] > 0 || $news_row['n'] > 0) {
				print '
				<p>Kategorija <b>' . htmlspecialchars($cat['name']) . '</b> se ne može obrisati jer ima ' . (int)$child_row['n'] . ' potkategorija i ' . (int)$news_row['n'] . ' dodijeljenih članaka. Najprije premjestite članke i potkategorije u drugu kategoriju.</p>';
			}
			else {
				print '
				<p>Želite li obrisati kategoriju <b>' . htmlspecialchars($cat['name']) . '</b>?</p>
				<form action="index.php?menu=7&amp;action=4" method="POST">
					<input type="hidden" name="delete" value="' . $delete_id . '">
					<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf()) . '">
					<input type="submit" value="Obriši">
				</form>';
			}
			print '
			<p><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '">Natrag</a></p>';
		}
	}
	# Categories list
	else {
		$counts = array();
		$res_cnt = mysqli_query($MySQL, "SELECT category_id, COUNT(*) AS n FROM news WHERE category_id IS NOT NULL GROUP BY category_id");
		if ($res_cnt) {
			while ($c = mysqli_fetch_assoc($res_cnt)) {
				$counts[(int)$c['category_id']] = (int)$c['n'];
			}
		}

		print '
		<h2>Popis kategorija</h2>
		<div id="categories">
			<table>
				<thead>
					<tr>
						<th width="16"></th>
						<th width="16"></th>
						<th>Naziv</th>
						<th>Slug</th>
						<th>Nadređena kategorija</th>
						<th>Članci</th>
						<th width="16"></th>
					</tr>
				</thead>
				<tbody>';
				if (empty($tree_options)) {
					print '
					<tr>
						<td colspan="7">Trenutačno nema kategorija.</td>
					</tr>';
				}
				foreach ($tree_options as $row) {
					$parent_name = '—';
					if ($row['parent_id'] !== null && isset($all_categories[$row['parent_id']])) {
						$parent_name = $all_categories[$row['parent_id']]['name'];
					}
					$art_count = isset($counts[$row['id']]) ? $counts[$row['id']] : 0;
					print '
					<tr>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;edit=' . $row['id'] . '"><img src="img/edit.png" alt="uredi"></a></td>
						<td><a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;delete=' . $row['id'] . '"><img src="img/delete.png" alt="obriši"></a></td>
						<td>';
							if ($row['depth'] == 0) {
								print '<strong>' . htmlspecialchars($row['name']) . '</strong>';
							}
							else {
								print htmlspecialchars($row['label']);
							}
						print '</td>
						<td>' . htmlspecialchars($row['slug']) . '</td>
						<td>' . htmlspecialchars($parent_name) . '</td>
						<td>' . $art_count . '</td>
						<td>';
							if ($row['is_active'] == 0) { print '<img src="img/inactive.png" alt="neaktivna" title="neaktivna">'; }
							else { print '<img src="img/active.png" alt="aktivna" title="aktivna">'; }
						print '
						</td>
					</tr>';
				}
			print '
				</tbody>
			</table>
			<a href="index.php?menu=' . $menu . '&amp;action=' . $action . '&amp;add=true" class="AddLink">Dodaj kategoriju</a>
		</div>';
	}
?>
