-- ======================================================================
-- Evidencia receptov — kompletná databáza pre NOVÚ inštaláciu.
--
-- Vytvorí všetky tabuľky a naplní zoznam surovín a kategórií receptov. Používateľov ani recepty
-- nevytvára — prvého administrátora založíš cez install.php.
--
-- Import: phpMyAdmin → vyber databázu → Import → tento súbor,
-- alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/instalacia.sql
--
-- Súbor sa dá spustiť aj opakovane, existujúce tabuľky a dáta nezmení.
-- Testované na MariaDB 10.5 a 10.11.
-- ======================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------
-- Používatelia a prihlasovanie
-- ----------------------------------------------------------------------

-- Účty. Heslo je uložené len ako odtlačok (password_hash). Rola: 'admin' alebo 'user'.
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` varchar(32) NOT NULL DEFAULT 'user',    -- admin | user | viewer (pozerateľ, 3.8: len pozerá)
  `full_name` varchar(128) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `prehliadka_at` datetime DEFAULT NULL,         -- sprievodca appkou (3.7): kedy ho prešiel alebo preskočil, NULL = ukázať
  `prehliadka_kapitoly` varchar(120) DEFAULT NULL, -- sprievodca (3.15): prejdené časti, čiarkami (hladanie,recept,…)
  `prehliadka_ponuky` tinyint(3) UNSIGNED NOT NULL DEFAULT 0, -- sprievodca (3.15): koľkokrát sa sám ponúkol (najviac 3)
  `prehliadka_verzia` varchar(10) DEFAULT NULL,  -- sprievodca (3.17): verzia, ktorú videl (NULL = pred 3.16) — novinky
  `prehliadka_rady` varchar(120) DEFAULT NULL,   -- sprievodca (3.17): ukázané rady pri prvom otvorení okna, čiarkami
  `jazyk` varchar(5) DEFAULT NULL,               -- jazyk appky (3.8): sk, cs, NULL = podľa jazyka telefónu
  `family_id` int(10) UNSIGNED DEFAULT NULL,     -- rodina (4.0), NULL = ešte si ju nevybral
  `email` varchar(190) DEFAULT NULL,             -- e-mail z registrácie (4.0), nie je verejný
  `rola_rodiny` varchar(16) DEFAULT NULL,        -- rola v rodine (4.0): family_admin | member | viewer
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_family` (`family_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Rodiny (4.0): členovia rodiny vidia spoločné recepty, nákup, objednávky a kuchárky.
-- `kod` = pozývací kód (aj v odkaze na pozvánku). users.role 'admin' = správca celej appky.
CREATE TABLE IF NOT EXISTS `rodiny` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nazov` varchar(80) NOT NULL,
  `kod` varchar(20) NOT NULL,                   -- pozývací kód, správca ho vie vygenerovať nanovo
  `zalozil` int(11) DEFAULT NULL,               -- users.id zakladateľa
  `aktivna` tinyint(1) NOT NULL DEFAULT 1,      -- 0 = zablokovaná správcom appky (členovia sa neprihlásia)
  -- Limity rodiny (4.0, Správa → Rodiny): NULL = predvolené pre všetky rodiny, 0 = bez limitu
  `ai_foto` smallint(5) UNSIGNED DEFAULT NULL,       -- recept z fotky: na človeka za deň
  `ai_asistent` smallint(5) UNSIGNED DEFAULT NULL,   -- otázky Varečke: na človeka za deň
  `ai_hlas` smallint(5) UNSIGNED DEFAULT NULL,       -- nové zvuky AI hlasu: na človeka za deň
  `ai_preklad` smallint(5) UNSIGNED DEFAULT NULL,    -- preklady cez AI: na človeka za deň
  `max_receptov` int(10) UNSIGNED DEFAULT NULL,      -- receptov v rodine najviac
  `max_kucharok` smallint(5) UNSIGNED DEFAULT NULL,  -- kuchárok v PDF najviac
  `max_clenov` smallint(5) UNSIGNED DEFAULT NULL,    -- členov najviac
  `poznamka` varchar(255) DEFAULT NULL,              -- poznámka správcu appky (napr. podporuje projekt)
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rodiny_kod` (`kod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Neúspešné pokusy o prihlásenie (brzda proti hádaniu hesla: 5 pokusov za 15 minút).
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` varchar(191) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_identifier_time` (`identifier`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- „Zostať prihlásený": jeden riadok na zapamätané zariadenie.
CREATE TABLE IF NOT EXISTS `auth_tokens` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `selector` char(24) NOT NULL,            -- verejná časť cookie, podľa nej sa token hľadá
  `validator_hash` char(64) NOT NULL,      -- SHA-256 odtlačok tajnej časti cookie
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used_at` datetime DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_tokens_selector` (`selector`),
  KEY `idx_auth_tokens_user` (`user_id`),
  KEY `idx_auth_tokens_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Biometria (odtlačok / Face ID): uložené prihlasovacie kľúče zariadení.
CREATE TABLE IF NOT EXISTS `webauthn_credentials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `credential_id` varchar(1024) NOT NULL,
  `credential_record` mediumtext NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_credential_id` (`credential_id`(255)),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Zariadenia, ktoré si povolili upozornenia (Web Push).
CREATE TABLE IF NOT EXISTS `push_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `endpoint` text NOT NULL,
  `p256dh` varchar(255) NOT NULL,
  `auth` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_endpoint` (`endpoint`(255)),
  KEY `user_id` (`user_id`),
  CONSTRAINT `push_subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Recepty
-- ----------------------------------------------------------------------

-- Recept. `ingredients` je voľný text (poznámky / postup), suroviny sú v recept_suroviny.
CREATE TABLE IF NOT EXISTS `recipes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `last_made_date` date DEFAULT NULL,           -- kedy sa naposledy varil
  `created_by` int(11) NOT NULL,                -- users.id autora
  `ingredients` text DEFAULT NULL,
  `url` varchar(512) DEFAULT NULL,
  `prep_time` int(11) DEFAULT NULL,             -- minúty
  `servings` smallint(5) UNSIGNED DEFAULT NULL, -- počet porcií, základ pre prepočet množstiev
  `category` varchar(50) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,       -- titulná (najnovšia) fotka, kópia z recipe_photos
  `reminder_sent_at` date DEFAULT NULL,         -- kedy sa poslala pripomienka „dlho ste nevarili"
  `family_id` int(10) UNSIGNED DEFAULT NULL,    -- rodina (4.0)
  PRIMARY KEY (`id`),
  KEY `idx_recipes_family` (`family_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- História receptu: kto ho pridal, upravil, uvaril, ohodnotil, zmazal.
CREATE TABLE IF NOT EXISTS `recipe_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,                -- created | updated | made | rated | photo | photo_deleted | deleted
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `recipe_id` (`recipe_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Hodnotenie hviezdičkami: jeden používateľ = jeden hlas na recept.
CREATE TABLE IF NOT EXISTS `recipe_ratings` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,        -- 1 až 5
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_recipe_user` (`recipe_id`,`user_id`),
  KEY `fk_rating_user` (`user_id`),
  CONSTRAINT `fk_rating_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rating_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Fotky receptu: ku každému vareniu môže pribudnúť fotka a staršie ostávajú.
-- Na karte receptu je najnovšia; jej cesta je skopírovaná aj v recipes.image_path.
CREATE TABLE IF NOT EXISTS `recipe_photos` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,           -- napr. uploads/recipes/recipe_xxx.jpg
  `photo_date` date NOT NULL,                   -- kedy sa jedlo varilo (dátum pod fotkou)
  `uploaded_by` int(11) DEFAULT NULL,           -- users.id, kto fotku pridal
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rp_recipe_date` (`recipe_id`,`photo_date`),
  CONSTRAINT `fk_rp_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kategórie receptov. `kluc` je hodnota uložená pri recepte (recipes.category),
-- `nazov` sa ukazuje na obrazovke. Premenovanie mení len názov. Spravuje ich admin.
CREATE TABLE IF NOT EXISTS `kategorie_receptov` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kluc` varchar(50) NOT NULL,
  `nazov` varchar(50) NOT NULL,
  `poradie` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kategoria_kluc` (`kluc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `kategorie_receptov` (`kluc`, `nazov`, `poradie`) VALUES
  ('Polievky', 'Polievky', 1),
  ('Hlavné jedlá', 'Hlavné jedlá', 2),
  ('Bezmäsité', 'Bezmäsité jedlá', 3),
  ('Fit', 'Nízko kal. / Fit', 4),
  ('Dezerty', 'Dezerty a pečenie', 5),
  ('Rýchlovky', 'Rýchlovky / Večere', 6),
  ('Raňajky', 'Raňajky', 7);

-- ----------------------------------------------------------------------
-- Suroviny a nákupný zoznam
-- ----------------------------------------------------------------------

-- Číselník surovín. `kluc` = názov malými písmenami, bez diakritiky, s jednou
-- medzerou medzi slovami; vďaka nemu „Múka hladká" a „muka hladka" je to isté.
CREATE TABLE IF NOT EXISTS `suroviny` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nazov` varchar(100) NOT NULL,
  `kluc` varchar(100) NOT NULL,
  `kategoria` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_suroviny_kluc` (`kluc`),
  KEY `idx_suroviny_kategoria` (`kategoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Suroviny priradené k receptu (s nepovinným množstvom, jednotkou a poznámkou).
CREATE TABLE IF NOT EXISTS `recept_suroviny` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recept_id` int(11) NOT NULL,
  `surovina_id` int(10) UNSIGNED NOT NULL,
  `mnozstvo` decimal(8,2) DEFAULT NULL,
  `jednotka` varchar(20) DEFAULT NULL,
  `poznamka` varchar(100) DEFAULT NULL,
  `poradie` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_rs_recept` (`recept_id`),
  KEY `idx_rs_surovina` (`surovina_id`),
  CONSTRAINT `fk_rs_recept` FOREIGN KEY (`recept_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rs_surovina` FOREIGN KEY (`surovina_id`) REFERENCES `suroviny` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Výživové hodnoty surovín (3.0): všeobecný odhad na 100 g (doplní AI, opraviť sa dá v Správe → Suroviny).
-- Z nich appka dopočíta recept na porciu. hustota = g na 1 ml (prepočet ml, l, lyžíc, šálky),
-- gramy_kus = 1 ks / plátok / strúčik, gramy_balenie = 1 balenie; NULL = nevieme, takú dávku nezaráta.
CREATE TABLE IF NOT EXISTS `suroviny_vyziva` (
  `surovina_id` int(10) UNSIGNED NOT NULL,
  `kcal` decimal(6,1) NOT NULL DEFAULT 0,
  `bielkoviny` decimal(5,1) NOT NULL DEFAULT 0,
  `sacharidy` decimal(5,1) NOT NULL DEFAULT 0,
  `cukry` decimal(5,1) NOT NULL DEFAULT 0,
  `tuky` decimal(5,1) NOT NULL DEFAULT 0,
  `nasytene` decimal(5,1) NOT NULL DEFAULT 0,
  `vlaknina` decimal(5,1) NOT NULL DEFAULT 0,
  `sol` decimal(5,2) NOT NULL DEFAULT 0,
  `hustota` decimal(4,2) NOT NULL DEFAULT 1.00,
  `gramy_kus` decimal(7,1) DEFAULT NULL,
  `gramy_balenie` decimal(7,1) DEFAULT NULL,
  `zdroj` varchar(10) NOT NULL DEFAULT 'ai',       -- ai | rucne (ručne opravené sa AI neprepíše)
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`surovina_id`),
  CONSTRAINT `fk_sv_surovina` FOREIGN KEY (`surovina_id`) REFERENCES `suroviny` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Záloha pôvodného textu surovín (používa len prevodná stránka admin/prevod-surovin.php).
CREATE TABLE IF NOT EXISTS `recept_suroviny_zaloha` (
  `recept_id` int(11) NOT NULL,
  `povodny_text` text DEFAULT NULL,
  `prevedene_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recept_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Spoločný nákupný zoznam všetkých používateľov.
CREATE TABLE IF NOT EXISTS `nakupny_zoznam` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `surovina_id` int(10) UNSIGNED DEFAULT NULL,  -- NULL = vlastná položka mimo číselníka
  `nazov` varchar(100) NOT NULL,
  `kluc` varchar(100) NOT NULL,
  `mnozstvo` decimal(10,2) DEFAULT NULL,        -- v základnej jednotke: g, ml alebo kusy
  `jednotka` varchar(20) DEFAULT NULL,
  `zdroj` varchar(255) DEFAULT NULL,            -- z ktorých receptov položka pochádza
  `kupene` tinyint(1) NOT NULL DEFAULT 0,
  `pridal` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `family_id` int(10) UNSIGNED DEFAULT NULL,    -- rodina (4.0), každá má vlastný nákup
  PRIMARY KEY (`id`),
  KEY `idx_nz_surovina` (`surovina_id`),
  KEY `idx_nz_kupene` (`kupene`),
  KEY `idx_nz_family` (`family_id`),
  CONSTRAINT `fk_nz_surovina` FOREIGN KEY (`surovina_id`) REFERENCES `suroviny` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Rozpoznanie receptu z fotky (AI)
-- ----------------------------------------------------------------------

-- Rozpoznania receptu z fotky: jeden riadok = jedna poslaná fotka (denný limit AI_DENNY_LIMIT).
CREATE TABLE IF NOT EXISTS `ai_rozpoznania` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,                   -- users.id, kto fotku poslal
  `poskytovatel` varchar(20) DEFAULT NULL,      -- gemini | claude | openai, NULL = žiadna služba neuspela
  `uspech` tinyint(1) NOT NULL DEFAULT 0,       -- do denného limitu sa počítajú len úspešné
  `chyba` varchar(255) DEFAULT NULL,            -- prečo zlyhali služby skúšané predtým
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ai_user_den` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Objednané jedlo (Wolt, Bolt Food, Bistro.sk…)
-- ----------------------------------------------------------------------

-- Objednané jedlo: jeden riadok = jedna objednávka. S receptami nesúvisí.
CREATE TABLE IF NOT EXISTS `objednane_jedla` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `datum` date NOT NULL,                        -- kedy sme jedlo mali
  `sluzba` varchar(20) NOT NULL DEFAULT 'ine',  -- wolt | bolt | bistro | ine (do 2.3 aj foodora)
  `restauracia` varchar(150) DEFAULT NULL,
  `jedlo` text DEFAULT NULL,                    -- čo sme mali (voľný text)
  `cena` decimal(8,2) DEFAULT NULL,             -- spolu v eurách, nepovinné
  `foto` varchar(255) DEFAULT NULL,             -- fotka v uploads/objfood/ (od 2.4)
  `pridal` int(11) DEFAULT NULL,                -- users.id, kto objednávku zapísal
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `family_id` int(10) UNSIGNED DEFAULT NULL,    -- rodina (4.0)
  PRIMARY KEY (`id`),
  KEY `idx_oj_datum` (`datum`),
  KEY `idx_oj_family` (`family_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Hodnotenie objednávky hviezdičkami (od 2.5): jeden používateľ = jeden hlas na objednávku.
CREATE TABLE IF NOT EXISTS `objednavky_hodnotenia` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `objednavka_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `hodnotenie` tinyint(3) UNSIGNED NOT NULL,    -- 1 až 5
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_objednavka_user` (`objednavka_id`,`user_id`),
  KEY `fk_oh_user` (`user_id`),
  CONSTRAINT `fk_oh_objednavka` FOREIGN KEY (`objednavka_id`) REFERENCES `objednane_jedla` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oh_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- AI asistent (od 2.6): Claude a iní cez MCP (mcp.php)
-- ----------------------------------------------------------------------

-- Pripojenia k AI asistentom: jeden riadok = jedna súkromná adresa používateľa.
-- Z adresy je uložený len odtlačok (SHA-256), appka ju ukáže iba raz.
CREATE TABLE IF NOT EXISTS `ai_pripojenia` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `nazov` varchar(50) NOT NULL DEFAULT 'Claude',  -- pomenovanie od používateľa (ukazuje sa aj v histórii)
  `kluc_hash` char(64) NOT NULL,                 -- SHA-256 odtlačok tajného kľúča z adresy
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ai_pripojenia_hash` (`kluc_hash`),
  KEY `idx_ai_pripojenia_user` (`user_id`),
  CONSTRAINT `fk_ai_pripojenia_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Kuchárky v PDF (od 2.8): text z priečinka kucharky/, hľadá v ňom asistent
-- ----------------------------------------------------------------------

-- Kuchárky: jeden riadok = jeden PDF súbor v priečinku kucharky/.
CREATE TABLE IF NOT EXISTS `kucharky` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `subor` varchar(255) NOT NULL,                -- názov súboru v kucharky/ (bez cesty)
  `nazov` varchar(255) NOT NULL,                -- názov knihy (z PDF alebo z názvu súboru)
  `velkost` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `zmenene` int(10) UNSIGNED NOT NULL DEFAULT 0, -- čas zmeny súboru pri spracovaní (zmenený súbor sa spracuje znova)
  `pocet_stran` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `stav` varchar(20) NOT NULL DEFAULT 'ok',      -- ok | bez_textu (skeny) | chyba
  `chyba` varchar(255) DEFAULT NULL,
  `spracovane_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `family_id` int(10) UNSIGNED DEFAULT NULL,    -- rodina (4.0), ktorej kuchárka patrí
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kucharky_subor` (`subor`),
  KEY `idx_kucharky_family` (`family_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Text kuchárok po stranách. `kluc` = text bez diakritiky a malými písmenami, hľadá sa v ňom (FULLTEXT).
CREATE TABLE IF NOT EXISTS `kucharky_strany` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kucharka_id` int(10) UNSIGNED NOT NULL,
  `strana` int(10) UNSIGNED NOT NULL,
  `text` mediumtext NOT NULL,
  `kluc` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ks_kucharka_strana` (`kucharka_id`, `strana`),
  FULLTEXT KEY `ft_ks_kluc` (`kluc`),
  CONSTRAINT `fk_ks_kucharka` FOREIGN KEY (`kucharka_id`) REFERENCES `kucharky` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `web_zdroj` varchar(20) DEFAULT NULL,          -- …alebo z kuchárskeho webu (3.9): varecha, receptysk, dobruchut
  `web_url` varchar(500) DEFAULT NULL,           --    a odkaz na pôvodný recept
  `nazov` varchar(200) NOT NULL,
  `suroviny` text NOT NULL,                     -- JSON: suroviny v akcii [{nazov, surovina_id, mnozstvo, jednotka, produkt, cena, podmienka}]
  `platne_do` date DEFAULT NULL,
  `vytvorene_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lt_obchod` (`obchod`, `vytvorene_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kuchárske weby (3.10): kde appka hľadá recepty (tip na obed, tip týždňa, Varečka), v poradí priority.
CREATE TABLE IF NOT EXISTS `kucharske_weby` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kluc` varchar(20) NOT NULL,                  -- krátky kľúč (ukladá sa pri tipe týždňa), napr. varecha, dobruchut
  `nazov` varchar(60) NOT NULL,                 -- ako sa web volá v appke, napr. Dobrú chuť
  `domena` varchar(190) NOT NULL,               -- bez www, napr. dobruchut.aktuality.sk (aj jej subdomény)
  `poradie` int(11) NOT NULL DEFAULT 0,         -- 1 = hľadá sa najprv
  `zapnuty` tinyint(1) NOT NULL DEFAULT 1,
  `hladanie` varchar(300) DEFAULT NULL,         -- 3.11: adresa hľadania na webe so {q}; NULL = appka si ju zistí sama
  `vytvorene_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kw_kluc` (`kluc`),
  UNIQUE KEY `uniq_kw_domena` (`domena`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `kucharske_weby` (`kluc`, `nazov`, `domena`, `poradie`) VALUES
  ('varecha', 'Varecha.sk', 'varecha.pravda.sk', 1),
  ('receptysk', 'Recepty.sk', 'recepty.aktuality.sk', 2),
  ('dobruchut', 'Dobrú chuť', 'dobruchut.aktuality.sk', 3);

-- Kto si už suroviny z tipu pridal do nákupu (druhé ťuknutie ich nepridá znova).
CREATE TABLE IF NOT EXISTS `letaky_tipy_nakup` (
  `tip_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `pridane_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tip_id`, `user_id`),
  CONSTRAINT `fk_ltn_tip` FOREIGN KEY (`tip_id`) REFERENCES `letaky_tipy` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------
-- Základný zoznam surovín (418 položiek v 14 kategóriách)
-- ----------------------------------------------------------------------

-- Múky a obilniny
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Múka', 'muka', 'Múky a obilniny'),
  ('Krupica', 'krupica', 'Múky a obilniny'),
  ('Bageta', 'bageta', 'Múky a obilniny'),
  ('Múka hladká', 'muka hladka', 'Múky a obilniny'),
  ('Múka polohrubá', 'muka polohruba', 'Múky a obilniny'),
  ('Múka hrubá', 'muka hruba', 'Múky a obilniny'),
  ('Múka celozrnná', 'muka celozrnna', 'Múky a obilniny'),
  ('Múka špaldová', 'muka spaldova', 'Múky a obilniny'),
  ('Múka ražná', 'muka razna', 'Múky a obilniny'),
  ('Múka kukuričná', 'muka kukuricna', 'Múky a obilniny'),
  ('Múka ryžová', 'muka ryzova', 'Múky a obilniny'),
  ('Múka mandľová', 'muka mandlova', 'Múky a obilniny'),
  ('Krupica detská', 'krupica detska', 'Múky a obilniny'),
  ('Krupica hrubá', 'krupica hruba', 'Múky a obilniny'),
  ('Ovsené vločky', 'ovsene vlocky', 'Múky a obilniny'),
  ('Strúhanka', 'struhanka', 'Múky a obilniny'),
  ('Kukuričný škrob', 'kukuricny skrob', 'Múky a obilniny'),
  ('Zemiakový škrob', 'zemiakovy skrob', 'Múky a obilniny'),
  ('Solamyl', 'solamyl', 'Múky a obilniny'),
  ('Pšeno', 'pseno', 'Múky a obilniny'),
  ('Pohánka', 'pohanka', 'Múky a obilniny'),
  ('Krúpy', 'krupy', 'Múky a obilniny'),
  ('Bulgur', 'bulgur', 'Múky a obilniny'),
  ('Kuskus', 'kuskus', 'Múky a obilniny'),
  ('Quinoa', 'quinoa', 'Múky a obilniny'),
  ('Polenta', 'polenta', 'Múky a obilniny'),
  ('Chlieb', 'chlieb', 'Múky a obilniny'),
  ('Rožok', 'rozok', 'Múky a obilniny'),
  ('Žemľa', 'zemla', 'Múky a obilniny'),
  ('Toastový chlieb', 'toastovy chlieb', 'Múky a obilniny'),
  ('Tortilla', 'tortilla', 'Múky a obilniny'),
  ('Lístkové cesto', 'listkove cesto', 'Múky a obilniny'),
  ('Cesto na pizzu', 'cesto na pizzu', 'Múky a obilniny');

-- Cestoviny a ryža
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Cestoviny', 'cestoviny', 'Cestoviny a ryža'),
  ('Ryža', 'ryza', 'Cestoviny a ryža'),
  ('Špagety', 'spagety', 'Cestoviny a ryža'),
  ('Cestoviny penne', 'cestoviny penne', 'Cestoviny a ryža'),
  ('Cestoviny fusilli', 'cestoviny fusilli', 'Cestoviny a ryža'),
  ('Kolienka', 'kolienka', 'Cestoviny a ryža'),
  ('Široké rezance', 'siroke rezance', 'Cestoviny a ryža'),
  ('Polievkové rezance', 'polievkove rezance', 'Cestoviny a ryža'),
  ('Lasagne', 'lasagne', 'Cestoviny a ryža'),
  ('Tarhoňa', 'tarhona', 'Cestoviny a ryža'),
  ('Halušky', 'halusky', 'Cestoviny a ryža'),
  ('Gnocchi', 'gnocchi', 'Cestoviny a ryža'),
  ('Ryžové rezance', 'ryzove rezance', 'Cestoviny a ryža'),
  ('Ryža guľatozrnná', 'ryza gulatozrnna', 'Cestoviny a ryža'),
  ('Ryža dlhozrnná', 'ryza dlhozrnna', 'Cestoviny a ryža'),
  ('Ryža basmati', 'ryza basmati', 'Cestoviny a ryža'),
  ('Ryža jazmínová', 'ryza jazminova', 'Cestoviny a ryža'),
  ('Ryža na rizoto', 'ryza na rizoto', 'Cestoviny a ryža'),
  ('Ryža natural', 'ryza natural', 'Cestoviny a ryža');

-- Pečenie a sladidlá
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Cukor', 'cukor', 'Pečenie a sladidlá'),
  ('Čokoláda', 'cokolada', 'Pečenie a sladidlá'),
  ('Droždie', 'drozdie', 'Pečenie a sladidlá'),
  ('Džem', 'dzem', 'Pečenie a sladidlá'),
  ('Puding', 'puding', 'Pečenie a sladidlá'),
  ('Cukor kryštálový', 'cukor krystalovy', 'Pečenie a sladidlá'),
  ('Cukor práškový', 'cukor praskovy', 'Pečenie a sladidlá'),
  ('Cukor trstinový', 'cukor trstinovy', 'Pečenie a sladidlá'),
  ('Cukor vanilkový', 'cukor vanilkovy', 'Pečenie a sladidlá'),
  ('Cukor škoricový', 'cukor skoricovy', 'Pečenie a sladidlá'),
  ('Med', 'med', 'Pečenie a sladidlá'),
  ('Javorový sirup', 'javorovy sirup', 'Pečenie a sladidlá'),
  ('Kypriaci prášok do pečiva', 'kypriaci prasok do peciva', 'Pečenie a sladidlá'),
  ('Sóda bikarbóna', 'soda bikarbona', 'Pečenie a sladidlá'),
  ('Droždie čerstvé', 'drozdie cerstve', 'Pečenie a sladidlá'),
  ('Droždie sušené', 'drozdie susene', 'Pečenie a sladidlá'),
  ('Vanilkový extrakt', 'vanilkovy extrakt', 'Pečenie a sladidlá'),
  ('Vanilkový struk', 'vanilkovy struk', 'Pečenie a sladidlá'),
  ('Vanilkový puding', 'vanilkovy puding', 'Pečenie a sladidlá'),
  ('Čokoládový puding', 'cokoladovy puding', 'Pečenie a sladidlá'),
  ('Želatína', 'zelatina', 'Pečenie a sladidlá'),
  ('Kakao', 'kakao', 'Pečenie a sladidlá'),
  ('Čokoláda horká', 'cokolada horka', 'Pečenie a sladidlá'),
  ('Čokoláda mliečna', 'cokolada mliecna', 'Pečenie a sladidlá'),
  ('Čokoláda biela', 'cokolada biela', 'Pečenie a sladidlá'),
  ('Čokoládová poleva', 'cokoladova poleva', 'Pečenie a sladidlá'),
  ('Kokos strúhaný', 'kokos struhany', 'Pečenie a sladidlá'),
  ('Mak mletý', 'mak mlety', 'Pečenie a sladidlá'),
  ('Hrozienka', 'hrozienka', 'Pečenie a sladidlá'),
  ('Lekvár slivkový', 'lekvar slivkovy', 'Pečenie a sladidlá'),
  ('Džem marhuľový', 'dzem marhulovy', 'Pečenie a sladidlá'),
  ('Džem jahodový', 'dzem jahodovy', 'Pečenie a sladidlá'),
  ('Piškóty', 'piskoty', 'Pečenie a sladidlá'),
  ('Maslové sušienky', 'maslove susienky', 'Pečenie a sladidlá'),
  ('Nutella', 'nutella', 'Pečenie a sladidlá');

-- Mliečne výrobky a vajcia
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Syr', 'syr', 'Mliečne výrobky a vajcia'),
  ('Syr strúhaný', 'syr struhany', 'Mliečne výrobky a vajcia'),
  ('Syr camembert', 'syr camembert', 'Mliečne výrobky a vajcia'),
  ('Smotana', 'smotana', 'Mliečne výrobky a vajcia'),
  ('Jogurt', 'jogurt', 'Mliečne výrobky a vajcia'),
  ('Tvaroh', 'tvaroh', 'Mliečne výrobky a vajcia'),
  ('Šľahačka', 'slahacka', 'Mliečne výrobky a vajcia'),
  ('Vajcia', 'vajcia', 'Mliečne výrobky a vajcia'),
  ('Mlieko', 'mlieko', 'Mliečne výrobky a vajcia'),
  ('Mlieko kondenzované', 'mlieko kondenzovane', 'Mliečne výrobky a vajcia'),
  ('Mlieko sušené', 'mlieko susene', 'Mliečne výrobky a vajcia'),
  ('Maslo', 'maslo', 'Mliečne výrobky a vajcia'),
  ('Smotana na varenie', 'smotana na varenie', 'Mliečne výrobky a vajcia'),
  ('Smotana na šľahanie', 'smotana na slahanie', 'Mliečne výrobky a vajcia'),
  ('Smotana kyslá', 'smotana kysla', 'Mliečne výrobky a vajcia'),
  ('Jogurt biely', 'jogurt biely', 'Mliečne výrobky a vajcia'),
  ('Jogurt grécky', 'jogurt grecky', 'Mliečne výrobky a vajcia'),
  ('Kefír', 'kefir', 'Mliečne výrobky a vajcia'),
  ('Cmar', 'cmar', 'Mliečne výrobky a vajcia'),
  ('Tvaroh hrudkovitý', 'tvaroh hrudkovity', 'Mliečne výrobky a vajcia'),
  ('Tvaroh mäkký', 'tvaroh makky', 'Mliečne výrobky a vajcia'),
  ('Bryndza', 'bryndza', 'Mliečne výrobky a vajcia'),
  ('Syr eidam', 'syr eidam', 'Mliečne výrobky a vajcia'),
  ('Syr gouda', 'syr gouda', 'Mliečne výrobky a vajcia'),
  ('Syr čedar', 'syr cedar', 'Mliečne výrobky a vajcia'),
  ('Syr parmezán', 'syr parmezan', 'Mliečne výrobky a vajcia'),
  ('Syr mozzarella', 'syr mozzarella', 'Mliečne výrobky a vajcia'),
  ('Syr feta', 'syr feta', 'Mliečne výrobky a vajcia'),
  ('Syr niva', 'syr niva', 'Mliečne výrobky a vajcia'),
  ('Syr hermelín', 'syr hermelin', 'Mliečne výrobky a vajcia'),
  ('Syr tavený', 'syr taveny', 'Mliečne výrobky a vajcia'),
  ('Syr údený', 'syr udeny', 'Mliečne výrobky a vajcia'),
  ('Oštiepok', 'ostiepok', 'Mliečne výrobky a vajcia'),
  ('Parenica', 'parenica', 'Mliečne výrobky a vajcia'),
  ('Mascarpone', 'mascarpone', 'Mliečne výrobky a vajcia'),
  ('Ricotta', 'ricotta', 'Mliečne výrobky a vajcia'),
  ('Cottage cheese', 'cottage cheese', 'Mliečne výrobky a vajcia'),
  ('Syr balkánsky', 'syr balkansky', 'Mliečne výrobky a vajcia'),
  ('Syr halloumi', 'syr halloumi', 'Mliečne výrobky a vajcia'),
  ('Žervé', 'zerve', 'Mliečne výrobky a vajcia');

-- Mäso a údeniny
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Kuracie mäso', 'kuracie maso', 'Mäso a údeniny'),
  ('Bravčové mäso', 'bravcove maso', 'Mäso a údeniny'),
  ('Hovädzie mäso', 'hovadzie maso', 'Mäso a údeniny'),
  ('Morčacie mäso', 'morcacie maso', 'Mäso a údeniny'),
  ('Mleté mäso', 'mlete maso', 'Mäso a údeniny'),
  ('Anglická slanina', 'anglicka slanina', 'Mäso a údeniny'),
  ('Kuracie prsia', 'kuracie prsia', 'Mäso a údeniny'),
  ('Kuracie stehná', 'kuracie stehna', 'Mäso a údeniny'),
  ('Kuracie krídla', 'kuracie kridla', 'Mäso a údeniny'),
  ('Kurča celé', 'kurca cele', 'Mäso a údeniny'),
  ('Kuracia pečeň', 'kuracia pecen', 'Mäso a údeniny'),
  ('Morčacie prsia', 'morcacie prsia', 'Mäso a údeniny'),
  ('Kačacie prsia', 'kacacie prsia', 'Mäso a údeniny'),
  ('Kačacie stehná', 'kacacie stehna', 'Mäso a údeniny'),
  ('Bravčové karé', 'bravcove kare', 'Mäso a údeniny'),
  ('Bravčová krkovička', 'bravcova krkovicka', 'Mäso a údeniny'),
  ('Bravčové pliecko', 'bravcove pliecko', 'Mäso a údeniny'),
  ('Bravčové stehno', 'bravcove stehno', 'Mäso a údeniny'),
  ('Bravčová panenka', 'bravcova panenka', 'Mäso a údeniny'),
  ('Bravčový bôčik', 'bravcovy bocik', 'Mäso a údeniny'),
  ('Bravčové rebrá', 'bravcove rebra', 'Mäso a údeniny'),
  ('Bravčové koleno', 'bravcove koleno', 'Mäso a údeniny'),
  ('Hovädzie predné', 'hovadzie predne', 'Mäso a údeniny'),
  ('Hovädzie zadné', 'hovadzie zadne', 'Mäso a údeniny'),
  ('Hovädzia sviečkovica', 'hovadzia svieckovica', 'Mäso a údeniny'),
  ('Hovädzia roštenka', 'hovadzia rostenka', 'Mäso a údeniny'),
  ('Teľacie mäso', 'telacie maso', 'Mäso a údeniny'),
  ('Jahňacie mäso', 'jahnacie maso', 'Mäso a údeniny'),
  ('Králik', 'kralik', 'Mäso a údeniny'),
  ('Mleté mäso bravčové', 'mlete maso bravcove', 'Mäso a údeniny'),
  ('Mleté mäso hovädzie', 'mlete maso hovadzie', 'Mäso a údeniny'),
  ('Mleté mäso miešané', 'mlete maso miesane', 'Mäso a údeniny'),
  ('Slanina', 'slanina', 'Mäso a údeniny'),
  ('Slanina údená', 'slanina udena', 'Mäso a údeniny'),
  ('Šunka', 'sunka', 'Mäso a údeniny'),
  ('Klobása', 'klobasa', 'Mäso a údeniny'),
  ('Saláma', 'salama', 'Mäso a údeniny'),
  ('Párky', 'parky', 'Mäso a údeniny'),
  ('Špekáčiky', 'spekaciky', 'Mäso a údeniny'),
  ('Údené mäso', 'udene maso', 'Mäso a údeniny'),
  ('Údené koleno', 'udene koleno', 'Mäso a údeniny'),
  ('Oškvarky', 'oskvarky', 'Mäso a údeniny');

-- Ryby a morské plody
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Ryba', 'ryba', 'Ryby a morské plody'),
  ('Tuniak', 'tuniak', 'Ryby a morské plody'),
  ('Losos', 'losos', 'Ryby a morské plody'),
  ('Losos údený', 'losos udeny', 'Ryby a morské plody'),
  ('Treska', 'treska', 'Ryby a morské plody'),
  ('Pstruh', 'pstruh', 'Ryby a morské plody'),
  ('Kapor', 'kapor', 'Ryby a morské plody'),
  ('Zubáč', 'zubac', 'Ryby a morské plody'),
  ('Makrela', 'makrela', 'Ryby a morské plody'),
  ('Tuniak v konzerve', 'tuniak v konzerve', 'Ryby a morské plody'),
  ('Sardinky', 'sardinky', 'Ryby a morské plody'),
  ('Ančovičky', 'ancovicky', 'Ryby a morské plody'),
  ('Rybie filé', 'rybie file', 'Ryby a morské plody'),
  ('Krevety', 'krevety', 'Ryby a morské plody'),
  ('Mušle', 'musle', 'Ryby a morské plody'),
  ('Kalamáre', 'kalamare', 'Ryby a morské plody');

-- Zelenina
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Paprika', 'paprika', 'Zelenina'),
  ('Kapusta', 'kapusta', 'Zelenina'),
  ('Šalát', 'salat', 'Zelenina'),
  ('Tekvica', 'tekvica', 'Zelenina'),
  ('Huby', 'huby', 'Zelenina'),
  ('Uhorka', 'uhorka', 'Zelenina'),
  ('Olivy', 'olivy', 'Zelenina'),
  ('Koreňová zelenina', 'korenova zelenina', 'Zelenina'),
  ('Mrazená zelenina', 'mrazena zelenina', 'Zelenina'),
  ('Hranolky', 'hranolky', 'Zelenina'),
  ('Zemiaky', 'zemiaky', 'Zelenina'),
  ('Batáty', 'bataty', 'Zelenina'),
  ('Cibuľa', 'cibula', 'Zelenina'),
  ('Cibuľa červená', 'cibula cervena', 'Zelenina'),
  ('Cibuľa jarná', 'cibula jarna', 'Zelenina'),
  ('Šalotka', 'salotka', 'Zelenina'),
  ('Cesnak', 'cesnak', 'Zelenina'),
  ('Pór', 'por', 'Zelenina'),
  ('Mrkva', 'mrkva', 'Zelenina'),
  ('Petržlen koreň', 'petrzlen koren', 'Zelenina'),
  ('Zeler buľvový', 'zeler bulvovy', 'Zelenina'),
  ('Zeler stopkový', 'zeler stopkovy', 'Zelenina'),
  ('Paštrnák', 'pastrnak', 'Zelenina'),
  ('Kaleráb', 'kalerab', 'Zelenina'),
  ('Reďkovka', 'redkovka', 'Zelenina'),
  ('Cvikla', 'cvikla', 'Zelenina'),
  ('Paradajky', 'paradajky', 'Zelenina'),
  ('Paradajky cherry', 'paradajky cherry', 'Zelenina'),
  ('Paprika červená', 'paprika cervena', 'Zelenina'),
  ('Paprika žltá', 'paprika zlta', 'Zelenina'),
  ('Paprika zelená', 'paprika zelena', 'Zelenina'),
  ('Čili paprička', 'cili papricka', 'Zelenina'),
  ('Uhorka šalátová', 'uhorka salatova', 'Zelenina'),
  ('Uhorky kyslé', 'uhorky kysle', 'Zelenina'),
  ('Cuketa', 'cuketa', 'Zelenina'),
  ('Baklažán', 'baklazan', 'Zelenina'),
  ('Tekvica hokkaido', 'tekvica hokkaido', 'Zelenina'),
  ('Tekvica maslová', 'tekvica maslova', 'Zelenina'),
  ('Kapusta biela', 'kapusta biela', 'Zelenina'),
  ('Kapusta červená', 'kapusta cervena', 'Zelenina'),
  ('Kapusta kyslá', 'kapusta kysla', 'Zelenina'),
  ('Kapusta čínska', 'kapusta cinska', 'Zelenina'),
  ('Kel hlávkový', 'kel hlavkovy', 'Zelenina'),
  ('Kel kučeravý', 'kel kuceravy', 'Zelenina'),
  ('Ružičkový kel', 'ruzickovy kel', 'Zelenina'),
  ('Brokolica', 'brokolica', 'Zelenina'),
  ('Karfiol', 'karfiol', 'Zelenina'),
  ('Špenát', 'spenat', 'Zelenina'),
  ('Šalát hlávkový', 'salat hlavkovy', 'Zelenina'),
  ('Šalát ľadový', 'salat ladovy', 'Zelenina'),
  ('Rukola', 'rukola', 'Zelenina'),
  ('Poľníček', 'polnicek', 'Zelenina'),
  ('Špargľa', 'spargla', 'Zelenina'),
  ('Hrášok', 'hrasok', 'Zelenina'),
  ('Kukurica', 'kukurica', 'Zelenina'),
  ('Fazuľové struky', 'fazulove struky', 'Zelenina'),
  ('Šampiňóny', 'sampinony', 'Zelenina'),
  ('Hliva ustricová', 'hliva ustricova', 'Zelenina'),
  ('Hríby sušené', 'hriby susene', 'Zelenina'),
  ('Lesné huby', 'lesne huby', 'Zelenina'),
  ('Avokádo', 'avokado', 'Zelenina'),
  ('Olivy zelené', 'olivy zelene', 'Zelenina'),
  ('Olivy čierne', 'olivy cierne', 'Zelenina'),
  ('Zázvor', 'zazvor', 'Zelenina'),
  ('Chren', 'chren', 'Zelenina');

-- Ovocie
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Lesné ovocie', 'lesne ovocie', 'Ovocie'),
  ('Jablká', 'jablka', 'Ovocie'),
  ('Hrušky', 'hrusky', 'Ovocie'),
  ('Banány', 'banany', 'Ovocie'),
  ('Citrón', 'citron', 'Ovocie'),
  ('Limetka', 'limetka', 'Ovocie'),
  ('Pomaranč', 'pomaranc', 'Ovocie'),
  ('Mandarínky', 'mandarinky', 'Ovocie'),
  ('Grapefruit', 'grapefruit', 'Ovocie'),
  ('Jahody', 'jahody', 'Ovocie'),
  ('Maliny', 'maliny', 'Ovocie'),
  ('Čučoriedky', 'cucoriedky', 'Ovocie'),
  ('Černice', 'cernice', 'Ovocie'),
  ('Ríbezle', 'ribezle', 'Ovocie'),
  ('Brusnice', 'brusnice', 'Ovocie'),
  ('Čerešne', 'ceresne', 'Ovocie'),
  ('Višne', 'visne', 'Ovocie'),
  ('Marhule', 'marhule', 'Ovocie'),
  ('Broskyne', 'broskyne', 'Ovocie'),
  ('Nektárinky', 'nektarinky', 'Ovocie'),
  ('Slivky', 'slivky', 'Ovocie'),
  ('Hrozno', 'hrozno', 'Ovocie'),
  ('Kiwi', 'kiwi', 'Ovocie'),
  ('Ananás', 'ananas', 'Ovocie'),
  ('Mango', 'mango', 'Ovocie'),
  ('Melón červený', 'melon cerveny', 'Ovocie'),
  ('Melón žltý', 'melon zlty', 'Ovocie'),
  ('Granátové jablko', 'granatove jablko', 'Ovocie'),
  ('Figy', 'figy', 'Ovocie'),
  ('Datle', 'datle', 'Ovocie'),
  ('Sušené slivky', 'susene slivky', 'Ovocie'),
  ('Sušené marhule', 'susene marhule', 'Ovocie'),
  ('Sušené brusnice', 'susene brusnice', 'Ovocie'),
  ('Rebarbora', 'rebarbora', 'Ovocie');

-- Strukoviny
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Fazuľa', 'fazula', 'Strukoviny'),
  ('Šošovica', 'sosovica', 'Strukoviny'),
  ('Hrach', 'hrach', 'Strukoviny'),
  ('Fazuľa biela', 'fazula biela', 'Strukoviny'),
  ('Fazuľa červená', 'fazula cervena', 'Strukoviny'),
  ('Fazuľa farebná', 'fazula farebna', 'Strukoviny'),
  ('Šošovica hnedá', 'sosovica hneda', 'Strukoviny'),
  ('Šošovica červená', 'sosovica cervena', 'Strukoviny'),
  ('Hrach žltý', 'hrach zlty', 'Strukoviny'),
  ('Cícer', 'cicer', 'Strukoviny'),
  ('Sója', 'soja', 'Strukoviny'),
  ('Tofu', 'tofu', 'Strukoviny');

-- Orechy a semená
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Orechy', 'orechy', 'Orechy a semená'),
  ('Vlašské orechy', 'vlasske orechy', 'Orechy a semená'),
  ('Lieskové orechy', 'lieskove orechy', 'Orechy a semená'),
  ('Mandle', 'mandle', 'Orechy a semená'),
  ('Mandľové lupienky', 'mandlove lupienky', 'Orechy a semená'),
  ('Kešu orechy', 'kesu orechy', 'Orechy a semená'),
  ('Arašidy', 'arasidy', 'Orechy a semená'),
  ('Pistácie', 'pistacie', 'Orechy a semená'),
  ('Píniové oriešky', 'piniove oriesky', 'Orechy a semená'),
  ('Pekanové orechy', 'pekanove orechy', 'Orechy a semená'),
  ('Gaštany', 'gastany', 'Orechy a semená'),
  ('Slnečnicové semienka', 'slnecnicove semienka', 'Orechy a semená'),
  ('Tekvicové semienka', 'tekvicove semienka', 'Orechy a semená'),
  ('Sezamové semienka', 'sezamove semienka', 'Orechy a semená'),
  ('Ľanové semienka', 'lanove semienka', 'Orechy a semená'),
  ('Chia semienka', 'chia semienka', 'Orechy a semená'),
  ('Mak', 'mak', 'Orechy a semená'),
  ('Arašidové maslo', 'arasidove maslo', 'Orechy a semená');

-- Bylinky a koreniny
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Čierne korenie', 'cierne korenie', 'Bylinky a koreniny'),
  ('Rasca', 'rasca', 'Bylinky a koreniny'),
  ('Škorica', 'skorica', 'Bylinky a koreniny'),
  ('Paprika mletá', 'paprika mleta', 'Bylinky a koreniny'),
  ('Čili', 'cili', 'Bylinky a koreniny'),
  ('Bujón', 'bujon', 'Bylinky a koreniny'),
  ('Korenie na kurča', 'korenie na kurca', 'Bylinky a koreniny'),
  ('Gyros korenie', 'gyros korenie', 'Bylinky a koreniny'),
  ('Soľ', 'sol', 'Bylinky a koreniny'),
  ('Čierne korenie mleté', 'cierne korenie mlete', 'Bylinky a koreniny'),
  ('Čierne korenie celé', 'cierne korenie cele', 'Bylinky a koreniny'),
  ('Nové korenie', 'nove korenie', 'Bylinky a koreniny'),
  ('Bobkový list', 'bobkovy list', 'Bylinky a koreniny'),
  ('Paprika mletá sladká', 'paprika mleta sladka', 'Bylinky a koreniny'),
  ('Paprika mletá štipľavá', 'paprika mleta stiplava', 'Bylinky a koreniny'),
  ('Paprika mletá údená', 'paprika mleta udena', 'Bylinky a koreniny'),
  ('Rasca celá', 'rasca cela', 'Bylinky a koreniny'),
  ('Rasca mletá', 'rasca mleta', 'Bylinky a koreniny'),
  ('Majoránka', 'majoranka', 'Bylinky a koreniny'),
  ('Oregano', 'oregano', 'Bylinky a koreniny'),
  ('Bazalka', 'bazalka', 'Bylinky a koreniny'),
  ('Tymián', 'tymian', 'Bylinky a koreniny'),
  ('Rozmarín', 'rozmarin', 'Bylinky a koreniny'),
  ('Šalvia', 'salvia', 'Bylinky a koreniny'),
  ('Petržlenová vňať', 'petrzlenova vnat', 'Bylinky a koreniny'),
  ('Pažítka', 'pazitka', 'Bylinky a koreniny'),
  ('Kôpor', 'kopor', 'Bylinky a koreniny'),
  ('Koriander', 'koriander', 'Bylinky a koreniny'),
  ('Mäta', 'mata', 'Bylinky a koreniny'),
  ('Ligurček', 'ligurcek', 'Bylinky a koreniny'),
  ('Estragón', 'estragon', 'Bylinky a koreniny'),
  ('Škorica mletá', 'skorica mleta', 'Bylinky a koreniny'),
  ('Škorica celá', 'skorica cela', 'Bylinky a koreniny'),
  ('Klinčeky', 'klinceky', 'Bylinky a koreniny'),
  ('Muškátový oriešok', 'muskatovy oriesok', 'Bylinky a koreniny'),
  ('Badián', 'badian', 'Bylinky a koreniny'),
  ('Kardamóm', 'kardamom', 'Bylinky a koreniny'),
  ('Kurkuma', 'kurkuma', 'Bylinky a koreniny'),
  ('Kari korenie', 'kari korenie', 'Bylinky a koreniny'),
  ('Rímska rasca', 'rimska rasca', 'Bylinky a koreniny'),
  ('Čili mleté', 'cili mlete', 'Bylinky a koreniny'),
  ('Cesnak sušený', 'cesnak suseny', 'Bylinky a koreniny'),
  ('Zázvor mletý', 'zazvor mlety', 'Bylinky a koreniny'),
  ('Provensálske bylinky', 'provensalske bylinky', 'Bylinky a koreniny'),
  ('Grilovacie korenie', 'grilovacie korenie', 'Bylinky a koreniny'),
  ('Perníkové korenie', 'pernikove korenie', 'Bylinky a koreniny'),
  ('Vegeta', 'vegeta', 'Bylinky a koreniny'),
  ('Bujón zeleninový', 'bujon zeleninovy', 'Bylinky a koreniny'),
  ('Bujón kurací', 'bujon kuraci', 'Bylinky a koreniny'),
  ('Bujón hovädzí', 'bujon hovadzi', 'Bylinky a koreniny');

-- Oleje, tuky a octy
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Olej', 'olej', 'Oleje, tuky a octy'),
  ('Ocot', 'ocot', 'Oleje, tuky a octy'),
  ('Masť', 'mast', 'Oleje, tuky a octy'),
  ('Olej slnečnicový', 'olej slnecnicovy', 'Oleje, tuky a octy'),
  ('Olej repkový', 'olej repkovy', 'Oleje, tuky a octy'),
  ('Olej olivový', 'olej olivovy', 'Oleje, tuky a octy'),
  ('Olej kokosový', 'olej kokosovy', 'Oleje, tuky a octy'),
  ('Olej sezamový', 'olej sezamovy', 'Oleje, tuky a octy'),
  ('Bravčová masť', 'bravcova mast', 'Oleje, tuky a octy'),
  ('Kačacia masť', 'kacacia mast', 'Oleje, tuky a octy'),
  ('Margarín', 'margarin', 'Oleje, tuky a octy'),
  ('Maslo prepustené', 'maslo prepustene', 'Oleje, tuky a octy'),
  ('Ocot kvasný', 'ocot kvasny', 'Oleje, tuky a octy'),
  ('Ocot jablčný', 'ocot jablcny', 'Oleje, tuky a octy'),
  ('Ocot vínny', 'ocot vinny', 'Oleje, tuky a octy'),
  ('Ocot balzamikový', 'ocot balzamikovy', 'Oleje, tuky a octy');

-- Omáčky a dochucovadlá
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Horčica', 'horcica', 'Omáčky a dochucovadlá'),
  ('Horčica plnotučná', 'horcica plnotucna', 'Omáčky a dochucovadlá'),
  ('Horčica dijonská', 'horcica dijonska', 'Omáčky a dochucovadlá'),
  ('Kečup', 'kecup', 'Omáčky a dochucovadlá'),
  ('Majonéza', 'majoneza', 'Omáčky a dochucovadlá'),
  ('Tatárska omáčka', 'tatarska omacka', 'Omáčky a dochucovadlá'),
  ('Paradajkový pretlak', 'paradajkovy pretlak', 'Omáčky a dochucovadlá'),
  ('Paradajky krájané v konzerve', 'paradajky krajane v konzerve', 'Omáčky a dochucovadlá'),
  ('Paradajková passata', 'paradajkova passata', 'Omáčky a dochucovadlá'),
  ('Sójová omáčka', 'sojova omacka', 'Omáčky a dochucovadlá'),
  ('Worcesterová omáčka', 'worcesterova omacka', 'Omáčky a dochucovadlá'),
  ('Rybacia omáčka', 'rybacia omacka', 'Omáčky a dochucovadlá'),
  ('Čili omáčka', 'cili omacka', 'Omáčky a dochucovadlá'),
  ('Tabasco', 'tabasco', 'Omáčky a dochucovadlá'),
  ('Pesto bazalkové', 'pesto bazalkove', 'Omáčky a dochucovadlá'),
  ('Kapary', 'kapary', 'Omáčky a dochucovadlá'),
  ('Citrónová šťava', 'citronova stava', 'Omáčky a dochucovadlá'),
  ('Kokosové mlieko', 'kokosove mlieko', 'Omáčky a dochucovadlá'),
  ('Sterilizovaná kukurica', 'sterilizovana kukurica', 'Omáčky a dochucovadlá'),
  ('Sterilizovaný hrášok', 'sterilizovany hrasok', 'Omáčky a dochucovadlá'),
  ('Fazuľa v konzerve', 'fazula v konzerve', 'Omáčky a dochucovadlá'),
  ('Cícer v konzerve', 'cicer v konzerve', 'Omáčky a dochucovadlá'),
  ('Kompót broskyňový', 'kompot broskynovy', 'Omáčky a dochucovadlá'),
  ('Kompót ananásový', 'kompot ananasovy', 'Omáčky a dochucovadlá');

-- Nápoje a alkohol
INSERT IGNORE INTO suroviny (nazov, kluc, kategoria) VALUES
  ('Vývar', 'vyvar', 'Nápoje a alkohol'),
  ('Víno', 'vino', 'Nápoje a alkohol'),
  ('Voda', 'voda', 'Nápoje a alkohol'),
  ('Voda sýtená', 'voda sytena', 'Nápoje a alkohol'),
  ('Vývar zeleninový', 'vyvar zeleninovy', 'Nápoje a alkohol'),
  ('Vývar kurací', 'vyvar kuraci', 'Nápoje a alkohol'),
  ('Vývar hovädzí', 'vyvar hovadzi', 'Nápoje a alkohol'),
  ('Víno biele', 'vino biele', 'Nápoje a alkohol'),
  ('Víno červené', 'vino cervene', 'Nápoje a alkohol'),
  ('Pivo', 'pivo', 'Nápoje a alkohol'),
  ('Rum', 'rum', 'Nápoje a alkohol'),
  ('Káva', 'kava', 'Nápoje a alkohol'),
  ('Čaj čierny', 'caj cierny', 'Nápoje a alkohol'),
  ('Džús pomarančový', 'dzus pomarancovy', 'Nápoje a alkohol');


-- Preklady údajov (3.8): recepty, suroviny, kategórie, nákup… pre tých, čo majú appku po česky.
-- Kľúč je SHA1 slovenského textu (medzery zjednotené) — zmenený recept má nový kľúč a preloží sa znova.
-- zdroj: zoznam = preložené vopred (zoznam surovín), ai = preložila AI pri prvom zobrazení.
CREATE TABLE IF NOT EXISTS `preklady` (
  `jazyk` varchar(5) NOT NULL,
  `kluc` char(40) NOT NULL,
  `sk` text NOT NULL,
  `preklad` text NOT NULL,
  `zdroj` varchar(10) NOT NULL DEFAULT 'ai',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`jazyk`,`kluc`),
  KEY `idx_preklady_zdroj` (`zdroj`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Zoznam surovín po česky (zdroj = zoznam). INSERT IGNORE — opakované spustenie nič nezdvojí.
INSERT IGNORE INTO `preklady` (`jazyk`, `kluc`, `sk`, `preklad`, `zdroj`) VALUES
('cs', SHA1('Múka'), 'Múka', 'Mouka', 'zoznam'),
('cs', SHA1('Krupica'), 'Krupica', 'Krupice', 'zoznam'),
('cs', SHA1('Bageta'), 'Bageta', 'Bageta', 'zoznam'),
('cs', SHA1('Múka hladká'), 'Múka hladká', 'Mouka hladká', 'zoznam'),
('cs', SHA1('Múka polohrubá'), 'Múka polohrubá', 'Mouka polohrubá', 'zoznam'),
('cs', SHA1('Múka hrubá'), 'Múka hrubá', 'Mouka hrubá', 'zoznam'),
('cs', SHA1('Múka celozrnná'), 'Múka celozrnná', 'Mouka celozrnná', 'zoznam'),
('cs', SHA1('Múka špaldová'), 'Múka špaldová', 'Mouka špaldová', 'zoznam'),
('cs', SHA1('Múka ražná'), 'Múka ražná', 'Mouka žitná', 'zoznam'),
('cs', SHA1('Múka kukuričná'), 'Múka kukuričná', 'Mouka kukuřičná', 'zoznam'),
('cs', SHA1('Múka ryžová'), 'Múka ryžová', 'Mouka rýžová', 'zoznam'),
('cs', SHA1('Múka mandľová'), 'Múka mandľová', 'Mouka mandlová', 'zoznam'),
('cs', SHA1('Krupica detská'), 'Krupica detská', 'Krupice dětská', 'zoznam'),
('cs', SHA1('Krupica hrubá'), 'Krupica hrubá', 'Krupice hrubá', 'zoznam'),
('cs', SHA1('Ovsené vločky'), 'Ovsené vločky', 'Ovesné vločky', 'zoznam'),
('cs', SHA1('Strúhanka'), 'Strúhanka', 'Strouhanka', 'zoznam'),
('cs', SHA1('Kukuričný škrob'), 'Kukuričný škrob', 'Kukuřičný škrob', 'zoznam'),
('cs', SHA1('Zemiakový škrob'), 'Zemiakový škrob', 'Bramborový škrob', 'zoznam'),
('cs', SHA1('Solamyl'), 'Solamyl', 'Solamyl', 'zoznam'),
('cs', SHA1('Pšeno'), 'Pšeno', 'Jáhly', 'zoznam'),
('cs', SHA1('Pohánka'), 'Pohánka', 'Pohanka', 'zoznam'),
('cs', SHA1('Krúpy'), 'Krúpy', 'Kroupy', 'zoznam'),
('cs', SHA1('Bulgur'), 'Bulgur', 'Bulgur', 'zoznam'),
('cs', SHA1('Kuskus'), 'Kuskus', 'Kuskus', 'zoznam'),
('cs', SHA1('Quinoa'), 'Quinoa', 'Quinoa', 'zoznam'),
('cs', SHA1('Polenta'), 'Polenta', 'Polenta', 'zoznam'),
('cs', SHA1('Chlieb'), 'Chlieb', 'Chléb', 'zoznam'),
('cs', SHA1('Rožok'), 'Rožok', 'Rohlík', 'zoznam'),
('cs', SHA1('Žemľa'), 'Žemľa', 'Houska', 'zoznam'),
('cs', SHA1('Toastový chlieb'), 'Toastový chlieb', 'Toustový chléb', 'zoznam'),
('cs', SHA1('Tortilla'), 'Tortilla', 'Tortilla', 'zoznam'),
('cs', SHA1('Lístkové cesto'), 'Lístkové cesto', 'Listové těsto', 'zoznam'),
('cs', SHA1('Cesto na pizzu'), 'Cesto na pizzu', 'Těsto na pizzu', 'zoznam'),
('cs', SHA1('Cestoviny'), 'Cestoviny', 'Těstoviny', 'zoznam'),
('cs', SHA1('Ryža'), 'Ryža', 'Rýže', 'zoznam'),
('cs', SHA1('Špagety'), 'Špagety', 'Špagety', 'zoznam'),
('cs', SHA1('Cestoviny penne'), 'Cestoviny penne', 'Těstoviny penne', 'zoznam'),
('cs', SHA1('Cestoviny fusilli'), 'Cestoviny fusilli', 'Těstoviny fusilli', 'zoznam'),
('cs', SHA1('Kolienka'), 'Kolienka', 'Kolínka', 'zoznam'),
('cs', SHA1('Široké rezance'), 'Široké rezance', 'Široké nudle', 'zoznam'),
('cs', SHA1('Polievkové rezance'), 'Polievkové rezance', 'Polévkové nudle', 'zoznam'),
('cs', SHA1('Lasagne'), 'Lasagne', 'Lasagne', 'zoznam'),
('cs', SHA1('Tarhoňa'), 'Tarhoňa', 'Tarhoňa', 'zoznam'),
('cs', SHA1('Halušky'), 'Halušky', 'Halušky', 'zoznam'),
('cs', SHA1('Gnocchi'), 'Gnocchi', 'Gnocchi', 'zoznam'),
('cs', SHA1('Ryžové rezance'), 'Ryžové rezance', 'Rýžové nudle', 'zoznam'),
('cs', SHA1('Ryža guľatozrnná'), 'Ryža guľatozrnná', 'Rýže kulatozrnná', 'zoznam'),
('cs', SHA1('Ryža dlhozrnná'), 'Ryža dlhozrnná', 'Rýže dlouhozrnná', 'zoznam'),
('cs', SHA1('Ryža basmati'), 'Ryža basmati', 'Rýže basmati', 'zoznam'),
('cs', SHA1('Ryža jazmínová'), 'Ryža jazmínová', 'Rýže jasmínová', 'zoznam'),
('cs', SHA1('Ryža na rizoto'), 'Ryža na rizoto', 'Rýže na rizoto', 'zoznam'),
('cs', SHA1('Ryža natural'), 'Ryža natural', 'Rýže natural', 'zoznam'),
('cs', SHA1('Cukor'), 'Cukor', 'Cukr', 'zoznam'),
('cs', SHA1('Čokoláda'), 'Čokoláda', 'Čokoláda', 'zoznam'),
('cs', SHA1('Droždie'), 'Droždie', 'Droždí', 'zoznam'),
('cs', SHA1('Džem'), 'Džem', 'Džem', 'zoznam'),
('cs', SHA1('Puding'), 'Puding', 'Pudink', 'zoznam'),
('cs', SHA1('Cukor kryštálový'), 'Cukor kryštálový', 'Cukr krystal', 'zoznam'),
('cs', SHA1('Cukor práškový'), 'Cukor práškový', 'Cukr moučka', 'zoznam'),
('cs', SHA1('Cukor trstinový'), 'Cukor trstinový', 'Cukr třtinový', 'zoznam'),
('cs', SHA1('Cukor vanilkový'), 'Cukor vanilkový', 'Cukr vanilkový', 'zoznam'),
('cs', SHA1('Cukor škoricový'), 'Cukor škoricový', 'Cukr skořicový', 'zoznam'),
('cs', SHA1('Med'), 'Med', 'Med', 'zoznam'),
('cs', SHA1('Javorový sirup'), 'Javorový sirup', 'Javorový sirup', 'zoznam'),
('cs', SHA1('Kypriaci prášok do pečiva'), 'Kypriaci prášok do pečiva', 'Kypřicí prášek do pečiva', 'zoznam'),
('cs', SHA1('Sóda bikarbóna'), 'Sóda bikarbóna', 'Jedlá soda', 'zoznam'),
('cs', SHA1('Droždie čerstvé'), 'Droždie čerstvé', 'Droždí čerstvé', 'zoznam'),
('cs', SHA1('Droždie sušené'), 'Droždie sušené', 'Droždí sušené', 'zoznam'),
('cs', SHA1('Vanilkový extrakt'), 'Vanilkový extrakt', 'Vanilkový extrakt', 'zoznam'),
('cs', SHA1('Vanilkový struk'), 'Vanilkový struk', 'Vanilkový lusk', 'zoznam'),
('cs', SHA1('Vanilkový puding'), 'Vanilkový puding', 'Vanilkový pudink', 'zoznam'),
('cs', SHA1('Čokoládový puding'), 'Čokoládový puding', 'Čokoládový pudink', 'zoznam'),
('cs', SHA1('Želatína'), 'Želatína', 'Želatina', 'zoznam'),
('cs', SHA1('Kakao'), 'Kakao', 'Kakao', 'zoznam'),
('cs', SHA1('Čokoláda horká'), 'Čokoláda horká', 'Čokoláda hořká', 'zoznam'),
('cs', SHA1('Čokoláda mliečna'), 'Čokoláda mliečna', 'Čokoláda mléčná', 'zoznam'),
('cs', SHA1('Čokoláda biela'), 'Čokoláda biela', 'Čokoláda bílá', 'zoznam'),
('cs', SHA1('Čokoládová poleva'), 'Čokoládová poleva', 'Čokoládová poleva', 'zoznam'),
('cs', SHA1('Kokos strúhaný'), 'Kokos strúhaný', 'Kokos strouhaný', 'zoznam'),
('cs', SHA1('Mak mletý'), 'Mak mletý', 'Mák mletý', 'zoznam'),
('cs', SHA1('Hrozienka'), 'Hrozienka', 'Rozinky', 'zoznam'),
('cs', SHA1('Lekvár slivkový'), 'Lekvár slivkový', 'Povidla švestková', 'zoznam'),
('cs', SHA1('Džem marhuľový'), 'Džem marhuľový', 'Džem meruňkový', 'zoznam'),
('cs', SHA1('Džem jahodový'), 'Džem jahodový', 'Džem jahodový', 'zoznam'),
('cs', SHA1('Piškóty'), 'Piškóty', 'Piškoty', 'zoznam'),
('cs', SHA1('Maslové sušienky'), 'Maslové sušienky', 'Máslové sušenky', 'zoznam'),
('cs', SHA1('Nutella'), 'Nutella', 'Nutella', 'zoznam'),
('cs', SHA1('Syr'), 'Syr', 'Sýr', 'zoznam'),
('cs', SHA1('Syr strúhaný'), 'Syr strúhaný', 'Sýr strouhaný', 'zoznam'),
('cs', SHA1('Syr camembert'), 'Syr camembert', 'Sýr camembert', 'zoznam'),
('cs', SHA1('Smotana'), 'Smotana', 'Smetana', 'zoznam'),
('cs', SHA1('Jogurt'), 'Jogurt', 'Jogurt', 'zoznam'),
('cs', SHA1('Tvaroh'), 'Tvaroh', 'Tvaroh', 'zoznam'),
('cs', SHA1('Šľahačka'), 'Šľahačka', 'Šlehačka', 'zoznam'),
('cs', SHA1('Vajcia'), 'Vajcia', 'Vejce', 'zoznam'),
('cs', SHA1('Mlieko'), 'Mlieko', 'Mléko', 'zoznam'),
('cs', SHA1('Mlieko kondenzované'), 'Mlieko kondenzované', 'Mléko kondenzované', 'zoznam'),
('cs', SHA1('Mlieko sušené'), 'Mlieko sušené', 'Mléko sušené', 'zoznam'),
('cs', SHA1('Maslo'), 'Maslo', 'Máslo', 'zoznam'),
('cs', SHA1('Smotana na varenie'), 'Smotana na varenie', 'Smetana na vaření', 'zoznam'),
('cs', SHA1('Smotana na šľahanie'), 'Smotana na šľahanie', 'Smetana ke šlehání', 'zoznam'),
('cs', SHA1('Smotana kyslá'), 'Smotana kyslá', 'Zakysaná smetana', 'zoznam'),
('cs', SHA1('Jogurt biely'), 'Jogurt biely', 'Jogurt bílý', 'zoznam'),
('cs', SHA1('Jogurt grécky'), 'Jogurt grécky', 'Jogurt řecký', 'zoznam'),
('cs', SHA1('Kefír'), 'Kefír', 'Kefír', 'zoznam'),
('cs', SHA1('Cmar'), 'Cmar', 'Podmáslí', 'zoznam'),
('cs', SHA1('Tvaroh hrudkovitý'), 'Tvaroh hrudkovitý', 'Tvaroh hrudkovitý', 'zoznam'),
('cs', SHA1('Tvaroh mäkký'), 'Tvaroh mäkký', 'Tvaroh měkký', 'zoznam'),
('cs', SHA1('Bryndza'), 'Bryndza', 'Brynza', 'zoznam'),
('cs', SHA1('Syr eidam'), 'Syr eidam', 'Sýr eidam', 'zoznam'),
('cs', SHA1('Syr gouda'), 'Syr gouda', 'Sýr gouda', 'zoznam'),
('cs', SHA1('Syr čedar'), 'Syr čedar', 'Sýr čedar', 'zoznam'),
('cs', SHA1('Syr parmezán'), 'Syr parmezán', 'Sýr parmazán', 'zoznam'),
('cs', SHA1('Syr mozzarella'), 'Syr mozzarella', 'Sýr mozzarella', 'zoznam'),
('cs', SHA1('Syr feta'), 'Syr feta', 'Sýr feta', 'zoznam'),
('cs', SHA1('Syr niva'), 'Syr niva', 'Sýr niva', 'zoznam'),
('cs', SHA1('Syr hermelín'), 'Syr hermelín', 'Sýr hermelín', 'zoznam'),
('cs', SHA1('Syr tavený'), 'Syr tavený', 'Sýr tavený', 'zoznam'),
('cs', SHA1('Syr údený'), 'Syr údený', 'Sýr uzený', 'zoznam'),
('cs', SHA1('Oštiepok'), 'Oštiepok', 'Oštěpek', 'zoznam'),
('cs', SHA1('Parenica'), 'Parenica', 'Parenica', 'zoznam'),
('cs', SHA1('Mascarpone'), 'Mascarpone', 'Mascarpone', 'zoznam'),
('cs', SHA1('Ricotta'), 'Ricotta', 'Ricotta', 'zoznam'),
('cs', SHA1('Cottage cheese'), 'Cottage cheese', 'Cottage cheese', 'zoznam'),
('cs', SHA1('Syr balkánsky'), 'Syr balkánsky', 'Sýr balkánský', 'zoznam'),
('cs', SHA1('Syr halloumi'), 'Syr halloumi', 'Sýr halloumi', 'zoznam'),
('cs', SHA1('Žervé'), 'Žervé', 'Žervé', 'zoznam'),
('cs', SHA1('Kuracie mäso'), 'Kuracie mäso', 'Kuřecí maso', 'zoznam'),
('cs', SHA1('Bravčové mäso'), 'Bravčové mäso', 'Vepřové maso', 'zoznam'),
('cs', SHA1('Hovädzie mäso'), 'Hovädzie mäso', 'Hovězí maso', 'zoznam'),
('cs', SHA1('Morčacie mäso'), 'Morčacie mäso', 'Krůtí maso', 'zoznam'),
('cs', SHA1('Mleté mäso'), 'Mleté mäso', 'Mleté maso', 'zoznam'),
('cs', SHA1('Anglická slanina'), 'Anglická slanina', 'Anglická slanina', 'zoznam'),
('cs', SHA1('Kuracie prsia'), 'Kuracie prsia', 'Kuřecí prsa', 'zoznam'),
('cs', SHA1('Kuracie stehná'), 'Kuracie stehná', 'Kuřecí stehna', 'zoznam'),
('cs', SHA1('Kuracie krídla'), 'Kuracie krídla', 'Kuřecí křídla', 'zoznam'),
('cs', SHA1('Kurča celé'), 'Kurča celé', 'Kuře celé', 'zoznam'),
('cs', SHA1('Kuracia pečeň'), 'Kuracia pečeň', 'Kuřecí játra', 'zoznam'),
('cs', SHA1('Morčacie prsia'), 'Morčacie prsia', 'Krůtí prsa', 'zoznam'),
('cs', SHA1('Kačacie prsia'), 'Kačacie prsia', 'Kachní prsa', 'zoznam'),
('cs', SHA1('Kačacie stehná'), 'Kačacie stehná', 'Kachní stehna', 'zoznam'),
('cs', SHA1('Bravčové karé'), 'Bravčové karé', 'Vepřová kotleta', 'zoznam'),
('cs', SHA1('Bravčová krkovička'), 'Bravčová krkovička', 'Vepřová krkovice', 'zoznam'),
('cs', SHA1('Bravčové pliecko'), 'Bravčové pliecko', 'Vepřová plec', 'zoznam'),
('cs', SHA1('Bravčové stehno'), 'Bravčové stehno', 'Vepřová kýta', 'zoznam'),
('cs', SHA1('Bravčová panenka'), 'Bravčová panenka', 'Vepřová panenka', 'zoznam'),
('cs', SHA1('Bravčový bôčik'), 'Bravčový bôčik', 'Vepřový bůček', 'zoznam'),
('cs', SHA1('Bravčové rebrá'), 'Bravčové rebrá', 'Vepřová žebra', 'zoznam'),
('cs', SHA1('Bravčové koleno'), 'Bravčové koleno', 'Vepřové koleno', 'zoznam'),
('cs', SHA1('Hovädzie predné'), 'Hovädzie predné', 'Hovězí přední', 'zoznam'),
('cs', SHA1('Hovädzie zadné'), 'Hovädzie zadné', 'Hovězí zadní', 'zoznam'),
('cs', SHA1('Hovädzia sviečkovica'), 'Hovädzia sviečkovica', 'Hovězí svíčková', 'zoznam'),
('cs', SHA1('Hovädzia roštenka'), 'Hovädzia roštenka', 'Hovězí roštěná', 'zoznam'),
('cs', SHA1('Teľacie mäso'), 'Teľacie mäso', 'Telecí maso', 'zoznam'),
('cs', SHA1('Jahňacie mäso'), 'Jahňacie mäso', 'Jehněčí maso', 'zoznam'),
('cs', SHA1('Králik'), 'Králik', 'Králík', 'zoznam'),
('cs', SHA1('Mleté mäso bravčové'), 'Mleté mäso bravčové', 'Mleté maso vepřové', 'zoznam'),
('cs', SHA1('Mleté mäso hovädzie'), 'Mleté mäso hovädzie', 'Mleté maso hovězí', 'zoznam'),
('cs', SHA1('Mleté mäso miešané'), 'Mleté mäso miešané', 'Mleté maso míchané', 'zoznam'),
('cs', SHA1('Slanina'), 'Slanina', 'Slanina', 'zoznam'),
('cs', SHA1('Slanina údená'), 'Slanina údená', 'Slanina uzená', 'zoznam'),
('cs', SHA1('Šunka'), 'Šunka', 'Šunka', 'zoznam'),
('cs', SHA1('Klobása'), 'Klobása', 'Klobása', 'zoznam'),
('cs', SHA1('Saláma'), 'Saláma', 'Salám', 'zoznam'),
('cs', SHA1('Párky'), 'Párky', 'Párky', 'zoznam'),
('cs', SHA1('Špekáčiky'), 'Špekáčiky', 'Špekáčky', 'zoznam'),
('cs', SHA1('Údené mäso'), 'Údené mäso', 'Uzené maso', 'zoznam'),
('cs', SHA1('Údené koleno'), 'Údené koleno', 'Uzené koleno', 'zoznam'),
('cs', SHA1('Oškvarky'), 'Oškvarky', 'Škvarky', 'zoznam'),
('cs', SHA1('Ryba'), 'Ryba', 'Ryba', 'zoznam'),
('cs', SHA1('Tuniak'), 'Tuniak', 'Tuňák', 'zoznam'),
('cs', SHA1('Losos'), 'Losos', 'Losos', 'zoznam'),
('cs', SHA1('Losos údený'), 'Losos údený', 'Losos uzený', 'zoznam'),
('cs', SHA1('Treska'), 'Treska', 'Treska', 'zoznam'),
('cs', SHA1('Pstruh'), 'Pstruh', 'Pstruh', 'zoznam'),
('cs', SHA1('Kapor'), 'Kapor', 'Kapr', 'zoznam'),
('cs', SHA1('Zubáč'), 'Zubáč', 'Candát', 'zoznam'),
('cs', SHA1('Makrela'), 'Makrela', 'Makrela', 'zoznam'),
('cs', SHA1('Tuniak v konzerve'), 'Tuniak v konzerve', 'Tuňák v konzervě', 'zoznam'),
('cs', SHA1('Sardinky'), 'Sardinky', 'Sardinky', 'zoznam'),
('cs', SHA1('Ančovičky'), 'Ančovičky', 'Ančovičky', 'zoznam'),
('cs', SHA1('Rybie filé'), 'Rybie filé', 'Rybí filé', 'zoznam'),
('cs', SHA1('Krevety'), 'Krevety', 'Krevety', 'zoznam'),
('cs', SHA1('Mušle'), 'Mušle', 'Mušle', 'zoznam'),
('cs', SHA1('Kalamáre'), 'Kalamáre', 'Kalamáry', 'zoznam'),
('cs', SHA1('Paprika'), 'Paprika', 'Paprika', 'zoznam'),
('cs', SHA1('Kapusta'), 'Kapusta', 'Zelí', 'zoznam'),
('cs', SHA1('Šalát'), 'Šalát', 'Salát', 'zoznam'),
('cs', SHA1('Tekvica'), 'Tekvica', 'Dýně', 'zoznam'),
('cs', SHA1('Huby'), 'Huby', 'Houby', 'zoznam'),
('cs', SHA1('Uhorka'), 'Uhorka', 'Okurka', 'zoznam'),
('cs', SHA1('Olivy'), 'Olivy', 'Olivy', 'zoznam'),
('cs', SHA1('Koreňová zelenina'), 'Koreňová zelenina', 'Kořenová zelenina', 'zoznam'),
('cs', SHA1('Mrazená zelenina'), 'Mrazená zelenina', 'Mražená zelenina', 'zoznam'),
('cs', SHA1('Hranolky'), 'Hranolky', 'Hranolky', 'zoznam'),
('cs', SHA1('Zemiaky'), 'Zemiaky', 'Brambory', 'zoznam'),
('cs', SHA1('Batáty'), 'Batáty', 'Batáty', 'zoznam'),
('cs', SHA1('Cibuľa'), 'Cibuľa', 'Cibule', 'zoznam'),
('cs', SHA1('Cibuľa červená'), 'Cibuľa červená', 'Cibule červená', 'zoznam'),
('cs', SHA1('Cibuľa jarná'), 'Cibuľa jarná', 'Cibulka jarní', 'zoznam'),
('cs', SHA1('Šalotka'), 'Šalotka', 'Šalotka', 'zoznam'),
('cs', SHA1('Cesnak'), 'Cesnak', 'Česnek', 'zoznam'),
('cs', SHA1('Pór'), 'Pór', 'Pórek', 'zoznam'),
('cs', SHA1('Mrkva'), 'Mrkva', 'Mrkev', 'zoznam'),
('cs', SHA1('Petržlen koreň'), 'Petržlen koreň', 'Petržel kořen', 'zoznam'),
('cs', SHA1('Zeler buľvový'), 'Zeler buľvový', 'Celer bulvový', 'zoznam'),
('cs', SHA1('Zeler stopkový'), 'Zeler stopkový', 'Celer řapíkatý', 'zoznam'),
('cs', SHA1('Paštrnák'), 'Paštrnák', 'Pastinák', 'zoznam'),
('cs', SHA1('Kaleráb'), 'Kaleráb', 'Kedluben', 'zoznam'),
('cs', SHA1('Reďkovka'), 'Reďkovka', 'Ředkvička', 'zoznam'),
('cs', SHA1('Cvikla'), 'Cvikla', 'Červená řepa', 'zoznam'),
('cs', SHA1('Paradajky'), 'Paradajky', 'Rajčata', 'zoznam'),
('cs', SHA1('Paradajky cherry'), 'Paradajky cherry', 'Rajčata cherry', 'zoznam'),
('cs', SHA1('Paprika červená'), 'Paprika červená', 'Paprika červená', 'zoznam'),
('cs', SHA1('Paprika žltá'), 'Paprika žltá', 'Paprika žlutá', 'zoznam'),
('cs', SHA1('Paprika zelená'), 'Paprika zelená', 'Paprika zelená', 'zoznam'),
('cs', SHA1('Čili paprička'), 'Čili paprička', 'Chilli paprička', 'zoznam'),
('cs', SHA1('Uhorka šalátová'), 'Uhorka šalátová', 'Okurka salátová', 'zoznam'),
('cs', SHA1('Uhorky kyslé'), 'Uhorky kyslé', 'Okurky kyselé', 'zoznam'),
('cs', SHA1('Cuketa'), 'Cuketa', 'Cuketa', 'zoznam'),
('cs', SHA1('Baklažán'), 'Baklažán', 'Lilek', 'zoznam'),
('cs', SHA1('Tekvica hokkaido'), 'Tekvica hokkaido', 'Dýně hokkaido', 'zoznam'),
('cs', SHA1('Tekvica maslová'), 'Tekvica maslová', 'Dýně máslová', 'zoznam'),
('cs', SHA1('Kapusta biela'), 'Kapusta biela', 'Zelí bílé', 'zoznam'),
('cs', SHA1('Kapusta červená'), 'Kapusta červená', 'Zelí červené', 'zoznam'),
('cs', SHA1('Kapusta kyslá'), 'Kapusta kyslá', 'Zelí kysané', 'zoznam'),
('cs', SHA1('Kapusta čínska'), 'Kapusta čínska', 'Zelí čínské', 'zoznam'),
('cs', SHA1('Kel hlávkový'), 'Kel hlávkový', 'Kapusta hlávková', 'zoznam'),
('cs', SHA1('Kel kučeravý'), 'Kel kučeravý', 'Kapusta kadeřavá', 'zoznam'),
('cs', SHA1('Ružičkový kel'), 'Ružičkový kel', 'Růžičková kapusta', 'zoznam'),
('cs', SHA1('Brokolica'), 'Brokolica', 'Brokolice', 'zoznam'),
('cs', SHA1('Karfiol'), 'Karfiol', 'Květák', 'zoznam'),
('cs', SHA1('Špenát'), 'Špenát', 'Špenát', 'zoznam'),
('cs', SHA1('Šalát hlávkový'), 'Šalát hlávkový', 'Salát hlávkový', 'zoznam'),
('cs', SHA1('Šalát ľadový'), 'Šalát ľadový', 'Salát ledový', 'zoznam'),
('cs', SHA1('Rukola'), 'Rukola', 'Rukola', 'zoznam'),
('cs', SHA1('Poľníček'), 'Poľníček', 'Polníček', 'zoznam'),
('cs', SHA1('Špargľa'), 'Špargľa', 'Chřest', 'zoznam'),
('cs', SHA1('Hrášok'), 'Hrášok', 'Hrášek', 'zoznam'),
('cs', SHA1('Kukurica'), 'Kukurica', 'Kukuřice', 'zoznam'),
('cs', SHA1('Fazuľové struky'), 'Fazuľové struky', 'Fazolové lusky', 'zoznam'),
('cs', SHA1('Šampiňóny'), 'Šampiňóny', 'Žampiony', 'zoznam'),
('cs', SHA1('Hliva ustricová'), 'Hliva ustricová', 'Hlíva ústřičná', 'zoznam'),
('cs', SHA1('Hríby sušené'), 'Hríby sušené', 'Hřiby sušené', 'zoznam'),
('cs', SHA1('Lesné huby'), 'Lesné huby', 'Lesní houby', 'zoznam'),
('cs', SHA1('Avokádo'), 'Avokádo', 'Avokádo', 'zoznam'),
('cs', SHA1('Olivy zelené'), 'Olivy zelené', 'Olivy zelené', 'zoznam'),
('cs', SHA1('Olivy čierne'), 'Olivy čierne', 'Olivy černé', 'zoznam'),
('cs', SHA1('Zázvor'), 'Zázvor', 'Zázvor', 'zoznam'),
('cs', SHA1('Chren'), 'Chren', 'Křen', 'zoznam'),
('cs', SHA1('Lesné ovocie'), 'Lesné ovocie', 'Lesní ovoce', 'zoznam'),
('cs', SHA1('Jablká'), 'Jablká', 'Jablka', 'zoznam'),
('cs', SHA1('Hrušky'), 'Hrušky', 'Hrušky', 'zoznam'),
('cs', SHA1('Banány'), 'Banány', 'Banány', 'zoznam'),
('cs', SHA1('Citrón'), 'Citrón', 'Citron', 'zoznam'),
('cs', SHA1('Limetka'), 'Limetka', 'Limetka', 'zoznam'),
('cs', SHA1('Pomaranč'), 'Pomaranč', 'Pomeranč', 'zoznam'),
('cs', SHA1('Mandarínky'), 'Mandarínky', 'Mandarinky', 'zoznam'),
('cs', SHA1('Grapefruit'), 'Grapefruit', 'Grapefruit', 'zoznam'),
('cs', SHA1('Jahody'), 'Jahody', 'Jahody', 'zoznam'),
('cs', SHA1('Maliny'), 'Maliny', 'Maliny', 'zoznam'),
('cs', SHA1('Čučoriedky'), 'Čučoriedky', 'Borůvky', 'zoznam'),
('cs', SHA1('Černice'), 'Černice', 'Ostružiny', 'zoznam'),
('cs', SHA1('Ríbezle'), 'Ríbezle', 'Rybíz', 'zoznam'),
('cs', SHA1('Brusnice'), 'Brusnice', 'Brusinky', 'zoznam'),
('cs', SHA1('Čerešne'), 'Čerešne', 'Třešně', 'zoznam'),
('cs', SHA1('Višne'), 'Višne', 'Višně', 'zoznam'),
('cs', SHA1('Marhule'), 'Marhule', 'Meruňky', 'zoznam'),
('cs', SHA1('Broskyne'), 'Broskyne', 'Broskve', 'zoznam'),
('cs', SHA1('Nektárinky'), 'Nektárinky', 'Nektarinky', 'zoznam'),
('cs', SHA1('Slivky'), 'Slivky', 'Švestky', 'zoznam'),
('cs', SHA1('Hrozno'), 'Hrozno', 'Hroznové víno', 'zoznam'),
('cs', SHA1('Kiwi'), 'Kiwi', 'Kiwi', 'zoznam'),
('cs', SHA1('Ananás'), 'Ananás', 'Ananas', 'zoznam'),
('cs', SHA1('Mango'), 'Mango', 'Mango', 'zoznam'),
('cs', SHA1('Melón červený'), 'Melón červený', 'Meloun červený', 'zoznam'),
('cs', SHA1('Melón žltý'), 'Melón žltý', 'Meloun žlutý', 'zoznam'),
('cs', SHA1('Granátové jablko'), 'Granátové jablko', 'Granátové jablko', 'zoznam'),
('cs', SHA1('Figy'), 'Figy', 'Fíky', 'zoznam'),
('cs', SHA1('Datle'), 'Datle', 'Datle', 'zoznam'),
('cs', SHA1('Sušené slivky'), 'Sušené slivky', 'Sušené švestky', 'zoznam'),
('cs', SHA1('Sušené marhule'), 'Sušené marhule', 'Sušené meruňky', 'zoznam'),
('cs', SHA1('Sušené brusnice'), 'Sušené brusnice', 'Sušené brusinky', 'zoznam'),
('cs', SHA1('Rebarbora'), 'Rebarbora', 'Rebarbora', 'zoznam'),
('cs', SHA1('Fazuľa'), 'Fazuľa', 'Fazole', 'zoznam'),
('cs', SHA1('Šošovica'), 'Šošovica', 'Čočka', 'zoznam'),
('cs', SHA1('Hrach'), 'Hrach', 'Hrách', 'zoznam'),
('cs', SHA1('Fazuľa biela'), 'Fazuľa biela', 'Fazole bílé', 'zoznam'),
('cs', SHA1('Fazuľa červená'), 'Fazuľa červená', 'Fazole červené', 'zoznam'),
('cs', SHA1('Fazuľa farebná'), 'Fazuľa farebná', 'Fazole barevné', 'zoznam'),
('cs', SHA1('Šošovica hnedá'), 'Šošovica hnedá', 'Čočka hnědá', 'zoznam'),
('cs', SHA1('Šošovica červená'), 'Šošovica červená', 'Čočka červená', 'zoznam'),
('cs', SHA1('Hrach žltý'), 'Hrach žltý', 'Hrách žlutý', 'zoznam'),
('cs', SHA1('Cícer'), 'Cícer', 'Cizrna', 'zoznam'),
('cs', SHA1('Sója'), 'Sója', 'Sója', 'zoznam'),
('cs', SHA1('Tofu'), 'Tofu', 'Tofu', 'zoznam'),
('cs', SHA1('Orechy'), 'Orechy', 'Ořechy', 'zoznam'),
('cs', SHA1('Vlašské orechy'), 'Vlašské orechy', 'Vlašské ořechy', 'zoznam'),
('cs', SHA1('Lieskové orechy'), 'Lieskové orechy', 'Lískové ořechy', 'zoznam'),
('cs', SHA1('Mandle'), 'Mandle', 'Mandle', 'zoznam'),
('cs', SHA1('Mandľové lupienky'), 'Mandľové lupienky', 'Mandlové lupínky', 'zoznam'),
('cs', SHA1('Kešu orechy'), 'Kešu orechy', 'Kešu ořechy', 'zoznam'),
('cs', SHA1('Arašidy'), 'Arašidy', 'Arašídy', 'zoznam'),
('cs', SHA1('Pistácie'), 'Pistácie', 'Pistácie', 'zoznam'),
('cs', SHA1('Píniové oriešky'), 'Píniové oriešky', 'Piniové oříšky', 'zoznam'),
('cs', SHA1('Pekanové orechy'), 'Pekanové orechy', 'Pekanové ořechy', 'zoznam'),
('cs', SHA1('Gaštany'), 'Gaštany', 'Kaštany', 'zoznam'),
('cs', SHA1('Slnečnicové semienka'), 'Slnečnicové semienka', 'Slunečnicová semínka', 'zoznam'),
('cs', SHA1('Tekvicové semienka'), 'Tekvicové semienka', 'Dýňová semínka', 'zoznam'),
('cs', SHA1('Sezamové semienka'), 'Sezamové semienka', 'Sezamová semínka', 'zoznam'),
('cs', SHA1('Ľanové semienka'), 'Ľanové semienka', 'Lněná semínka', 'zoznam'),
('cs', SHA1('Chia semienka'), 'Chia semienka', 'Chia semínka', 'zoznam'),
('cs', SHA1('Mak'), 'Mak', 'Mák', 'zoznam'),
('cs', SHA1('Arašidové maslo'), 'Arašidové maslo', 'Arašídové máslo', 'zoznam'),
('cs', SHA1('Čierne korenie'), 'Čierne korenie', 'Černý pepř', 'zoznam'),
('cs', SHA1('Rasca'), 'Rasca', 'Kmín', 'zoznam'),
('cs', SHA1('Škorica'), 'Škorica', 'Skořice', 'zoznam'),
('cs', SHA1('Paprika mletá'), 'Paprika mletá', 'Paprika mletá', 'zoznam'),
('cs', SHA1('Čili'), 'Čili', 'Chilli', 'zoznam'),
('cs', SHA1('Bujón'), 'Bujón', 'Bujón', 'zoznam'),
('cs', SHA1('Korenie na kurča'), 'Korenie na kurča', 'Koření na kuře', 'zoznam'),
('cs', SHA1('Gyros korenie'), 'Gyros korenie', 'Gyros koření', 'zoznam'),
('cs', SHA1('Soľ'), 'Soľ', 'Sůl', 'zoznam'),
('cs', SHA1('Čierne korenie mleté'), 'Čierne korenie mleté', 'Černý pepř mletý', 'zoznam'),
('cs', SHA1('Čierne korenie celé'), 'Čierne korenie celé', 'Černý pepř celý', 'zoznam'),
('cs', SHA1('Nové korenie'), 'Nové korenie', 'Nové koření', 'zoznam'),
('cs', SHA1('Bobkový list'), 'Bobkový list', 'Bobkový list', 'zoznam'),
('cs', SHA1('Paprika mletá sladká'), 'Paprika mletá sladká', 'Paprika mletá sladká', 'zoznam'),
('cs', SHA1('Paprika mletá štipľavá'), 'Paprika mletá štipľavá', 'Paprika mletá pálivá', 'zoznam'),
('cs', SHA1('Paprika mletá údená'), 'Paprika mletá údená', 'Paprika mletá uzená', 'zoznam'),
('cs', SHA1('Rasca celá'), 'Rasca celá', 'Kmín celý', 'zoznam'),
('cs', SHA1('Rasca mletá'), 'Rasca mletá', 'Kmín mletý', 'zoznam'),
('cs', SHA1('Majoránka'), 'Majoránka', 'Majoránka', 'zoznam'),
('cs', SHA1('Oregano'), 'Oregano', 'Oregano', 'zoznam'),
('cs', SHA1('Bazalka'), 'Bazalka', 'Bazalka', 'zoznam'),
('cs', SHA1('Tymián'), 'Tymián', 'Tymián', 'zoznam'),
('cs', SHA1('Rozmarín'), 'Rozmarín', 'Rozmarýn', 'zoznam'),
('cs', SHA1('Šalvia'), 'Šalvia', 'Šalvěj', 'zoznam'),
('cs', SHA1('Petržlenová vňať'), 'Petržlenová vňať', 'Petrželová nať', 'zoznam'),
('cs', SHA1('Pažítka'), 'Pažítka', 'Pažitka', 'zoznam'),
('cs', SHA1('Kôpor'), 'Kôpor', 'Kopr', 'zoznam'),
('cs', SHA1('Koriander'), 'Koriander', 'Koriandr', 'zoznam'),
('cs', SHA1('Mäta'), 'Mäta', 'Máta', 'zoznam'),
('cs', SHA1('Ligurček'), 'Ligurček', 'Libeček', 'zoznam'),
('cs', SHA1('Estragón'), 'Estragón', 'Estragon', 'zoznam'),
('cs', SHA1('Škorica mletá'), 'Škorica mletá', 'Skořice mletá', 'zoznam'),
('cs', SHA1('Škorica celá'), 'Škorica celá', 'Skořice celá', 'zoznam'),
('cs', SHA1('Klinčeky'), 'Klinčeky', 'Hřebíček', 'zoznam'),
('cs', SHA1('Muškátový oriešok'), 'Muškátový oriešok', 'Muškátový oříšek', 'zoznam'),
('cs', SHA1('Badián'), 'Badián', 'Badyán', 'zoznam'),
('cs', SHA1('Kardamóm'), 'Kardamóm', 'Kardamom', 'zoznam'),
('cs', SHA1('Kurkuma'), 'Kurkuma', 'Kurkuma', 'zoznam'),
('cs', SHA1('Kari korenie'), 'Kari korenie', 'Kari koření', 'zoznam'),
('cs', SHA1('Rímska rasca'), 'Rímska rasca', 'Římský kmín', 'zoznam'),
('cs', SHA1('Čili mleté'), 'Čili mleté', 'Chilli mleté', 'zoznam'),
('cs', SHA1('Cesnak sušený'), 'Cesnak sušený', 'Česnek sušený', 'zoznam'),
('cs', SHA1('Zázvor mletý'), 'Zázvor mletý', 'Zázvor mletý', 'zoznam'),
('cs', SHA1('Provensálske bylinky'), 'Provensálske bylinky', 'Provensálské bylinky', 'zoznam'),
('cs', SHA1('Grilovacie korenie'), 'Grilovacie korenie', 'Grilovací koření', 'zoznam'),
('cs', SHA1('Perníkové korenie'), 'Perníkové korenie', 'Perníkové koření', 'zoznam'),
('cs', SHA1('Vegeta'), 'Vegeta', 'Vegeta', 'zoznam'),
('cs', SHA1('Bujón zeleninový'), 'Bujón zeleninový', 'Bujón zeleninový', 'zoznam'),
('cs', SHA1('Bujón kurací'), 'Bujón kurací', 'Bujón kuřecí', 'zoznam'),
('cs', SHA1('Bujón hovädzí'), 'Bujón hovädzí', 'Bujón hovězí', 'zoznam'),
('cs', SHA1('Olej'), 'Olej', 'Olej', 'zoznam'),
('cs', SHA1('Ocot'), 'Ocot', 'Ocet', 'zoznam'),
('cs', SHA1('Masť'), 'Masť', 'Sádlo', 'zoznam'),
('cs', SHA1('Olej slnečnicový'), 'Olej slnečnicový', 'Olej slunečnicový', 'zoznam'),
('cs', SHA1('Olej repkový'), 'Olej repkový', 'Olej řepkový', 'zoznam'),
('cs', SHA1('Olej olivový'), 'Olej olivový', 'Olej olivový', 'zoznam'),
('cs', SHA1('Olej kokosový'), 'Olej kokosový', 'Olej kokosový', 'zoznam'),
('cs', SHA1('Olej sezamový'), 'Olej sezamový', 'Olej sezamový', 'zoznam'),
('cs', SHA1('Bravčová masť'), 'Bravčová masť', 'Vepřové sádlo', 'zoznam'),
('cs', SHA1('Kačacia masť'), 'Kačacia masť', 'Kachní sádlo', 'zoznam'),
('cs', SHA1('Margarín'), 'Margarín', 'Margarín', 'zoznam'),
('cs', SHA1('Maslo prepustené'), 'Maslo prepustené', 'Přepuštěné máslo', 'zoznam'),
('cs', SHA1('Ocot kvasný'), 'Ocot kvasný', 'Ocet kvasný', 'zoznam'),
('cs', SHA1('Ocot jablčný'), 'Ocot jablčný', 'Ocet jablečný', 'zoznam'),
('cs', SHA1('Ocot vínny'), 'Ocot vínny', 'Ocet vinný', 'zoznam'),
('cs', SHA1('Ocot balzamikový'), 'Ocot balzamikový', 'Ocet balzamikový', 'zoznam'),
('cs', SHA1('Horčica'), 'Horčica', 'Hořčice', 'zoznam'),
('cs', SHA1('Horčica plnotučná'), 'Horčica plnotučná', 'Hořčice plnotučná', 'zoznam'),
('cs', SHA1('Horčica dijonská'), 'Horčica dijonská', 'Hořčice dijonská', 'zoznam'),
('cs', SHA1('Kečup'), 'Kečup', 'Kečup', 'zoznam'),
('cs', SHA1('Majonéza'), 'Majonéza', 'Majonéza', 'zoznam'),
('cs', SHA1('Tatárska omáčka'), 'Tatárska omáčka', 'Tatarská omáčka', 'zoznam'),
('cs', SHA1('Paradajkový pretlak'), 'Paradajkový pretlak', 'Rajčatový protlak', 'zoznam'),
('cs', SHA1('Paradajky krájané v konzerve'), 'Paradajky krájané v konzerve', 'Krájená rajčata v konzervě', 'zoznam'),
('cs', SHA1('Paradajková passata'), 'Paradajková passata', 'Rajčatová passata', 'zoznam'),
('cs', SHA1('Sójová omáčka'), 'Sójová omáčka', 'Sójová omáčka', 'zoznam'),
('cs', SHA1('Worcesterová omáčka'), 'Worcesterová omáčka', 'Worcesterová omáčka', 'zoznam'),
('cs', SHA1('Rybacia omáčka'), 'Rybacia omáčka', 'Rybí omáčka', 'zoznam'),
('cs', SHA1('Čili omáčka'), 'Čili omáčka', 'Chilli omáčka', 'zoznam'),
('cs', SHA1('Tabasco'), 'Tabasco', 'Tabasco', 'zoznam'),
('cs', SHA1('Pesto bazalkové'), 'Pesto bazalkové', 'Pesto bazalkové', 'zoznam'),
('cs', SHA1('Kapary'), 'Kapary', 'Kapary', 'zoznam'),
('cs', SHA1('Citrónová šťava'), 'Citrónová šťava', 'Citronová šťáva', 'zoznam'),
('cs', SHA1('Kokosové mlieko'), 'Kokosové mlieko', 'Kokosové mléko', 'zoznam'),
('cs', SHA1('Sterilizovaná kukurica'), 'Sterilizovaná kukurica', 'Sterilovaná kukuřice', 'zoznam'),
('cs', SHA1('Sterilizovaný hrášok'), 'Sterilizovaný hrášok', 'Sterilovaný hrášek', 'zoznam'),
('cs', SHA1('Fazuľa v konzerve'), 'Fazuľa v konzerve', 'Fazole v konzervě', 'zoznam'),
('cs', SHA1('Cícer v konzerve'), 'Cícer v konzerve', 'Cizrna v konzervě', 'zoznam'),
('cs', SHA1('Kompót broskyňový'), 'Kompót broskyňový', 'Kompot broskvový', 'zoznam'),
('cs', SHA1('Kompót ananásový'), 'Kompót ananásový', 'Kompot ananasový', 'zoznam'),
('cs', SHA1('Vývar'), 'Vývar', 'Vývar', 'zoznam'),
('cs', SHA1('Víno'), 'Víno', 'Víno', 'zoznam'),
('cs', SHA1('Voda'), 'Voda', 'Voda', 'zoznam'),
('cs', SHA1('Voda sýtená'), 'Voda sýtená', 'Voda perlivá', 'zoznam'),
('cs', SHA1('Vývar zeleninový'), 'Vývar zeleninový', 'Vývar zeleninový', 'zoznam'),
('cs', SHA1('Vývar kurací'), 'Vývar kurací', 'Vývar kuřecí', 'zoznam'),
('cs', SHA1('Vývar hovädzí'), 'Vývar hovädzí', 'Vývar hovězí', 'zoznam'),
('cs', SHA1('Víno biele'), 'Víno biele', 'Víno bílé', 'zoznam'),
('cs', SHA1('Víno červené'), 'Víno červené', 'Víno červené', 'zoznam'),
('cs', SHA1('Pivo'), 'Pivo', 'Pivo', 'zoznam'),
('cs', SHA1('Rum'), 'Rum', 'Rum', 'zoznam'),
('cs', SHA1('Káva'), 'Káva', 'Káva', 'zoznam'),
('cs', SHA1('Čaj čierny'), 'Čaj čierny', 'Čaj černý', 'zoznam'),
('cs', SHA1('Džús pomarančový'), 'Džús pomarančový', 'Džus pomerančový', 'zoznam');
