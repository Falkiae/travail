-- Bloc « Tarifs véhicule » : mise à jour sur TOUTES les pages qui ont ce bloc
-- (quelle que soit leur adresse : page voiture, tarifs, etc.).
-- - plus de « à partir de » devant le prix ;
-- - nouvelle intro, libellé « Lieu », option ozone à + 60 € avec le nouveau texte ;
-- - pour chaque formule : « Idéal pour … » et la durée ; étiquette rose pour « Remise à neuf complète ».
-- Les prix, les zones et les liens ne sont pas modifiés. Peut être importé plusieurs fois sans risque.
--
-- À importer dans phpMyAdmin.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité de toutes les pages concernées
DROP TABLE IF EXISTS kn_pages_backup_tarifs_vehicule_2;
CREATE TABLE kn_pages_backup_tarifs_vehicule_2 AS
  SELECT * FROM kn_pages WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL;

-- 2) Réglages du bloc
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.price_prefix'), '',
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.intro'), 'Choisissez votre véhicule et le lieu : vous voyez le prix exact de chaque formule. Prix ferme et sans surprise.',
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.label_place'), 'Lieu',
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.ozone_title'), 'Option ozone',
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.ozone_text'), 'Supprime les odeurs tenaces (tabac, animaux, humidité). S''ajoute à toutes les formules, au moment de la réservation.',
    CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.ozone_price'), '+ 60 €')
  WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL;

-- 3) « Idéal pour » et durée de chaque formule (retrouvée par son titre)
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Shampoing des sièges', NULL, '$[*].title')), '.title', ''), 2)), '.ideal'), 'des sièges tachés',
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Shampoing des sièges', NULL, '$[*].title')), '.title', ''), 2)), '.duration'), '≈ 1 h')
  WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL
    AND JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Shampoing des sièges', NULL, '$[*].title') IS NOT NULL;
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Intérieur & Extérieur', NULL, '$[*].title')), '.title', ''), 2)), '.ideal'), 'l''entretien régulier',
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Intérieur & Extérieur', NULL, '$[*].title')), '.title', ''), 2)), '.duration'), '≈ 1 h 30')
  WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL
    AND JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Intérieur & Extérieur', NULL, '$[*].title') IS NOT NULL;
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf Intérieur', NULL, '$[*].title')), '.title', ''), 2)), '.ideal'), 'un intérieur très marqué',
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf Intérieur', NULL, '$[*].title')), '.title', ''), 2)), '.duration'), 'selon l''état')
  WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL
    AND JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf Intérieur', NULL, '$[*].title') IS NOT NULL;
UPDATE kn_pages SET content = JSON_SET(content,
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title')), '.title', ''), 2)), '.ideal'), 'une revente, une fin de leasing',
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title')), '.title', ''), 2)), '.duration'), 'jusqu''à ≈ 4 h',
    CONCAT(CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items', SUBSTRING(REPLACE(JSON_UNQUOTE(JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title')), '.title', ''), 2)), '.badge_color'), 'rose')
  WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL
    AND JSON_SEARCH(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items')), 'one', 'Remise à neuf complète', NULL, '$[*].title') IS NOT NULL;

-- Vérification : une ligne par page qui a le bloc
SELECT slug, status,
       JSON_UNQUOTE(JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.ozone_price'))) AS ozone,
       JSON_EXTRACT(content, CONCAT(REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type')), '.type', ''), '.items[*].duration')) AS durees
  FROM kn_pages WHERE JSON_SEARCH(content, 'one', 'vehicle-pricing', NULL, '$[*].type') IS NOT NULL;
