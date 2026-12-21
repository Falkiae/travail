-- Accueil : remplace la section « Réservez votre nettoyage à domicile en 2 minutes »
-- (bloc « how ») par le nouveau bloc « Réservation en ligne » (booking-steps).
-- Les textes, images et garanties par défaut du bloc sont utilisés ;
-- tout reste modifiable ensuite dans l'admin (Pages → Accueil).
--
-- À importer dans phpMyAdmin APRÈS avoir envoyé les fichiers par FTP.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité de la page d'accueil
DROP TABLE IF EXISTS kn_pages_backup_accueil_reservation;
CREATE TABLE kn_pages_backup_accueil_reservation AS
  SELECT * FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- 2) Remplacement du bloc « how » par le bloc « booking-steps »
UPDATE kn_pages
SET content = JSON_SET(
      content,
      REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type')), '.type', ''),
      JSON_EXTRACT('{"type":"booking-steps","bg":"cream","seo_howto":true,"seo_minutes":"2"}', '$')
    ),
    updated_at = NOW()
WHERE slug = 'home' AND lang = 'fr'
  AND JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type') IS NOT NULL;

-- Vérification : doit afficher « booking-steps » dans la liste
SELECT JSON_EXTRACT(content, '$[*].type') AS blocs FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- Retour en arrière (si besoin) :
-- UPDATE kn_pages p JOIN kn_pages_backup_accueil_reservation b ON b.id = p.id SET p.content = b.content;
-- Quand tout est bon, la copie peut être supprimée :
-- DROP TABLE kn_pages_backup_accueil_reservation;
