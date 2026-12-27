<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	$public_categories = getCategoriesMap($MySQL, true);

	# Single article
	if (isset($action) && $action != '') {
		$stmt = mysqli_prepare($MySQL, "SELECT * FROM news WHERE id = ? AND is_published = 1 LIMIT 1");
		mysqli_stmt_bind_param($stmt, "i", $action);
		mysqli_stmt_execute($stmt);
		$result = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_array($result);

		if (!$row) {
			http_response_code(404);
			print '
			<h1>Članak nije pronađen</h1>
			<p>Traženi članak ne postoji ili je arhiviran.</p>
			<p><a href="index.php?menu=2">Povratak na novosti</a></p>';
		}
		else {
			if ($row['picture'] == '') { $picture = 'img/no-image.jpg'; }
			else { $picture = 'img/news/' . $row['picture']; }

			$cat_id = ($row['category_id'] !== null) ? (int)$row['category_id'] : 0;
			$cat_path = ($cat_id > 0 && isset($public_categories[$cat_id])) ? getCategoryPath($public_categories, $cat_id) : array();

			print '
			<div class="breadcrumb">
				<a href="index.php?menu=1">Početna</a> <span>/</span>
				<a href="index.php?menu=2">Novosti</a>';
				foreach ($cat_path as $crumb) {
					print ' <span>/</span> <a href="index.php?menu=2&amp;category=' . $crumb['id'] . '">' . htmlspecialchars($crumb['name']) . '</a>';
				}
				print ' <span>/</span> ' . htmlspecialchars($row['title']) . '
			</div>';

			print '
			<div class="news">
				<img src="' . htmlspecialchars($picture) . '" alt="' . htmlspecialchars($row['title']) . '" title="' . htmlspecialchars($row['title']) . '">';
				if (!empty($cat_path)) {
					$leaf = end($cat_path);
					print '
				<div class="news-category"><a href="index.php?menu=2&amp;category=' . $leaf['id'] . '">' . htmlspecialchars($leaf['name']) . '</a></div>';
				}
				print '
				<h2>' . htmlspecialchars($row['title']) . '</h2>
				' . cleanArticleHtml($row['description']) . '
				<time datetime="' . $row['published_at'] . '">' . pickerDateToMysql($row['published_at']) . '</time>
				<hr>
			</div>
			<p><a href="index.php?menu=2">Povratak na novosti</a></p>';
		}
	}
	# News list
	else {
		$category_filter = (isset($_GET['category']) && $_GET['category'] !== '') ? (int)$_GET['category'] : 0;
		$valid_filter = ($category_filter > 0 && isset($public_categories[$category_filter]));

		if ($valid_filter) {
			$cat_path = getCategoryPath($public_categories, $category_filter);
			print '
			<div class="breadcrumb">
				<a href="index.php?menu=1">Početna</a> <span>/</span>
				<a href="index.php?menu=2">Novosti</a>';
				$last_idx = count($cat_path) - 1;
				foreach ($cat_path as $idx => $crumb) {
					print ' <span>/</span> ';
					if ($idx == $last_idx) {
						print htmlspecialchars($crumb['name']);
					}
					else {
						print '<a href="index.php?menu=2&amp;category=' . $crumb['id'] . '">' . htmlspecialchars($crumb['name']) . '</a>';
					}
				}
			print '
			</div>';
		}

		print '<h1>Novosti</h1>';

		if (!empty($public_categories)) {
			$tree_categories = getCategoryTreeOptions($public_categories);
			print '
			<div class="category-filter" aria-label="Filtriranje novosti po kategorijama">
				<a href="index.php?menu=2" class="category-pill'; if ($category_filter == 0) { print ' active'; } print '">Sve novosti</a>';
				foreach ($tree_categories as $cat) {
					$cls = ($cat['depth'] == 0) ? 'category-pill' : 'category-subpill';
					if ($category_filter == $cat['id']) { $cls .= ' active'; }
					print '
				<a href="index.php?menu=2&amp;category=' . $cat['id'] . '" class="' . $cls . '">' . htmlspecialchars($cat['name']) . '</a>';
				}
			print '
			</div>';
		}

		if ($category_filter > 0 && !$valid_filter) {
			print '<p>Odabrana kategorija ne postoji ili nije aktivna.</p>';
			print '<p><a href="index.php?menu=2">Prikaži sve novosti</a></p>';
		}
		else {
			if ($valid_filter) {
				$filter_ids = getCategoryDescendantIds($public_categories, $category_filter);
				$placeholders = implode(',', array_fill(0, count($filter_ids), '?'));
				$types = str_repeat('i', count($filter_ids));
				$stmt = mysqli_prepare($MySQL, "SELECT * FROM news WHERE is_published = 1 AND category_id IN ($placeholders) ORDER BY published_at DESC, id DESC");
				mysqli_stmt_bind_param($stmt, $types, ...$filter_ids);
				mysqli_stmt_execute($stmt);
				$result = mysqli_stmt_get_result($stmt);
			}
			else {
				$query  = "SELECT * FROM news";
				$query .= " WHERE is_published = 1";
				$query .= " ORDER BY published_at DESC, id DESC";
				$result = mysqli_query($MySQL, $query);
			}

			if (mysqli_num_rows($result) == 0) {
				if ($valid_filter) {
					print '<p>Trenutačno nema objavljenih novosti u odabranoj kategoriji.</p>';
				}
				else {
					print '<p>Trenutačno nema objavljenih novosti.</p>';
				}
			}
			while($row = mysqli_fetch_array($result)) {
				if ($row['picture'] == '') { $picture = 'img/no-image.jpg'; }
				else { $picture = 'img/news/' . $row['picture']; }
				$row_cat_id = ($row['category_id'] !== null) ? (int)$row['category_id'] : 0;
				print '
				<div class="news">
					<img src="' . htmlspecialchars($picture) . '" alt="' . htmlspecialchars($row['title']) . '" title="' . htmlspecialchars($row['title']) . '">';
					if ($row_cat_id > 0 && isset($public_categories[$row_cat_id])) {
						print '
					<div class="news-category"><a href="index.php?menu=2&amp;category=' . $row_cat_id . '">' . htmlspecialchars($public_categories[$row_cat_id]['name']) . '</a></div>';
					}
					print '
					<h2><a href="index.php?menu=' . $menu . '&amp;action=' . $row['id'] . '">' . htmlspecialchars($row['title']) . '</a></h2>';
					echo '<div class="news-excerpt">' . htmlspecialchars(newsExcerpt($row['description'])) . '</div> ';
					echo '<a href="index.php?menu=' . $menu . '&amp;action=' . $row['id'] . '">Više</a>';
					print '
					<time datetime="' . $row['published_at'] . '">' . pickerDateToMysql($row['published_at']) . '</time>
					<hr>
				</div>';
			}
		}
	}
?>
