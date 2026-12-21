-- Accueil : remplace la section « Domicile vs atelier » (bloc domicile-vs-atelier)
-- par le nouveau bloc « Domicile ou atelier » (domicile-atelier).
-- Les textes, services, adresse et boutons par défaut du bloc sont utilisés ;
-- tout reste modifiable ensuite dans l'admin (Pages → Accueil).
-- Les autres pages qui utilisent l'ancien bloc deux cartes ne changent pas.
--
-- À importer dans phpMyAdmin APRÈS avoir envoyé les fichiers par FTP.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité de la page d'accueil
DROP TABLE IF EXISTS kn_pages_backup_accueil_lieux;
CREATE TABLE kn_pages_backup_accueil_lieux AS
  SELECT * FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- 2) Remplacement du bloc « domicile-vs-atelier » par le bloc « domicile-atelier »
UPDATE kn_pages
SET content = JSON_SET(
      content,
      REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'domicile-vs-atelier', NULL, '$[*].type')), '.type', ''),
      JSON_EXTRACT('{"type":"domicile-atelier","bg":"rose"}', '$')
    ),
    updated_at = NOW()
WHERE slug = 'home' AND lang = 'fr'
  AND JSON_SEARCH(content, 'one', 'domicile-vs-atelier', NULL, '$[*].type') IS NOT NULL;

-- Vérification : doit afficher « domicile-atelier » dans la liste
SELECT JSON_EXTRACT(content, '$[*].type') AS blocs FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- Retour en arrière (si besoin) :
-- UPDATE kn_pages p JOIN kn_pages_backup_accueil_lieux b ON b.id = p.id SET p.content = b.content;
-- Quand tout est bon, la copie peut être supprimée :
-- DROP TABLE kn_pages_backup_accueil_lieux;
