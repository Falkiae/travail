-- Page « Nettoyage voiture à domicile » : les textes passent de « 3 questions » à « 2 questions ».
-- À importer dans phpMyAdmin, base du SITE (tables kn_…), après la mise en ligne du nouveau simulateur auto.
-- Peut être importé plusieurs fois sans risque. Ne change que quatre phrases : vos autres modifications sont gardées.
SET NAMES utf8mb4;

UPDATE kn_pages
SET content = REPLACE(REPLACE(REPLACE(content,
      'Trouvez la formule idéale en 3 questions', 'Trouvez la formule idéale en 2 questions'),
      'L''état de vos sièges et de l''habitacle, l''extérieur ou non : on vous recommande la bonne formule et vous voyez le prix tout de suite.',
      'Répondez : la formule qui convient et son prix exact s''affichent aussitôt.'),
      'le simulateur en haut de page : 3 questions suffisent', 'le simulateur en haut de page : 2 questions suffisent'),
    meta_description = REPLACE(meta_description, 'votre formule en 3 questions', 'votre formule en 2 questions'),
    updated_at = NOW()
WHERE slug = 'nettoyage-voiture-domicile' AND lang = 'fr';

-- Vérification : « contenu_valide » doit afficher 1 et « reste_3_questions » doit afficher 0
SELECT slug, JSON_VALID(content) AS contenu_valide,
       (content LIKE '%3 questions%') + (IFNULL(meta_description, '') LIKE '%3 questions%') AS reste_3_questions
FROM kn_pages WHERE slug = 'nettoyage-voiture-domicile' AND lang = 'fr';
