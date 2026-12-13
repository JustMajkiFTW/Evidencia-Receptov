-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 4.3.
--
-- Novinky: umelú inteligenciu novej rodine povoľuje správca appky.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 4.2):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-4.3.sql
--
-- Dá sa spustiť aj opakovane. Doterajším rodinám umelá inteligencia ostáva.
-- Pri novej inštalácii netreba, všetko je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

ALTER TABLE `rodiny`
  ADD COLUMN IF NOT EXISTS `ai_povolene` tinyint(1) NOT NULL DEFAULT 1;
