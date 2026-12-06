-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.9.
--
-- Novinka: recepty z kuchárskych webov (Varecha.sk, Recepty.sk, Dobrú chuť).
-- Tip týždňa (upozornenie „suroviny sú v akcii") môže byť aj recept z webu —
-- k tipu sa uloží, z ktorého webu je a odkaz na pôvodný recept.
--
-- Spusti RAZ nad existujúcou databázou:
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.9.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej: recepty z webov sú v tipe na dnešný obed, u Varečky
-- aj v tlačidle Uložiť do appky, len tip týždňa ostane z appky a kuchárok.
-- Pri novej inštalácii netreba, stĺpce sú v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Tip týždňa z kuchárskeho webu: kľúč webu (varecha, receptysk, dobruchut) a odkaz na recept
ALTER TABLE `letaky_tipy`
  ADD COLUMN IF NOT EXISTS `web_zdroj` varchar(20) DEFAULT NULL AFTER `strana`,
  ADD COLUMN IF NOT EXISTS `web_url` varchar(500) DEFAULT NULL AFTER `web_zdroj`;
