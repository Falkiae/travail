-- Page « Nettoyage de tapis » (/nettoyage-tapis) : retire le bloc « Tapis : prix des tailles courantes ».
-- Les quatre tailles et leurs prix sont maintenant la première étape du formulaire, juste au-dessus.
-- Met aussi le formulaire sur fond beige et la section « Comment ça se passe » sur fond crème, pour bien les séparer.
-- À importer dans phpMyAdmin, base du SITE (tables kn_…), APRÈS la mise en ligne du nouveau formulaire.
-- Peut être importé plusieurs fois sans risque. Vos textes et les autres blocs de la page ne changent pas.
-- Sauvegarde automatique : une copie de la page est gardée dans kn_page_backup_tapis_formulaire (à supprimer ensuite).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS kn_page_backup_tapis_formulaire AS SELECT * FROM kn_pages WHERE slug = 'nettoyage-tapis' AND lang = 'fr';

-- 1. Formulaire : fond beige (s'il était blanc ou non réglé)
UPDATE kn_pages
SET content = JSON_SET(content, REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'rug-simulator', NULL, '$[*].type')), '.type', '.bg'), 'alt')
WHERE slug = 'nettoyage-tapis' AND lang = 'fr'
  AND JSON_VALID(content)
  AND JSON_SEARCH(content, 'one', 'rug-simulator', NULL, '$[*].type') IS NOT NULL
  AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(content, REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'rug-simulator', NULL, '$[*].type')), '.type', '.bg'))), '') IN ('', 'white');

-- 2. « Comment ça se passe » : fond crème (s'il était beige, comme le formulaire)
UPDATE kn_pages
SET content = JSON_SET(content, REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type')), '.type', '.bg'), 'cream')
WHERE slug = 'nettoyage-tapis' AND lang = 'fr'
  AND JSON_VALID(content)
  AND JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type') IS NOT NULL
  AND JSON_UNQUOTE(JSON_EXTRACT(content, REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type')), '.type', '.bg'))) = 'alt';

-- 3. Retrait du bloc des quatre tailles
UPDATE kn_pages
SET content = JSON_REMOVE(content, REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'rug-sizes', NULL, '$[*].type')), '.type', '')),
    updated_at = NOW()
WHERE slug = 'nettoyage-tapis' AND lang = 'fr'
  AND JSON_VALID(content)
  AND JSON_SEARCH(content, 'one', 'rug-simulator', NULL, '$[*].type') IS NOT NULL
  AND JSON_SEARCH(content, 'one', 'rug-sizes', NULL, '$[*].type') IS NOT NULL;

-- Vérification : « contenu_valide » et « formulaire » doivent afficher 1, « bloc_tailles » doit afficher 0
SELECT slug, JSON_VALID(content) AS contenu_valide,
       JSON_SEARCH(content, 'one', 'rug-simulator', NULL, '$[*].type') IS NOT NULL AS formulaire,
       JSON_SEARCH(content, 'one', 'rug-sizes', NULL, '$[*].type') IS NOT NULL AS bloc_tailles,
       JSON_LENGTH(content) AS nombre_de_blocs
FROM kn_pages WHERE slug = 'nettoyage-tapis' AND lang = 'fr';

-- Retour arrière si besoin :
-- UPDATE kn_pages p JOIN kn_page_backup_tapis_formulaire b ON b.id = p.id SET p.content = b.content;
-- DROP TABLE kn_page_backup_tapis_formulaire;
