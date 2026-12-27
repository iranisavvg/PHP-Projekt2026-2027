-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: zeleni_kutak
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_parent` (`parent_id`),
  KEY `idx_categories_active` (`is_active`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Sobno bilje','sobno-bilje',NULL,1),(2,'Vrt i balkon','vrt-i-balkon',NULL,1),(3,'Tropske biljke','tropske-biljke',1,1),(4,'Sukulenti i kaktusi','sukulenti-i-kaktusi',1,1),(5,'Njega i presađivanje','njega-i-presadjivanje',1,1),(6,'Začinsko bilje','zacinsko-bilje',2,1),(7,'Sezonska njega','sezonska-njega',2,1),(9,'Orhideje','orhideje',1,1);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `country_code` varchar(2) DEFAULT NULL,
  `newsletter` tinyint(1) NOT NULL DEFAULT 0,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contact_country` (`country_code`),
  KEY `idx_contact_created` (`created_at`),
  CONSTRAINT `fk_contact_country` FOREIGN KEY (`country_code`) REFERENCES `countries` (`country_code`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES (1,'Marko','Kovačić','marko.kovacic@example.com','HR',1,'Pozdrav! Zanima me koje sobne biljke preporučujete za sjevernu stranu stana s manje dnevnog svjetla?','2026-12-23 18:32:32'),(2,'Petra','Novak','petra.novak@example.com','SI',0,'Odlični savjeti za presađivanje! Možete li napisati i vodič za njegu fikusa lyrata?','2026-12-23 18:32:32');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `countries`
--

DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `countries` (
  `country_code` varchar(2) NOT NULL,
  `country_name` varchar(100) NOT NULL,
  PRIMARY KEY (`country_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `countries`
--

LOCK TABLES `countries` WRITE;
/*!40000 ALTER TABLE `countries` DISABLE KEYS */;
INSERT INTO `countries` VALUES ('AT','Austrija'),('BA','Bosna i Hercegovina'),('DE','Njemačka'),('GB','Ujedinjeno Kraljevstvo'),('HR','Hrvatska'),('HU','Mađarska'),('IT','Italija'),('ME','Crna Gora'),('RS','Srbija'),('SI','Slovenija'),('US','Sjedinjene Američke Države');
/*!40000 ALTER TABLE `countries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` mediumtext NOT NULL,
  `picture` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `author_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_news_public` (`is_published`,`published_at`,`id`),
  KEY `idx_news_author` (`author_id`),
  KEY `idx_news_category` (`category_id`),
  CONSTRAINT `fk_news_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_news_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'Njega monstere: 5 savjeta za zdrave i bujne listove','<p><strong>Monstera deliciosa</strong> jedna je od najomiljenijih sobnih biljaka zahvaljujući prepoznatljivim razdijeljenim listovima i jednostavnoj prilagodbi životnom prostoru. Uz nekoliko osnovnih navika, ova tropska ljepotica može krasiti vaš dom godinama.</p><h2>Svjetlost i položaj u prostoriji</h2><p>Monstera najbolje uspijeva na svijetlom mjestu s puno <em>neizravnog svjetla</em>. Izravno podnevno sunce može oštetiti listove, dok će u pretamnom kutu biljka rasti sporije i stvarati manje proreza na novim listovima.</p><h3>Najvažnija pravila zalijevanja</h3><ul><li>Zalijevajte tek kada se gornjih 3 do 5 centimetara supstrata osuši na dodir.</li><li>Koristite odstajalu vodu sobne temperature i uvijek ispraznite višak vode iz podloška.</li><li>Tijekom proljeća i ljeta dodajte tekuće gnojivo za zelene biljke svaka dva do tri tjedna.</li></ul><blockquote>Zdravi, sjajni listovi najbolji su znak da monstera ima dovoljno svjetlosti i prozračan supstrat.</blockquote><p>Povremeno obrišite prašinu s listova vlažnom krpom kako bi biljka lakše obavljala fotosintezu i zadržala svjež izgled.</p>','monstera.jpg',1,'2026-12-18 10:30:00','2026-12-23 18:32:32','2026-12-24 19:03:04',1,3),(2,'Začinsko bilje na balkonu: kako uzgojiti bosiljak, ružmarin i mentu','<p>Vlastiti mali začinski vrt ne zahtijeva veliko dvorište — dovoljan je sunčan balkon ili šira prozorska daska. Svježi listovi bosiljka, ružmarina i mente obogaćuju svakodnevna jela i unose ugodan miris u dom.</p><h2>Odabir posuda i supstrata</h2><p>Svaka posuda mora imati drenažne otvore na dnu kako korijen ne bi stajao u vodi. Na dno stavite tanak sloj glinopora ili sitnog šljunka, a zatim kvalitetan, rahli supstrat za začinsko bilje.</p><ol><li><strong>Bosiljak</strong> voli toplinu, sunce i redovito zakidanje vrhova kako bi se grm razgranao.</li><li><strong>Ružmarin</strong> podnosi sušu i preferira pjeskovitu zemlju s puno sunca.</li><li><strong>Mentu</strong> sadite u zasebnu posudu jer se brzo širi podzemnim izdancima.</li></ol><p>Redovita berba potiče rast novih, aromatičnih izbojaka tijekom cijele sezone.</p>','zacinsko-bilje.jpg',1,'2026-12-14 14:15:00','2026-12-23 18:32:32','2026-12-24 19:03:04',1,6),(3,'Sukulenti za početnike: najčešće pogreške pri zalijevanju','<p>Sukulenti su izvrstan izbor za sve koji tek ulaze u svijet sobnog bilja. Njihovi mesnati listovi čuvaju zalihe vode, zbog čega puno lakše podnose povremeni zaborav nego prekomjerno zalijevanje.</p><h2>Zašto previše vode šteti sukulentima?</h2><p>Najčešći uzrok propadanja sukulenata je <strong>truljenje korijena</strong>. Kada zemlja ostane vlažna danima, korijen ostaje bez kisika, a donji listovi postaju mekani i prozirni.</p><ul><li>Koristite poseban supstrat za kaktuse i sukulente s dodatkom perlita ili kvarcnog pijeska.</li><li>Zimi smanjite zalijevanje na jednom u tri do četiri tjedna.</li><li>Osigurajte im najsvjetliji prozor u stanu kako se stabljike ne bi izduživale.</li></ul><p>Pratite jednostavnu metodu <em>natopi i osuši</em>: obilno zalijte biljku, a zatim pričekajte da se supstrat potpuno osuši prije sljedećeg zalijevanja.</p>','sukulenti.jpg',1,'2026-12-10 09:00:00','2026-12-23 18:32:32','2026-12-24 19:03:04',1,4),(4,'Proljetno presađivanje sobnog bilja korak po korak','<p>Kada korijenje počne izvirivati kroz drenažne otvore ili biljka naglo uspori rast, vrijeme je za presađivanje. Najbolji trenutak za ovaj postupak je početak proljeća, kada biljke ulaze u aktivnu fazu rasta.</p><h2>Kako odabrati novu posudu?</h2><p>Nova tegla treba biti samo <strong>2 do 4 centimetra šira</strong> od prethodne. Prevelika posuda zadržava previše vlage oko korijena i može usporiti razvoj biljke.</p><ol><li>Dan prije presađivanja lagano zalijte biljku kako biste lakše izvadili korijenovu balu.</li><li>Pažljivo uklonite staru, zbijenu zemlju i škarama odrežite oštećene dijelove korijena.</li><li>Na dno nove posude dodajte drenažni sloj i svježi supstrat, smjestite biljku u sredinu i lagano utisnite zemlju.</li></ol><blockquote>Nakon presađivanja izbjegavajte prihranu prva tri do četiri tjedna jer svježi supstrat već sadrži dovoljno hranjivih tvari.</blockquote><p>Biljku prvih nekoliko dana držite podalje od jakog sunca dok se korijen ne prilagodi novom okruženju.</p>','presadjivanje.jpg',1,'2026-12-05 16:45:00','2026-12-23 18:32:32','2026-12-24 19:03:04',1,5),(5,'Zimska priprema balkonskog bilja (arhivirani članak)','<p>Ovaj demonstracijski članak pohranjen je kao <strong>arhiviran</strong> kako bi se u CMS sučelju moglo testirati ponovno objavljivanje, dok na javnom dijelu vraća HTTP 404 status.</p><p>Prije prvih mrazeva osjetljive mediteranske vrste poput limuna i oleandra potrebno je unijeti u svijetli, hladniji prostor.</p>',NULL,0,'2026-11-20 11:00:00','2026-12-23 18:32:32','2026-12-24 19:03:04',1,7);
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `country_code` varchar(2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `can_access_cms` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_country` (`country_code`),
  CONSTRAINT `fk_users_country` FOREIGN KEY (`country_code`) REFERENCES `countries` (`country_code`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Ivana','Urednica','admin@zeleni-kutak.hr','admin','$2y$10$nxNXywx35EpQL6Vi5GyFAeFgzwpohPSnaAPqO/TGNu6R3kpiav55m','HR',1,1,'2026-12-23 18:32:32'),(2,'Ana','Horvat','ana.horvat@example.com','korisnik','$2y$10$e9/pCUbtjz9qf00gDhfhA.0w0/pWCrcBPQXrMXHVm2xihKy04HgO.','HR',1,0,'2026-12-23 18:32:32');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'zeleni_kutak'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-25 21:13:23
