-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.15.
--
-- Novinka: sprievodca appkou po častiach. Pri každom používateľovi sa
-- zapíše, ktoré časti sprievodcu už prešiel (aby mohol pokračovať tam,
-- kde skončil) a koľkokrát sa mu sprievodca sám ponúkol (ponúkne sa
-- najviac trikrát, potom už len cez Viac → Prehliadka appky).
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 3.7):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.15.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej, sprievodca si len nepamätá prejdené časti
-- (ako vo verzii 3.14). Pri novej inštalácii netreba, stĺpce sú v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Prejdené časti sprievodcu (čiarkami, napr. „hladanie,recept") a počet ponúk
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `prehliadka_kapitoly` varchar(120) DEFAULT NULL AFTER `prehliadka_at`,
  ADD COLUMN IF NOT EXISTS `prehliadka_ponuky` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `prehliadka_kapitoly`;
