-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.8.
--
-- Novinka: appka po česky. Každý si v Nastaveniach vyberie jazyk
-- (Slovenčina / Čeština) a ten sa zapíše k jeho účtu, takže platí
-- na všetkých jeho zariadeniach aj pre upozornenia.
-- Nová rola „Pozerateľ" (viewer) databázu nemení — stĺpec role už je.
--
-- Spusti RAZ nad existujúcou databázou:
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.8.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej: jazyk si zapamätá len to zariadenie (cookie) a
-- upozornenia chodia po slovensky. Pri novej inštalácii netreba, stĺpec je
-- v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Jazyk appky pre používateľa: sk = slovenčina (predvolené), cs = čeština
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `jazyk` varchar(5) NOT NULL DEFAULT 'sk' AFTER `prehliadka_at`;
