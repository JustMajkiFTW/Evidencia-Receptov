-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.10.
--
-- Novinka: kuchárske weby si admin spravuje sám v Správe → Kuchárske weby.
-- Pridá ďalší web, zmení poradie (appka hľadá najprv na prvom webe),
-- web vypne alebo zmaže. Na začiatok sa doplnia tri doterajšie weby.
--
-- Spusti RAZ nad existujúcou databázou:
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.10.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka hľadá na troch pôvodných weboch (Varecha.sk, Recepty.sk, Dobrú chuť)
-- v tomto poradí a v Správe ich len ukáže. Pri novej inštalácii netreba,
-- tabuľka je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Kuchárske weby, na ktorých appka hľadá recepty (tip na obed, tip týždňa, Varečka), v poradí priority
CREATE TABLE IF NOT EXISTS `kucharske_weby` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kluc` varchar(20) NOT NULL,                  -- krátky kľúč (ukladá sa pri tipe týždňa), napr. varecha, dobruchut
  `nazov` varchar(60) NOT NULL,                 -- ako sa web volá v appke, napr. Dobrú chuť
  `domena` varchar(190) NOT NULL,               -- bez www, napr. dobruchut.aktuality.sk (aj jej subdomény)
  `poradie` int(11) NOT NULL DEFAULT 0,         -- 1 = hľadá sa najprv
  `zapnuty` tinyint(1) NOT NULL DEFAULT 1,
  `vytvorene_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kw_kluc` (`kluc`),
  UNIQUE KEY `uniq_kw_domena` (`domena`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `kucharske_weby` (`kluc`, `nazov`, `domena`, `poradie`) VALUES
  ('varecha', 'Varecha.sk', 'varecha.pravda.sk', 1),
  ('receptysk', 'Recepty.sk', 'recepty.sk', 2),
  ('dobruchut', 'Dobrú chuť', 'dobruchut.aktuality.sk', 3);
