-- Page « Nettoyage camping-car et caravane » : précise que les prix sont TVA comprise.
-- À importer dans phpMyAdmin, base du SITE (tables kn_…). Peut être importé plusieurs fois sans risque.
-- Ne change que deux phrases (la mention sous le prix et la première question) : vos autres modifications sont gardées.
SET NAMES utf8mb4;

UPDATE kn_pages
SET content = REPLACE(REPLACE(content,
      'Prix théorique : chaque', 'Prix théorique, TVA comprise : chaque'),
      '600 € pour un nettoyage complet. Ce', '600 € pour un nettoyage complet, TVA comprise. Ce'),
    updated_at = NOW()
WHERE slug = 'nettoyage-camping-car-et-caravane' AND lang = 'fr';

-- Vérification : « mentions_tva » doit afficher 2
SELECT slug, JSON_VALID(content) AS contenu_valide,
       ROUND((CHAR_LENGTH(content) - CHAR_LENGTH(REPLACE(content, 'TVA comprise', ''))) / 12) AS mentions_tva
FROM kn_pages WHERE slug = 'nettoyage-camping-car-et-caravane' AND lang = 'fr';
