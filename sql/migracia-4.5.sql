-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 4.5.
--
-- Novinky: Rozhovor naživo povoľuje správca appky rodine alebo jednotlivcovi.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 4.3):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-4.5.sql
--
-- Dá sa spustiť aj opakovane. Bez povolenia má Rozhovor len správca appky.
-- Pri novej inštalácii netreba, všetko je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

ALTER TABLE `rodiny`
  ADD COLUMN IF NOT EXISTS `rozhovor_povoleny` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `rozhovor_povoleny` tinyint(1) NOT NULL DEFAULT 0;
