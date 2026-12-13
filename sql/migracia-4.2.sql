-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 4.2.
--
-- Novinky: spriatelené rodiny — po povolení si jedna rodina pozerá recepty druhej.
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 4.1):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-4.2.sql
--
-- Dá sa spustiť aj opakovane. Kým migrácia nie je spustená, appka funguje
-- ako doteraz (bez spriatelených rodín). Pri novej inštalácii netreba, všetko
-- je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Spriatelené rodiny (4.2): pre_rodinu smie po povolení pozerať recepty od_rodiny.
CREATE TABLE IF NOT EXISTS `rodiny_zdielanie` (
  `od_rodiny` int(10) UNSIGNED NOT NULL,       -- čie recepty
  `pre_rodinu` int(10) UNSIGNED NOT NULL,      -- kto ich pozerá
  `stav` varchar(10) NOT NULL DEFAULT 'ziadost', -- ziadost, povolene
  `ziadal` int(11) DEFAULT NULL,               -- users.id
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`od_rodiny`,`pre_rodinu`),
  KEY `idx_zdielanie_pre` (`pre_rodinu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `rodiny`
  ADD COLUMN IF NOT EXISTS `kod_zdielania` varchar(20) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `uq_rodiny_kod_zdielania` (`kod_zdielania`);

ALTER TABLE `recipes`
  ADD COLUMN IF NOT EXISTS `len_rodina` tinyint(1) NOT NULL DEFAULT 0;
