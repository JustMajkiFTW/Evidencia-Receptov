-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.17.
--
-- Novinka: sprievodca appkou ukáže po aktualizácii len to, čo pribudlo
-- („Čo je nové"), a pri prvom otvorení okna (Nákup, Varečka, Letáky…)
-- krátku radu. Pri každom používateľovi sa zapíše, ktorú verziu sprievodcu
-- už videl a ktoré rady mu už appka ukázala.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 3.15):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.17.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej, len novinky a rady sa neukazujú.
-- Pri novej inštalácii netreba, stĺpce sú v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Verzia sprievodcu, ktorú používateľ videl (NULL = pred 3.16), a ukázané rady (čiarkami)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `prehliadka_verzia` varchar(10) DEFAULT NULL AFTER `prehliadka_ponuky`,
  ADD COLUMN IF NOT EXISTS `prehliadka_rady` varchar(120) DEFAULT NULL AFTER `prehliadka_verzia`;
