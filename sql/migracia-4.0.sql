-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 4.0.
--
-- Novinka: rodiny. Appku môže používať viac rodín naraz a každá vidí len
-- svoje recepty, hodnotenia, históriu varenia, nákup, objednané jedlo
-- a kuchárky. Nový člen sa zaregistruje sám (meno, e-mail, heslo) a založí
-- rodinu, alebo sa pripojí pozývacím kódom. Číselník surovín, kategórie
-- a kuchárske weby ostávajú spoločné.
--
-- Doterajší používatelia a všetky dáta prejdú do jednej rodiny „Naša rodina".
-- Doterajší admin bude správca appky aj správca tejto rodiny.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 3.17):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-4.0.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí ani nepresunie inam. Kým
-- migrácia nie je spustená, appka funguje ako doteraz (jedna rodina, bez
-- registrácie). Pri novej inštalácii netreba, všetko je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Rodina: jej členovia vidia spoločné recepty. `kod` = pozývací kód (aj v odkaze na pozvánku).
CREATE TABLE IF NOT EXISTS `rodiny` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nazov` varchar(80) NOT NULL,
  `kod` varchar(20) NOT NULL,                   -- pozývací kód, správca ho vie vygenerovať nanovo
  `zalozil` int(11) DEFAULT NULL,               -- users.id zakladateľa
  `aktivna` tinyint(1) NOT NULL DEFAULT 1,      -- 0 = zablokovaná správcom appky (členovia sa neprihlásia)
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rodiny_kod` (`kod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Limity rodiny (Správa → Rodiny): NULL = predvolené pre všetky rodiny, 0 = bez limitu
ALTER TABLE `rodiny`
  ADD COLUMN IF NOT EXISTS `ai_foto` smallint(5) UNSIGNED DEFAULT NULL AFTER `aktivna`,
  ADD COLUMN IF NOT EXISTS `ai_asistent` smallint(5) UNSIGNED DEFAULT NULL AFTER `ai_foto`,
  ADD COLUMN IF NOT EXISTS `ai_hlas` smallint(5) UNSIGNED DEFAULT NULL AFTER `ai_asistent`,
  ADD COLUMN IF NOT EXISTS `ai_preklad` smallint(5) UNSIGNED DEFAULT NULL AFTER `ai_hlas`,
  ADD COLUMN IF NOT EXISTS `max_receptov` int(10) UNSIGNED DEFAULT NULL AFTER `ai_preklad`,
  ADD COLUMN IF NOT EXISTS `max_kucharok` smallint(5) UNSIGNED DEFAULT NULL AFTER `max_receptov`,
  ADD COLUMN IF NOT EXISTS `max_clenov` smallint(5) UNSIGNED DEFAULT NULL AFTER `max_kucharok`,
  ADD COLUMN IF NOT EXISTS `poznamka` varchar(255) DEFAULT NULL AFTER `max_clenov`;

-- Používateľ: rodina, e-mail (pri registrácii, nie je verejný) a rola v rodine.
-- users.role ostáva: 'admin' = správca appky (app_admin), inak bežný účet.
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `family_id` int(10) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `email` varchar(190) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `rola_rodiny` varchar(16) DEFAULT NULL;   -- family_admin | member | viewer
ALTER TABLE `users` ADD UNIQUE KEY IF NOT EXISTS `uq_users_email` (`email`);
ALTER TABLE `users` ADD KEY IF NOT EXISTS `idx_users_family` (`family_id`);

-- Dáta rodiny: recepty (a cez ne fotky, hodnotenia, história, suroviny receptu), nákup, objednávky, kuchárky
ALTER TABLE `recipes` ADD COLUMN IF NOT EXISTS `family_id` int(10) UNSIGNED DEFAULT NULL;
ALTER TABLE `recipes` ADD KEY IF NOT EXISTS `idx_recipes_family` (`family_id`);
ALTER TABLE `nakupny_zoznam` ADD COLUMN IF NOT EXISTS `family_id` int(10) UNSIGNED DEFAULT NULL;
ALTER TABLE `nakupny_zoznam` ADD KEY IF NOT EXISTS `idx_nz_family` (`family_id`);
ALTER TABLE `objednane_jedla` ADD COLUMN IF NOT EXISTS `family_id` int(10) UNSIGNED DEFAULT NULL;
ALTER TABLE `objednane_jedla` ADD KEY IF NOT EXISTS `idx_oj_family` (`family_id`);
ALTER TABLE `kucharky` ADD COLUMN IF NOT EXISTS `family_id` int(10) UNSIGNED DEFAULT NULL;
ALTER TABLE `kucharky` ADD KEY IF NOT EXISTS `idx_kucharky_family` (`family_id`);

-- Doterajšie dáta → jedna rodina. Len pri prvom spustení: rodina č. 1 vznikne, iba keď ešte
-- žiadna rodina nie je a v appke už sú používatelia (pri novej inštalácii ju založí admin).
INSERT INTO `rodiny` (`id`, `nazov`, `kod`, `zalozil`)
SELECT 1, 'Naša rodina', UPPER(SUBSTRING(SHA2(UUID(), 256), 1, 10)),
       (SELECT MIN(`id`) FROM `users` WHERE `role` = 'admin')
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `rodiny`) AND EXISTS (SELECT 1 FROM `users`);

-- Používatelia z doby pred rodinami (vytvorení skôr ako rodina č. 1). Neskôr zaregistrovaní
-- bez rodiny si ju vyberú sami — tých migrácia nikam nepridá.
-- Len pri prvom spustení (rodina 1 ešte nemá členov) — inak by opakované spustenie vrátilo
-- do rodiny aj tých, ktorých správca rodiny medzitým vyhodil.
UPDATE `users` u JOIN `rodiny` r ON r.`id` = 1
SET u.`family_id` = 1
WHERE u.`family_id` IS NULL AND u.`created_at` <= r.`created_at`
  AND (SELECT t.`pocet` FROM (SELECT COUNT(*) AS `pocet` FROM `users` WHERE `family_id` = 1) t) = 0;

UPDATE `users`
SET `rola_rodiny` = CASE `role` WHEN 'admin' THEN 'family_admin' WHEN 'viewer' THEN 'viewer' ELSE 'member' END
WHERE `rola_rodiny` IS NULL AND `family_id` IS NOT NULL;

-- Dáta bez rodiny vznikli pred rodinami (od 4.0 appka rodinu zapisuje vždy)
UPDATE `recipes` SET `family_id` = 1 WHERE `family_id` IS NULL AND EXISTS (SELECT 1 FROM `rodiny` WHERE `id` = 1);
UPDATE `nakupny_zoznam` SET `family_id` = 1 WHERE `family_id` IS NULL AND EXISTS (SELECT 1 FROM `rodiny` WHERE `id` = 1);
UPDATE `objednane_jedla` SET `family_id` = 1 WHERE `family_id` IS NULL AND EXISTS (SELECT 1 FROM `rodiny` WHERE `id` = 1);
UPDATE `kucharky` SET `family_id` = 1 WHERE `family_id` IS NULL AND EXISTS (SELECT 1 FROM `rodiny` WHERE `id` = 1);

-- Doterajšia rodina nemá limit na recepty, kuchárky ani členov (limity AI sú predvolené).
-- Len kým sú všetky tri prázdne — zmenu v Správe opakované spustenie neprepíše.
UPDATE `rodiny` SET `max_receptov` = 0, `max_kucharok` = 0, `max_clenov` = 0
WHERE `id` = 1 AND `max_receptov` IS NULL AND `max_kucharok` IS NULL AND `max_clenov` IS NULL;
