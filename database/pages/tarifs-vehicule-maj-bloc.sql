-- Bloc « Tarifs véhicule » (maquette validée) : prix exact, cartes alignées, carrousel sur mobile
-- Met à jour le bloc sur les pages « nettoyage-voiture-domicile-v2 » et « tarifs » :
-- - plus de « à partir de » devant le prix (le prix affiché est le prix exact) ;
-- - nouvelle intro, libellé « Lieu », option ozone à + 60 € ;
-- - pour chaque formule : « Idéal pour … » et la durée ; étiquette rose pour « Remise à neuf complète ».
-- Les prix, les zones et les liens ne sont pas modifiés. Tout reste modifiable dans l'admin.
-- Une page qui n'a pas ce bloc n'est pas touchée.
--
-- À importer dans phpMyAdmin APRÈS avoir envoyé les fichiers par FTP.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité
DROP TABLE IF EXISTS kn_pages_backup_tarifs_vehicule;
CREATE TABLE kn_pages_backup_tarifs_vehicule AS
  SELECT * FROM kn_pages WHERE slug IN ('nettoyage-voiture-domicile-v2', 'tarifs') AND lang = 'fr';

-- 2) Page « nettoyage-voiture-domicile-v2 »
SET @b = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', '')
          FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' LIMIT 1);
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(@b, '.price_prefix'), '',
    CONCAT(@b, '.intro'), 'Choisissez votre véhicule et le lieu : vous voyez le prix exact de chaque formule. Prix ferme et sans surprise.',
    CONCAT(@b, '.label_place'), 'Lieu',
    CONCAT(@b, '.ozone_title'), 'Option ozone',
    CONCAT(@b, '.ozone_text'), 'Supprime les odeurs tenaces (tabac, animaux, humidité). S''ajoute à toutes les formules, au moment de la réservation.',
    CONCAT(@b, '.ozone_price'), '+ 60 €')
  WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @b IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Shampoing des sièges', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'des sièges tachés', CONCAT(@p, '.duration'), '≈ 1 h')
  WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Intérieur & Extérieur', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'l''entretien régulier', CONCAT(@p, '.duration'), '≈ 1 h 30')
  WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Remise à neuf Intérieur', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'un intérieur très marqué', CONCAT(@p, '.duration'), 'selon l''état')
  WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'une revente, une fin de leasing', CONCAT(@p, '.duration'), 'jusqu''à ≈ 4 h', CONCAT(@p, '.badge_color'), 'rose')
  WHERE slug = 'nettoyage-voiture-domicile-v2' AND lang = 'fr' AND @p IS NOT NULL;

-- 3) Page « tarifs »
SET @b = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', '')
          FROM kn_pages WHERE slug = 'tarifs' AND lang = 'fr' LIMIT 1);
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(@b, '.price_prefix'), '',
    CONCAT(@b, '.intro'), 'Choisissez votre véhicule et le lieu : vous voyez le prix exact de chaque formule. Prix ferme et sans surprise.',
    CONCAT(@b, '.label_place'), 'Lieu',
    CONCAT(@b, '.ozone_title'), 'Option ozone',
    CONCAT(@b, '.ozone_text'), 'Supprime les odeurs tenaces (tabac, animaux, humidité). S''ajoute à toutes les formules, au moment de la réservation.',
    CONCAT(@b, '.ozone_price'), '+ 60 €')
  WHERE slug = 'tarifs' AND lang = 'fr' AND @b IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Shampoing des sièges', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'tarifs' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'des sièges tachés', CONCAT(@p, '.duration'), '≈ 1 h')
  WHERE slug = 'tarifs' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Intérieur & Extérieur', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'tarifs' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'l''entretien régulier', CONCAT(@p, '.duration'), '≈ 1 h 30')
  WHERE slug = 'tarifs' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Remise à neuf Intérieur', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'tarifs' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'un intérieur très marqué', CONCAT(@p, '.duration'), 'selon l''état')
  WHERE slug = 'tarifs' AND lang = 'fr' AND @p IS NOT NULL;
SET @p = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(@b, '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title')), '.title', '')
          FROM kn_pages WHERE slug = 'tarifs' AND lang = 'fr' AND @b IS NOT NULL LIMIT 1);
SET @p = IF(@p IS NULL, NULL, CONCAT(@b, '.items', SUBSTRING(@p, 2)));
UPDATE kn_pages SET content = JSON_SET(content, CONCAT(@p, '.ideal'), 'une revente, une fin de leasing', CONCAT(@p, '.duration'), 'jusqu''à ≈ 4 h', CONCAT(@p, '.badge_color'), 'rose')
  WHERE slug = 'tarifs' AND lang = 'fr' AND @p IS NOT NULL;

-- Vérification : une ligne par page, avec le prix de l'ozone et les durées
SELECT slug,
       JSON_UNQUOTE(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.ozone_price'))) AS ozone,
       JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items[*].duration')) AS durees
  FROM kn_pages WHERE slug IN ('nettoyage-voiture-domicile-v2', 'tarifs') AND lang = 'fr';
