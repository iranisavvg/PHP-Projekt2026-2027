<?php
	# Stop Hacking attempt
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	function pickerDateToMysql($pickerDate){
		$date = DateTime::createFromFormat('Y-m-d H:i:s', $pickerDate);
		return $date->format('d. m. Y H:i:s');
	}

	function csrf() {
		if (!isset($_SESSION['csrf'])) {
			$_SESSION['csrf'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['csrf'];
	}

	function checkCsrf() {
		if (!isset($_POST['csrf']) || !hash_equals(csrf(), $_POST['csrf'])) {
			return false;
		}
		return true;
	}

	function newsExcerpt($html) {
		$text = preg_replace('/<\/?(p|h2|h3|ul|ol|li|blockquote)\b[^>]*>/i', ' ', $html);
		$text = strip_tags($text);
		$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
		$text = trim(preg_replace('/\s+/u', ' ', $text));
		return $text;
	}

	function cleanArticleHtml($html) {
		$html = strip_tags($html, '<p><strong><em><h2><h3><ul><ol><li><blockquote>');
		$html = preg_replace('/<(\/?)(p|strong|em|h2|h3|ul|ol|li|blockquote)\b[^>]*>/i', '<$1$2>', $html);
		return $html;
	}

	function makeSlug($text) {
		$map = array(
			'č' => 'c', 'ć' => 'c', 'đ' => 'd', 'š' => 's', 'ž' => 'z',
			'Č' => 'c', 'Ć' => 'c', 'Đ' => 'd', 'Š' => 's', 'Ž' => 'z'
		);
		$text = strtr($text, $map);
		$text = mb_strtolower($text, 'UTF-8');
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		return trim($text, '-');
	}

	function getCategoriesMap($MySQL, $only_active = false) {
		$categories = array();
		$query = "SELECT id, name, slug, parent_id, is_active FROM categories";
		if ($only_active) {
			$query .= " WHERE is_active = 1";
		}
		$query .= " ORDER BY (parent_id IS NOT NULL), name ASC, id ASC";
		$result = mysqli_query($MySQL, $query);
		if ($result) {
			while ($row = mysqli_fetch_assoc($result)) {
				$row['id'] = (int)$row['id'];
				$row['parent_id'] = ($row['parent_id'] === null) ? null : (int)$row['parent_id'];
				$row['is_active'] = (int)$row['is_active'];
				$categories[$row['id']] = $row;
			}
		}
		if ($only_active) {
			$changed = true;
			while ($changed) {
				$changed = false;
				foreach ($categories as $id => $cat) {
					if ($cat['parent_id'] !== null && !isset($categories[$cat['parent_id']])) {
						unset($categories[$id]);
						$changed = true;
					}
				}
			}
		}
		return $categories;
	}

	function getCategoryTreeOptions($categories, $parent_id = null, $depth = 0, $visited = array()) {
		$options = array();
		foreach ($categories as $cat) {
			$cat_parent = $cat['parent_id'];
			if ($cat_parent === $parent_id && !isset($visited[$cat['id']])) {
				$visited[$cat['id']] = true;
				$cat['depth'] = $depth;
				$cat['label'] = str_repeat('— ', $depth) . $cat['name'];
				$options[] = $cat;
				$children = getCategoryTreeOptions($categories, $cat['id'], $depth + 1, $visited);
				foreach ($children as $child) {
					$options[] = $child;
				}
			}
		}
		return $options;
	}

	function getCategoryDescendantIds($categories, $category_id) {
		$category_id = (int)$category_id;
		$ids = array($category_id);
		$visited = array($category_id => true);
		$queue = array($category_id);
		while (!empty($queue)) {
			$current = array_shift($queue);
			foreach ($categories as $cat) {
				if ($cat['parent_id'] === $current && !isset($visited[$cat['id']])) {
					$visited[$cat['id']] = true;
					$ids[] = $cat['id'];
					$queue[] = $cat['id'];
				}
			}
		}
		return $ids;
	}

	function getCategoryPath($categories, $category_id) {
		$path = array();
		$visited = array();
		$current = (int)$category_id;
		while ($current > 0 && isset($categories[$current]) && !isset($visited[$current])) {
			$visited[$current] = true;
			$path[] = $categories[$current];
			$current = ($categories[$current]['parent_id'] === null) ? 0 : (int)$categories[$current]['parent_id'];
		}
		return array_reverse($path);
	}
?>
