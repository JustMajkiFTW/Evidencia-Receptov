-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.6.
--
-- Novinka: letáky obchodov (Kaufland, Tesco, Lidl, Billa). Appka si zistí
-- aktuálny leták, otvorí ho z webu obchodu, AI z neho vytiahne potraviny
-- v akcii a appka upozorní, keď sú v akcii suroviny na niektorý recept.
--
-- Spusti RAZ nad existujúcou databázou:
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.6.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej, len bez letákov. Pri novej inštalácii netreba,
-- tabuľky sú už v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Letáky obchodov (3.6): Kaufland, Tesco, Lidl, Billa. Appka si raz denne zistí aktuálny leták
-- (alebo ho nahrá admin), v appke sa otvorí leták z webu obchodu. Samotný leták sa neukladá.
CREATE TABLE IF NOT EXISTS `letaky` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `obchod` varchar(20) NOT NULL,                -- kaufland | tesco | lidl | billa
  `kluc` varchar(190) NOT NULL,                 -- čím obchod leták označuje (adresa, dátum…), aby sa nezdvojil
  `nazov` varchar(150) NOT NULL,
  `adresa` varchar(500) NOT NULL,               -- leták na webe obchodu (otvorí sa v appke)
  `pdf` varchar(500) DEFAULT NULL,              -- PDF letáka na webe obchodu (AI ho prečíta), NULL = akcie cez vyhľadávanie
  `platne_od` date DEFAULT NULL,
  `platne_do` date DEFAULT NULL,
  `stav` varchar(20) NOT NULL DEFAULT 'novy',   -- novy | precitany | chyba
  `zdroj_akcii` varchar(20) DEFAULT NULL,       -- pdf | nahrane | vyhladavanie
  `chyba` varchar(255) DEFAULT NULL,
  `pokusy` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `pridal` int(11) DEFAULT NULL,                -- users.id, keď leták nahral admin
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `precitane_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_letaky_kluc` (`obchod`, `kluc`),
  KEY `idx_letaky_platnost` (`obchod`, `platne_do`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Potraviny v akcii z letáka (vytiahne ich AI). surovina_id = surovina appky, ktorej produkt zodpovedá.
CREATE TABLE IF NOT EXISTS `letaky_akcie` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `letak_id` int(10) UNSIGNED NOT NULL,
  `obchod` varchar(20) NOT NULL,
  `produkt` varchar(200) NOT NULL,
  `surovina_id` int(10) UNSIGNED DEFAULT NULL,
  `cena` decimal(8,2) DEFAULT NULL,
  `povodna_cena` decimal(8,2) DEFAULT NULL,
  `mnozstvo` varchar(50) DEFAULT NULL,          -- „500 g", „1 kg"
  `podmienka` varchar(100) DEFAULT NULL,        -- „s Lidl Plus", „s Clubcard", „pri kúpe 2 ks"
  `platne_od` date DEFAULT NULL,
  `platne_do` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_la_letak` (`letak_id`),
  KEY `idx_la_surovina` (`surovina_id`),
  CONSTRAINT `fk_la_letak` FOREIGN KEY (`letak_id`) REFERENCES `letaky` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_la_surovina` FOREIGN KEY (`surovina_id`) REFERENCES `suroviny` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Odoslané upozornenia „suroviny na recept sú v akcii" — najviac jedno na obchod za týždeň.
CREATE TABLE IF NOT EXISTS `letaky_upozornenia` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `obchod` varchar(20) NOT NULL,
  `recept_id` int(11) NOT NULL,
  `odoslane_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lu_obchod` (`obchod`, `odoslane_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tipy „suroviny na recept sú v akcii" (3.6): recept z appky alebo z kuchárky, ktorého suroviny sú v akcii
-- v jednom obchode. Upozornenie na tip po ťuknutí pridá tieto suroviny do nákupu (najviac jeden tip na obchod za týždeň).
CREATE TABLE IF NOT EXISTS `letaky_tipy` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `obchod` varchar(20) NOT NULL,
  `recept_id` int(11) DEFAULT NULL,             -- recept z appky…
  `kucharka_id` int(10) UNSIGNED DEFAULT NULL,  -- …alebo z kuchárky v PDF (s číslom strany)
  `strana` int(10) UNSIGNED DEFAULT NULL,
  `nazov` varchar(200) NOT NULL,
  `suroviny` text NOT NULL,                     -- JSON: suroviny v akcii [{nazov, surovina_id, mnozstvo, jednotka, produkt, cena, podmienka}]
  `platne_do` date DEFAULT NULL,
  `vytvorene_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lt_obchod` (`obchod`, `vytvorene_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kto si už suroviny z tipu pridal do nákupu (druhé ťuknutie ich nepridá znova).
CREATE TABLE IF NOT EXISTS `letaky_tipy_nakup` (
  `tip_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `pridane_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tip_id`, `user_id`),
  CONSTRAINT `fk_ltn_tip` FOREIGN KEY (`tip_id`) REFERENCES `letaky_tipy` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
