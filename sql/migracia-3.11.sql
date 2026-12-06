-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.11.
--
-- Novinka: v Správe → Kuchárske weby sa dá pri webe zadať adresa jeho
-- vyhľadávania (keď si ju appka nevie zistiť sama, napr. Recepty.sk).
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 3.10):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.11.sql
--
-- Dá sa spustiť aj opakovane. Kým migrácia nie je spustená, appka si
-- vyhľadávanie webu zisťuje sama z jeho úvodnej stránky (ako v 3.10.2).
-- Pri novej inštalácii netreba, stĺpec je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Adresa hľadania na webe so {q} namiesto hľadaného slova; NULL = appka si ju zistí sama
ALTER TABLE `kucharske_weby`
  ADD COLUMN IF NOT EXISTS `hladanie` varchar(300) DEFAULT NULL AFTER `zapnuty`;
