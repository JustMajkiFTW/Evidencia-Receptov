-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.12.
--
-- Oprava: Recepty.sk sú na adrese recepty.aktuality.sk (nie recepty.sk),
-- preto na nich appka nevedela hľadať ani otvárať recepty.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 3.10):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.12.sql
--
-- Dá sa spustiť aj opakovane. Štruktúra databázy sa nemení. Bez migrácie
-- sa to dá opraviť aj v Správe → Kuchárske weby (zmazať Recepty.sk a pridať
-- ich znova s adresou https://recepty.aktuality.sk/).
-- ======================================================================

SET NAMES utf8mb4;

UPDATE `kucharske_weby` SET `domena` = 'recepty.aktuality.sk'
  WHERE `kluc` = 'receptysk' AND `domena` = 'recepty.sk'
    AND NOT EXISTS (SELECT 1 FROM (SELECT `domena` FROM `kucharske_weby`) AS w WHERE w.`domena` = 'recepty.aktuality.sk');
