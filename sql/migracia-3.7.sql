-- ======================================================================
-- Evidencia receptov — aktualizácia databázy na verziu 3.7.
--
-- Novinka: sprievodca appkou pri prvom otvorení (AI asistentka Varečka ukáže,
-- čo kde v appke je). Pri každom používateľovi sa zapíše, kedy ho prešiel
-- alebo preskočil, aby sa neukazoval znova ani na inom telefóne.
--
-- Spusti RAZ nad existujúcou databázou:
--   phpMyAdmin → vyber databázu → Import → tento súbor,
--   alebo:  mysql -u POUZIVATEL -p NAZOV_DATABAZY < sql/migracia-3.7.sql
--
-- Dá sa spustiť aj opakovane, nič sa nezdvojí. Kým migrácia nie je spustená,
-- appka funguje ďalej, sprievodca sa len sám neukáže (v ponuke Viac ide
-- spustiť ručne). Pri novej inštalácii netreba, stĺpec je v sql/instalacia.sql.
-- ======================================================================

SET NAMES utf8mb4;

-- Kedy používateľ prešiel alebo preskočil sprievodcu appkou (NULL = ešte nie → ukáže sa pri otvorení)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `prehliadka_at` datetime DEFAULT NULL AFTER `created_at`;
