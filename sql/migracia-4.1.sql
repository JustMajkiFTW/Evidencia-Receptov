-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 4.1.
--
-- Novinky: zabudnuté heslo (odkaz na nové heslo príde e-mailom) a dobrovoľné
-- dvojité overenie (kód e-mailom alebo z overovacej appky).
--
-- Spusti RAZ nad existujúcou databázou (po migrácii 4.0):
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-4.1.sql
--
-- Dá sa spustiť aj opakovane. Kým migrácia nie je spustená, appka funguje
-- ako doteraz (bez obnovy hesla). Pri novej inštalácii netreba, všetko je
-- v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Odkaz na nové heslo: platí hodinu, v databáze je len SHA-256 odtlačok tokenu.
CREATE TABLE IF NOT EXISTS `heslo_obnova` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_heslo_obnova_token` (`token_hash`),
  KEY `idx_heslo_obnova_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dvojité overenie: NULL = vypnuté, 'email' alebo 'appka'. totp_krok bráni použiť kód z appky dvakrát.
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `dvojfaktor` varchar(10) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `totp_tajomstvo` varchar(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `totp_krok` bigint(20) DEFAULT NULL;
