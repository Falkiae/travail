-- Chiffres affichés sur le site, identiques partout :
-- plus de 800 canapés, plus de 300 matelas, plus de 1 100 voitures.
-- À importer dans phpMyAdmin, base du SITE (tables kn_…). Peut être importé plusieurs fois sans risque.
-- Ne change que ces phrases : vos autres modifications sont gardées.
SET NAMES utf8mb4;

-- Accueil
UPDATE kn_pages SET content = REPLACE(REPLACE(REPLACE(REPLACE(content,
      'Plus de <strong>+400 canapés', 'Plus de <strong>800 canapés, 300 matelas'),
      '<strong>+250 voitures', '<strong>1 100 voitures'),
      'remis à neuf en Wallonie et à Bruxelles', 'nettoyés en Wallonie et à Bruxelles'),
      '+1000 canapés nettoyés · +500 voitures remises à neuf', '+800 canapés · +300 matelas · +1 100 voitures'),
    updated_at = NOW()
WHERE slug = 'home' AND lang = 'fr';

-- Page canapé
UPDATE kn_pages SET content = REPLACE(REPLACE(content,
      '+140 avis · +400 canapés nettoyés', '+800 canapés nettoyés'),
      '+400 canapés nettoyés', '+800 canapés nettoyés'),
    updated_at = NOW()
WHERE slug = 'nettoyage-canape-domicile' AND lang = 'fr';

-- Page matelas (elle parlait de canapés)
UPDATE kn_pages SET content = REPLACE(REPLACE(content,
      '+140 avis · +400 canapés nettoyés', '+300 matelas nettoyés'),
      '+400 canapés nettoyés', '+300 matelas nettoyés'),
    updated_at = NOW()
WHERE slug = 'nettoyage-matelas-domicile' AND lang = 'fr';

-- Page voiture
UPDATE kn_pages SET content = REPLACE(REPLACE(content,
      '+250 voitures remises à neuf', '+1 100 voitures nettoyées'),
      '+250 voitures nettoyées', '+1 100 voitures nettoyées'),
    updated_at = NOW()
WHERE slug = 'nettoyage-voiture-domicile' AND lang = 'fr';

-- Vérification : 4 lignes, « contenu_valide » = 1, « nouveaux_chiffres » = 1, « anciens_chiffres » = 0
SELECT slug, JSON_VALID(content) AS contenu_valide,
       (content LIKE '%800 canapés%' OR content LIKE '%300 matelas%' OR content LIKE '%1 100 voitures%') AS nouveaux_chiffres,
       (content LIKE '%+400 canap%' OR content LIKE '%+1000 canap%' OR content LIKE '%+250 voitures%' OR content LIKE '%+500 voitures%') AS anciens_chiffres
FROM kn_pages
WHERE lang = 'fr' AND slug IN ('home', 'nettoyage-canape-domicile', 'nettoyage-matelas-domicile', 'nettoyage-voiture-domicile');
