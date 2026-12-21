-- Accueil : bloc « Nos services » en vignettes photo compactes (maquette validée)
-- - 8 services : canapés, matelas, voitures, tapis, terrasses, polissage, camping-cars, flottes d'entreprise ;
-- - la vignette « Atelier Visé » est retirée (le bloc « Domicile ou atelier » présente déjà l'atelier) ;
-- - les PHOTOS et LIENS déjà en ligne sont conservés (canapé, matelas, voiture, polissage, terrasse) ;
-- - tapis, camping-cars et flottes n'ont pas encore de photo : ajoutez-la dans l'admin
--   (Pages → Accueil → bloc « Grille services » → bouton Médiathèque sur la ligne du service).
-- Tout reste modifiable ensuite dans l'admin.
--
-- À importer dans phpMyAdmin APRÈS avoir envoyé les fichiers par FTP.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité de la page d'accueil
DROP TABLE IF EXISTS kn_pages_backup_accueil_services;
CREATE TABLE kn_pages_backup_accueil_services AS
  SELECT * FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- 2) Position du bloc « services » et services actuels
SET @sb = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'services', NULL, '$[*].type')), '.type', '')
           FROM kn_pages WHERE slug = 'home' AND lang = 'fr' LIMIT 1);
SET @it = (SELECT IFNULL(JSON_EXTRACT(content, CONCAT(@sb, '.items')), JSON_ARRAY())
           FROM kn_pages WHERE slug = 'home' AND lang = 'fr' LIMIT 1);

-- 3) Photos et liens existants, retrouvés par le nom du service
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Canap%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Canap%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_canape = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_canape = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '');
SET @alt_canape = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Matelas%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Matelas%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_matelas = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_matelas = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '');
SET @alt_matelas = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Voiture%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Voiture%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_voiture = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_voiture = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/nettoyage-voiture-interieur-exterieur');
SET @alt_voiture = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Tapis%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Tapis%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_tapis = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_tapis = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/nettoyage-tapis');
SET @alt_tapis = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Terrasse%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Terrasse%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_terrasse = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_terrasse = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/nettoyage-terrasse');
SET @alt_terrasse = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Polissage%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Polissage%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_polissage = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_polissage = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/polissage-voiture-liege');
SET @alt_polissage = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Camping%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Camping%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_camping = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_camping = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/nettoyage-camping-car-et-caravane');
SET @alt_camping = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');
SET @p = COALESCE(JSON_SEARCH(@it, 'one', 'Flotte%', NULL, '$[*].name'), JSON_SEARCH(@it, 'one', 'Flotte%', NULL, '$[*].title'));
SET @b = IF(@p IS NULL, NULL, REGEXP_REPLACE(JSON_UNQUOTE(@p), '[.](name|title)$', ''));
SET @img_flotte = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_url'))), '');
SET @url_flotte = IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.url'))), ''), '/offre-professionnelle-de-nettoyage-voiture-entreprises-independants');
SET @alt_flotte = IFNULL(JSON_UNQUOTE(JSON_EXTRACT(@it, CONCAT(@b, '.image_alt'))), '');

-- 4) Mise à jour du bloc
UPDATE kn_pages
SET content = JSON_SET(content,
      CONCAT(@sb, '.layout'), 'tuiles',
      CONCAT(@sb, '.eyebrow'), 'NOS SERVICES',
      CONCAT(@sb, '.h2'), 'Tout ce qu''on nettoie, chez vous ou à l''atelier',
      CONCAT(@sb, '.intro'), 'Canapés, matelas, voitures, tapis, terrasses… Keepnew se déplace chez vous dans les provinces de Liège et de Namur, sans frais de déplacement, ou vous accueille à l''atelier de Visé.',
      CONCAT(@sb, '.link_label'), 'Voir tous les tarifs',
      CONCAT(@sb, '.link_url'), '/tarifs',
      CONCAT(@sb, '.foot_text'), '',
      CONCAT(@sb, '.cta_label'), 'Prendre RDV en 2 min',
      CONCAT(@sb, '.cta_url'), '',
      CONCAT(@sb, '.items'), JSON_ARRAY(
    JSON_OBJECT('title', 'Canapés & fauteuils', 'desc', 'Tissu, cuir, velours : taches et odeurs.', 'url', @url_canape, 'image_url', @img_canape, 'image_alt', @alt_canape, 'icon', 'canape', 'tag', '', 'tag_alt', '', 'ph', ''),
    JSON_OBJECT('title', 'Matelas', 'desc', 'Acariens, auréoles, désinfection.', 'url', @url_matelas, 'image_url', @img_matelas, 'image_alt', @alt_matelas, 'icon', 'matelas', 'tag', '', 'tag_alt', '', 'ph', ''),
    JSON_OBJECT('title', 'Voitures', 'desc', 'Intérieur, extérieur ou les deux.', 'url', @url_voiture, 'image_url', @img_voiture, 'image_alt', @alt_voiture, 'icon', 'voiture', 'tag', 'Aussi en atelier', 'tag_alt', '', 'ph', ''),
    JSON_OBJECT('title', 'Tapis', 'desc', 'Lavés à l''atelier, enlevés et ramenés chez vous.', 'url', @url_tapis, 'image_url', @img_tapis, 'image_alt', @alt_tapis, 'icon', 'tapis', 'tag', 'Enlevé & ramené', 'tag_alt', '', 'ph', 'rose'),
    JSON_OBJECT('title', 'Terrasses', 'desc', 'Pierre, carrelage, bois : mousse et noircissement.', 'url', @url_terrasse, 'image_url', @img_terrasse, 'image_alt', @alt_terrasse, 'icon', 'terrasse', 'tag', '', 'tag_alt', 'Sur devis', 'ph', ''),
    JSON_OBJECT('title', 'Polissage & céramique', 'desc', 'Carrosserie lustrée et protégée.', 'url', @url_polissage, 'image_url', @img_polissage, 'image_alt', @alt_polissage, 'icon', 'polissage', 'tag', 'Atelier', 'tag_alt', 'Sur devis', 'ph', ''),
    JSON_OBJECT('title', 'Camping-cars & caravanes', 'desc', 'Intérieur et extérieur, chez vous ou à l''atelier.', 'url', @url_camping, 'image_url', @img_camping, 'image_alt', @alt_camping, 'icon', 'caravane', 'tag', '', 'tag_alt', 'Sur devis', 'ph', ''),
    JSON_OBJECT('title', 'Flottes d''entreprise', 'desc', 'Sur votre parking, en abonnement.', 'url', @url_flotte, 'image_url', @img_flotte, 'image_alt', @alt_flotte, 'icon', 'flotte', 'tag', 'Pros', 'tag_alt', 'Sur devis', 'ph', '')
      )),
    updated_at = NOW()
WHERE slug = 'home' AND lang = 'fr' AND @sb IS NOT NULL;

-- Vérification : 8 services, et les photos conservées
SELECT @sb AS bloc,
       JSON_UNQUOTE(JSON_EXTRACT(content, CONCAT(@sb, '.layout'))) AS presentation,
       JSON_LENGTH(JSON_EXTRACT(content, CONCAT(@sb, '.items'))) AS nb_services,
       @img_canape AS photo_canape, @img_voiture AS photo_voiture, @img_terrasse AS photo_terrasse
FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- Retour en arrière (si besoin) :
-- UPDATE kn_pages p JOIN kn_pages_backup_accueil_services b ON b.id = p.id SET p.content = b.content;
-- Quand tout est bon, la copie peut être supprimée :
-- DROP TABLE kn_pages_backup_accueil_services;
