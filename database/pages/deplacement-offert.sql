-- Déplacement offert partout : retire les mentions « 20 km autour de Seraing / 0,50 € par km »
-- (pages Nettoyage voiture à domicile V2 et Nettoyage voiture intérieur et extérieur).
-- À importer dans phpMyAdmin. Sans effet si les phrases ont déjà été retirées.

SET SESSION sql_mode = '';

DROP TABLE IF EXISTS kn_pages_backup_deplacement;
CREATE TABLE kn_pages_backup_deplacement AS
  SELECT * FROM kn_pages WHERE content LIKE '%autour de Seraing%';

UPDATE kn_pages
SET content = REPLACE(REPLACE(content,
      'Déplacement gratuit dans un rayon de 20 km autour de Seraing (0,50 €/km au-delà)', 'Déplacement offert'),
      'Déplacement gratuit dans un rayon de 20 km autour de Seraing, puis 0,50 € par km supplémentaire', 'Déplacement offert'),
    updated_at = NOW()
WHERE content LIKE '%autour de Seraing%';

UPDATE kn_posts
SET content = REPLACE(REPLACE(content,
      'Déplacement gratuit dans un rayon de 20 km autour de Seraing (0,50 €/km au-delà)', 'Déplacement offert'),
      'Déplacement gratuit dans un rayon de 20 km autour de Seraing, puis 0,50 € par km supplémentaire', 'Déplacement offert')
WHERE content LIKE '%autour de Seraing%';

-- Vérification : les deux requêtes doivent renvoyer 0 ligne.
SELECT slug FROM kn_pages WHERE content LIKE '%autour de Seraing%' OR content LIKE '%0,50 €%';
SELECT slug FROM kn_posts WHERE content LIKE '%autour de Seraing%' OR content LIKE '%0,50 €%';

-- Retour en arrière (si besoin) :
-- UPDATE kn_pages p JOIN kn_pages_backup_deplacement b ON b.id = p.id SET p.content = b.content;
-- Quand tout est bon : DROP TABLE kn_pages_backup_deplacement;
