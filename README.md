Zeleni kutak — portal o sobnom bilju i vrtlarstvu

1. Naziv i opis
Zeleni Kutak je web-aplikacija izrađena kao projektni zadatak za kolegij PHP programiranje. Aplikacija povezuje HTML5, CSS3, PHP i relacijsku bazu podataka (MySQL / MariaDB) te se sastoji od javnog dijela za posjetitelje i zaštićenog administracijskog sučelja (CMS) za upravljanje sadržajem.
Tema portala je uzgoj i njega sobnog i balkonskog bilja. Ciljani korisnici su početnici i ljubitelji sobnog bilja koji žele čitati savjete i članke filtrirane po kategorijama, kao i urednici koji putem CMS-a dodaju, uređuju, arhiviraju i brišu sadržaj.
2. Autor
Autorica: Ivana Ran isavljevic
Kolegij: PHP 
Doprinos: samostalna izrada strukture aplikacije, dizajna, baze podataka, javnog dijela, CMS-a, nadogradnje kategorija i potkategorija te dokumentacije i testiranja.
3. Tehnologije
- Poslužitelj i razvojno okruženje: XAMPP (Apache)
- Backend: PHP 8.2 (proširenje `mysqli`, sesije)
- Baza podataka: MariaDB 10.4 / MySQL (`InnoDB`, skup znakova `utf8mb4` / `utf8mb4_unicode_ci`)
- Frontend: HTML5, CSS3 (responzivni prikaz bez vanjskih okvira poput Bootstrapa), JavaScript (hamburger izbornik za mobilni prikaz)
- Verzioniranje: Git i GitHub
4. Instalacija
1. Preuzmite repozitorij kao ZIP arhivu (Code → Download ZIP) i raspakirajte ga.
2. Kopirajte mapu projekta u `C:\xampp\htdocs\zeleni-kutak\` (ili drugu web-mapu vašeg lokalnog poslužitelja).
3. U XAMPP Control Panelu pokrenite Apache i MySQL.
4. Uvezite bazu podataka prema uputama u sljedećem odjeljku.
5. Otvorite aplikaciju u pregledniku na adresi:
   `http://localhost/zeleni-kutak/`
5. Baza podataka
Projekt koristi relacijsku bazu `zeleni_kutak` sa skupom znakova `utf8mb4` radi ispravnog prikaza hrvatskih znakova.
Uvoz baze:
1. Otvorite phpMyAdmin (`http://localhost/phpmyadmin`).
2. Izradite novu bazu podataka naziva `zeleni_kutak` (Collation: utf8mb4_unicode_ci).
3. Otvorite karticu Import i uvezite datoteku `sql/zeleni_kutak.sql` (sadrži strukturu tablica i početne demonstracijske podatke).

Model baze (tablice i veze)
- **`countries`** (`country_code` PK, `country_name`) — popis država za registraciju, kontakt i korisničke profile.
- **`users`** (`id` PK, `firstname`, `lastname`, `email` UNIQUE, `username` UNIQUE, `password_hash`, `country_code` FK → `countries.country_code`, `is_active`, `can_access_cms`, `created_at`) — korisnički računi i CMS ovlasti.
- **`categories`** (`id` PK, `name`, `slug` UNIQUE, `parent_id` FK → `categories.id`, `is_active`) — hijerarhija glavnih kategorija i potkategorija (samoreferencirajuća veza).
- **`news`** (`id` PK, `title`, `description`, `picture`, `is_published`, `published_at`, `author_id` FK → `users.id`, `category_id` FK → `categories.id`) — novosti/članci.
- **`contact_messages`** (`id` PK, `firstname`, `lastname`, `email`, `country_code` FK → `countries.country_code`, `newsletter`, `message`, `created_at`) — spremljeni kontaktni upiti posjetitelja.

**Pravila brisanja povezanih zapisa:**
- Brisanjem korisnika koji je autor članaka članci ostaju u bazi, a polje `news.author_id` postavlja se na `NULL` (`ON DELETE SET NULL`).
- Brisanje kategorije koja ima podređene potkategorije ili povezane članke je onemogućeno na razini aplikacije i baze.
- Posljednjeg aktivnog korisnika s pravom pristupa CMS-u (`can_access_cms = 1`) nije moguće obrisati, deaktivirati niti mu oduzeti CMS ovlasti.

6. Konfiguracija
Povezivanje na bazu definirano je u datoteci `dbconn.php`. Za lokalno XAMPP okruženje zadane postavke su:

- **Host:** `localhost`
- **Korisnik:** `root`
- **Lozinka:** prazna (`""`)
- **Baza:** `zeleni_kutak`

Ako vaše lokalno okruženje koristi druge pristupne podatke, prilagodite parametre u `dbconn.php` (bez objavljivanja stvarnih produkcijskih lozinki u javni repozitorij).

7. Testni pristup

U bazi (`sql/zeleni_kutak.sql`) pripremljeni su lokalni demonstracijski računi za provjeru rada aplikacije (svi podaci su izmišljeni):

- **CMS administrator (`can_access_cms = 1`):**
  - Korisničko ime: `admin`
  - Lozinka: `admin1234`
- **Običan registrirani korisnik (`can_access_cms = 0`, bez pristupa CMS-u):**
  - Korisničko ime: `korisnik`
  - Lozinka: `korisnik1234`

Novi korisnici mogu se registrirati putem stranice **Registracija** (`index.php?menu=5`); novi račun zadano nema pristup CMS-u (`can_access_cms = 0`). Pristup administraciji naknadno može dodijeliti samo postojeći administrator putem **Admin → Korisnici → Uredi** ili izravno u bazi podataka.

8. Funkcionalnosti

Javni dio:
- **Početna (`index.php?menu=1`):** uvodni banner, naslov, tri odlomka o portalu, tematska fotografija i poveznice na društvene mreže (Facebook, LinkedIn, Instagram).
- **Novosti (`index.php?menu=2`):** prikaz objavljenih članaka iz baze poredanih od najnovijih prema najstarijima, kartice sa slikom, čistim sažetkom ograničenim CSS-om na 3 retka (`line-clamp`), datumom objave, oznakom kategorije i gumbom **Više**.
- **Prikaz članka (`index.php?menu=2&action=ID`):** cijeli formatirani članak, breadcrumb navigacija i poveznica **Povratak na novosti**. Za nepostojeći ili arhivirani članak vraća se poruka i HTTP status `404`.
- **Kontakt (`index.php?menu=3`):** kontakt podaci, interaktivna Google karta (Botanički vrt PMF-a u Zagrebu, Marulićev trg 9a) i kontakt obrazac s provjerom podataka i spremanjem upita u bazu (`contact_messages`).
- **O nama (`index.php?menu=4`):** naslov, podnaslov, opis portala, fotografija i ugrađeni YouTube video vodič s opisnim `title` atributom.
- **Registracija, prijava i odjava (`menu=5`, `menu=6`, `signout.php`):** provjera unosa na poslužitelju, jedinstvenost korisničkog imena i e-maila, hashiranje lozinki i sigurno upravljanje sesijom.

Administracija (CMS — `index.php?menu=7`)
- **Novosti:** dodavanje, pregled (uključujući arhivirane), uređivanje, arhiviranje/ponovno objavljivanje i brisanje s potvrdom. Pri uređivanju bez odabira nove slike postojeća slika ostaje sačuvana; prijenos slike provjerava format (JPG, PNG, GIF) i veličinu (do 5 MB).
- **Korisnici:** pregled, uređivanje osnovnih podataka, aktivacija/deaktivacija računa i dodjela/oduzimanje pristupa CMS-u, bez prikaza lozinki ili hash zapisa.
- **Kontakt upiti:** pregled i upravljanje porukama poslanim putem kontakt obrasca.
- **Kategorije:** upravljanje kategorijama i potkategorijama (opisano u odjeljku Nadogradnje).

Sigurnost
- Parametrizirani SQL upiti (`mysqli_prepare` / `mysqli_stmt_bind_param`).
- Pohrana lozinki pomoću `password_hash()` i provjera pomoću `password_verify()`.
- CSRF zaštita na svim obrascima (`random_bytes` + `hash_equals`).
- Zaštita od XSS-a (`htmlspecialchars()` za tekstualne izlaze i filtriranje dopuštenih HTML oznaka u člancima putem `cleanArticleHtml()`).
- Zabrana izravnog pristupa uključenim PHP datotekama (`define('__APP__', TRUE)`) i `.htaccess` zaštita mape za učitane slike (`img/news/`).
- Provjera ovlasti na poslužitelju za svaki zaštićeni prikaz i radnju te PRG obrazac (preusmjeravanje nakon spremanja).

9. Nadogradnje
Implementirana je nadogradnja **Kategorije i potkategorije** (točka 11 uputa):

- **CMS upravljanje (`Admin → Kategorije`):** dodavanje, uređivanje, aktivacija/deaktivacija i brisanje glavnih kategorija i potkategorija uz automatsko generiranje `slug` vrijednosti i sprječavanje kružnih veza u hijerarhiji.
- **Zaštita integriteta:** sustav sprječava brisanje kategorije koja ima podređene potkategorije ili pridružene članke.
- **Pridruživanje novostima:** svaki članak u CMS-u može se povezati s kategorijom ili potkategorijom.
- **Javno filtriranje i navigacija:** na stranici **Novosti** posjetitelji mogu filtrirati članke po glavnoj kategoriji (prikazuje i članke iz svih njezinih potkategorija) ili po pojedinoj potkategoriji, uz prikaz `breadcrumb` putanje.

10. Testiranje

Okruženje
- Windows (XAMPP: Apache, PHP 8.2.12, MariaDB 10.4.32)
- Preglednici: Mozilla Firefox i Microsoft Edge
- Testirane širine zaslona: široki prikaz (`1440 px`) i mobilni prikaz (`390 px`, uključujući hamburger izbornik)

Provjereni scenariji
- Javni prikaz svih stranica, prikaz hrvatskih znakova (`č, ć, đ, š, ž`), sažeci u 3 retka i povratak na popis novosti.
- HTTP `404` status i poruka za nepostojeći ID (`action=999`) i za arhivirani članak (`action=5`).
- Slanje kontakt obrasca, validacija polja i provjera spremljene poruke u `Admin → Kontakt upiti`.
- Registracija novog korisnika, neuspješna prijava s pogrešnom lozinkom, prijava običnog korisnika i odbijanje izravnog pristupa `index.php?menu=7`.
- CMS CRUD nad novostima (prijenos slike, čuvanje postojeće slike pri uređivanju, arhiviranje, brisanje) i zaštita nakon odjave.
- Nadogradnja kategorija: dodavanje potkategorije, filtriranje novosti po glavnoj i potkategoriji te odbijanje brisanja glavne kategorije koja ima potkategorije.

Poznata ograničenja
- U pojedinim verzijama Chromium preglednika (Chrome/Edge 159) unutar DevTools mobilne emulacije pri gustoći prikaza `DPR = 3` na Windowsu sa 125% skaliranjem postoji poznati bug preglednika pri iscrtavanju `iframe` elemenata s vanjskih domena (Google Maps, YouTube). Na stvarnom mobilnom uređaju, pri sužavanju prozora preglednika te u Firefox Responsive Design Modeu oba ugrađena okvira prikazuju se u punoj širini.

11. Snimke zaslona i video demonstracija

- Snimke zaslona javnog dijela i CMS-a nalaze se u mapi `Zeleni Kutak-screenshots/`.
- Video demonstracija aplikacije: `Zeleni kutak — portal o sobnom bilju i vrtlarstvu
1. Naziv i opis
Zeleni Kutak je web-aplikacija izrađena kao projektni zadatak za kolegij PHP programiranje. Aplikacija povezuje HTML5, CSS3, PHP i relacijsku bazu podataka (MySQL / MariaDB) te se sastoji od javnog dijela za posjetitelje i zaštićenog administracijskog sučelja (CMS) za upravljanje sadržajem.
Tema portala je uzgoj i njega sobnog i balkonskog bilja. Ciljani korisnici su početnici i ljubitelji sobnog bilja koji žele čitati savjete i članke filtrirane po kategorijama, kao i urednici koji putem CMS-a dodaju, uređuju, arhiviraju i brišu sadržaj.
2. Autor
Autorica: Ivana Ranisavljevic
Kolegij: PHP 
Doprinos: samostalna izrada strukture aplikacije, dizajna, baze podataka, javnog dijela, CMS-a, nadogradnje kategorija i potkategorija te dokumentacije i testiranja.
3. Tehnologije
- Poslužitelj i razvojno okruženje: XAMPP (Apache)
- Backend: PHP 8.2 (proširenje `mysqli`, sesije)
- Baza podataka: MariaDB 10.4 / MySQL (`InnoDB`, skup znakova `utf8mb4` / `utf8mb4_unicode_ci`)
- Frontend: HTML5, CSS3 (responzivni prikaz bez vanjskih okvira poput Bootstrapa), JavaScript (hamburger izbornik za mobilni prikaz)
- Verzioniranje: Git i GitHub
4. Instalacija
1. Preuzmite repozitorij kao ZIP arhivu (Code → Download ZIP) i raspakirajte ga.
2. Kopirajte mapu projekta u `C:\xampp\htdocs\zeleni-kutak\` (ili drugu web-mapu vašeg lokalnog poslužitelja).
3. U XAMPP Control Panelu pokrenite Apache i MySQL.
4. Uvezite bazu podataka prema uputama u sljedećem odjeljku.
5. Otvorite aplikaciju u pregledniku na adresi:
   `http://localhost/zeleni-kutak/`
5. Baza podataka
Projekt koristi relacijsku bazu `zeleni_kutak` sa skupom znakova `utf8mb4` radi ispravnog prikaza hrvatskih znakova.
Uvoz baze:
1. Otvorite phpMyAdmin (`http://localhost/phpmyadmin`).
2. Izradite novu bazu podataka naziva `zeleni_kutak` (Collation: utf8mb4_unicode_ci).
3. Otvorite karticu Import i uvezite datoteku `sql/zeleni_kutak.sql` (sadrži strukturu tablica i početne demonstracijske podatke).

Model baze (tablice i veze)
- **`countries`** (`country_code` PK, `country_name`) — popis država za registraciju, kontakt i korisničke profile.
- **`users`** (`id` PK, `firstname`, `lastname`, `email` UNIQUE, `username` UNIQUE, `password_hash`, `country_code` FK → `countries.country_code`, `is_active`, `can_access_cms`, `created_at`) — korisnički računi i CMS ovlasti.
- **`categories`** (`id` PK, `name`, `slug` UNIQUE, `parent_id` FK → `categories.id`, `is_active`) — hijerarhija glavnih kategorija i potkategorija (samoreferencirajuća veza).
- **`news`** (`id` PK, `title`, `description`, `picture`, `is_published`, `published_at`, `author_id` FK → `users.id`, `category_id` FK → `categories.id`) — novosti/članci.
- **`contact_messages`** (`id` PK, `firstname`, `lastname`, `email`, `country_code` FK → `countries.country_code`, `newsletter`, `message`, `created_at`) — spremljeni kontaktni upiti posjetitelja.

**Pravila brisanja povezanih zapisa:**
- Brisanjem korisnika koji je autor članaka članci ostaju u bazi, a polje `news.author_id` postavlja se na `NULL` (`ON DELETE SET NULL`).
- Brisanje kategorije koja ima podređene potkategorije ili povezane članke je onemogućeno na razini aplikacije i baze.
- Posljednjeg aktivnog korisnika s pravom pristupa CMS-u (`can_access_cms = 1`) nije moguće obrisati, deaktivirati niti mu oduzeti CMS ovlasti.

6. Konfiguracija
Povezivanje na bazu definirano je u datoteci `dbconn.php`. Za lokalno XAMPP okruženje zadane postavke su:

- **Host:** `localhost`
- **Korisnik:** `root`
- **Lozinka:** prazna (`""`)
- **Baza:** `zeleni_kutak`

Ako vaše lokalno okruženje koristi druge pristupne podatke, prilagodite parametre u `dbconn.php` (bez objavljivanja stvarnih produkcijskih lozinki u javni repozitorij).

7. Testni pristup

U bazi (`sql/zeleni_kutak.sql`) pripremljeni su lokalni demonstracijski računi za provjeru rada aplikacije (svi podaci su izmišljeni):

- **CMS administrator (`can_access_cms = 1`):**
  - Korisničko ime: `admin`
  - Lozinka: `admin1234`
- **Običan registrirani korisnik (`can_access_cms = 0`, bez pristupa CMS-u):**
  - Korisničko ime: `korisnik`
  - Lozinka: `korisnik1234`

Novi korisnici mogu se registrirati putem stranice **Registracija** (`index.php?menu=5`); novi račun zadano nema pristup CMS-u (`can_access_cms = 0`). Pristup administraciji naknadno može dodijeliti samo postojeći administrator putem **Admin → Korisnici → Uredi** ili izravno u bazi podataka.

8. Funkcionalnosti

Javni dio:
- **Početna (`index.php?menu=1`):** uvodni banner, naslov, tri odlomka o portalu, tematska fotografija i poveznice na društvene mreže (Facebook, LinkedIn, Instagram).
- **Novosti (`index.php?menu=2`):** prikaz objavljenih članaka iz baze poredanih od najnovijih prema najstarijima, kartice sa slikom, čistim sažetkom ograničenim CSS-om na 3 retka (`line-clamp`), datumom objave, oznakom kategorije i gumbom **Više**.
- **Prikaz članka (`index.php?menu=2&action=ID`):** cijeli formatirani članak, breadcrumb navigacija i poveznica **Povratak na novosti**. Za nepostojeći ili arhivirani članak vraća se poruka i HTTP status `404`.
- **Kontakt (`index.php?menu=3`):** kontakt podaci, interaktivna Google karta (Botanički vrt PMF-a u Zagrebu, Marulićev trg 9a) i kontakt obrazac s provjerom podataka i spremanjem upita u bazu (`contact_messages`).
- **O nama (`index.php?menu=4`):** naslov, podnaslov, opis portala, fotografija i ugrađeni YouTube video vodič s opisnim `title` atributom.
- **Registracija, prijava i odjava (`menu=5`, `menu=6`, `signout.php`):** provjera unosa na poslužitelju, jedinstvenost korisničkog imena i e-maila, hashiranje lozinki i sigurno upravljanje sesijom.

Administracija (CMS — `index.php?menu=7`)
- **Novosti:** dodavanje, pregled (uključujući arhivirane), uređivanje, arhiviranje/ponovno objavljivanje i brisanje s potvrdom. Pri uređivanju bez odabira nove slike postojeća slika ostaje sačuvana; prijenos slike provjerava format (JPG, PNG, GIF) i veličinu (do 5 MB).
- **Korisnici:** pregled, uređivanje osnovnih podataka, aktivacija/deaktivacija računa i dodjela/oduzimanje pristupa CMS-u, bez prikaza lozinki ili hash zapisa.
- **Kontakt upiti:** pregled i upravljanje porukama poslanim putem kontakt obrasca.
- **Kategorije:** upravljanje kategorijama i potkategorijama (opisano u odjeljku Nadogradnje).

Sigurnost
- Parametrizirani SQL upiti (`mysqli_prepare` / `mysqli_stmt_bind_param`).
- Pohrana lozinki pomoću `password_hash()` i provjera pomoću `password_verify()`.
- CSRF zaštita na svim obrascima (`random_bytes` + `hash_equals`).
- Zaštita od XSS-a (`htmlspecialchars()` za tekstualne izlaze i filtriranje dopuštenih HTML oznaka u člancima putem `cleanArticleHtml()`).
- Zabrana izravnog pristupa uključenim PHP datotekama (`define('__APP__', TRUE)`) i `.htaccess` zaštita mape za učitane slike (`img/news/`).
- Provjera ovlasti na poslužitelju za svaki zaštićeni prikaz i radnju te PRG obrazac (preusmjeravanje nakon spremanja).

9. Nadogradnje
Implementirana je nadogradnja **Kategorije i potkategorije** (točka 11 uputa):

- **CMS upravljanje (`Admin → Kategorije`):** dodavanje, uređivanje, aktivacija/deaktivacija i brisanje glavnih kategorija i potkategorija uz automatsko generiranje `slug` vrijednosti i sprječavanje kružnih veza u hijerarhiji.
- **Zaštita integriteta:** sustav sprječava brisanje kategorije koja ima podređene potkategorije ili pridružene članke.
- **Pridruživanje novostima:** svaki članak u CMS-u može se povezati s kategorijom ili potkategorijom.
- **Javno filtriranje i navigacija:** na stranici **Novosti** posjetitelji mogu filtrirati članke po glavnoj kategoriji (prikazuje i članke iz svih njezinih potkategorija) ili po pojedinoj potkategoriji, uz prikaz `breadcrumb` putanje.

10. Testiranje

Okruženje
- Windows (XAMPP: Apache, PHP 8.2.12, MariaDB 10.4.32)
- Preglednici: Mozilla Firefox i Microsoft Edge
- Testirane širine zaslona: široki prikaz (`1440 px`) i mobilni prikaz (`390 px`, uključujući hamburger izbornik)

Provjereni scenariji
- Javni prikaz svih stranica, prikaz hrvatskih znakova (`č, ć, đ, š, ž`), sažeci u 3 retka i povratak na popis novosti.
- HTTP `404` status i poruka za nepostojeći ID (`action=999`) i za arhivirani članak (`action=5`).
- Slanje kontakt obrasca, validacija polja i provjera spremljene poruke u `Admin → Kontakt upiti`.
- Registracija novog korisnika, neuspješna prijava s pogrešnom lozinkom, prijava običnog korisnika i odbijanje izravnog pristupa `index.php?menu=7`.
- CMS CRUD nad novostima (prijenos slike, čuvanje postojeće slike pri uređivanju, arhiviranje, brisanje) i zaštita nakon odjave.
- Nadogradnja kategorija: dodavanje potkategorije, filtriranje novosti po glavnoj i potkategoriji te odbijanje brisanja glavne kategorije koja ima potkategorije.

Poznata ograničenja
- U pojedinim verzijama Chromium preglednika (Chrome/Edge 159) unutar DevTools mobilne emulacije pri gustoći prikaza `DPR = 3` na Windowsu sa 125% skaliranjem postoji poznati bug preglednika pri iscrtavanju `iframe` elemenata s vanjskih domena (Google Maps, YouTube). Na stvarnom mobilnom uređaju, pri sužavanju prozora preglednika te u Firefox Responsive Design Modeu oba ugrađena okvira prikazuju se u punoj širini.

11. Snimke zaslona i video demonstracija

- Snimke zaslona javnog dijela i CMS-a nalaze se u mapi `Zeleni Kutak-screenshots/`.
- Video demonstracija aplikacije: https://youtu.be/Z4HCzFmk5C4

12. Izvori
- Nastavni materijali i referentni primjeri kolegija *PHP programiranje*, prof. Alen Šimec (`https://github.com/asimec1`)
- Službena PHP dokumentacija: [https://www.php.net/manual/en/](https://www.php.net/manual/en/)
- MDN Web Docs (HTML5, CSS Grid, `line-clamp`): [https://developer.mozilla.org/](https://developer.mozilla.org/)
- Video vodič na stranici O nama: Pick Up Limes — *Houseplant Care Tips for Beginners* ([YouTube](https://www.youtube.com/watch?v=LZhnCxG5c6s))
- Karta na stranici Kontakt: Google Maps embed (Botanički vrt PMF-a u Zagrebu)
- Fotografije i ikone: javno dostupne fotografije biljaka i SVG ikone društvenih mreža korištene u obrazovne svrhe za potrebe kolegija.


