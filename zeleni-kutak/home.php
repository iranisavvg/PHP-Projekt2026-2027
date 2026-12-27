<?php
	if(!defined('__APP__')) {
		die("Hacking attempt");
	}

	print '
	<h1>Zeleni kutak - sobno bilje i vrtlarstvo</h1>
	<figure>
		<img src="img/home-biljke.jpg" alt="Sobno bilje" title="Sobno bilje">
		<figcaption>Zeleni kutak donosi savjete za njegu sobnog bilja i uzgoj na balkonu.</figcaption>
	</figure>
	<p>Dobrodošli na portal Zeleni kutak. Ovdje dijelimo praktične savjete za njegu sobnih biljaka, presađivanje i uzgoj začinskog bilja.</p>
	<p>U rubrici <a href="index.php?menu=2">Novosti</a> pronaći ćete članke o monsteri, sukulentima, začinskom bilju i proljetnom presađivanju.</p>
	<p>Ako imate pitanje o svojoj biljci, javite nam se putem stranice <a href="index.php?menu=3">Kontakt</a>.</p>
	<p>Društvene mreže:<br>
		<a href="https://www.linkedin.com/" target="_blank"><img src="img/linkedin.svg" alt="Linkedin" title="Linkedin" style="width:24px; margin-top:0.4em"></a>
		<a href="https://www.facebook.com/" target="_blank"><img src="img/facebook.svg" alt="Facebook" title="Facebook" style="width:24px; margin-top:0.4em"></a>
		<a href="https://www.instagram.com/" target="_blank"><img src="img/instagram.svg" alt="Instagram" title="Instagram" style="width:24px; margin-top:0.4em"></a>
	</p>';

	print '<h2 style="clear:both">Najnovije novosti</h2>';
	$query  = "SELECT * FROM news";
	$query .= " WHERE is_published = 1";
	$query .= " ORDER BY published_at DESC, id DESC";
	$query .= " LIMIT 3";
	$result = mysqli_query($MySQL, $query);
	if (mysqli_num_rows($result) == 0) {
		print '<p>Trenutačno nema objavljenih novosti.</p>';
	}
	while($row = mysqli_fetch_array($result)) {
		if ($row['picture'] == '') { $picture = 'img/no-image.jpg'; }
		else { $picture = 'img/news/' . $row['picture']; }
		print '
		<div class="news">
			<img src="' . htmlspecialchars($picture) . '" alt="' . htmlspecialchars($row['title']) . '" title="' . htmlspecialchars($row['title']) . '">
			<h2><a href="index.php?menu=2&amp;action=' . $row['id'] . '">' . htmlspecialchars($row['title']) . '</a></h2>';
			echo '<div class="news-excerpt">' . htmlspecialchars(newsExcerpt($row['description'])) . '</div> ';
			echo '<a href="index.php?menu=2&amp;action=' . $row['id'] . '">Više</a>';
			print '
			<time datetime="' . $row['published_at'] . '">' . pickerDateToMysql($row['published_at']) . '</time>
			<hr>
		</div>';
	}
?>