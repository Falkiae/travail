-- Accueil : bloc « Où on intervient » (carte des zones)
-- - affiche les plus grandes communes des deux zones d'intervention (pastilles + points sur la carte) ;
-- - retire Bruxelles (hors zone) du titre, du texte et des pastilles ;
-- - carte agrandie sur la zone (sans médaillon « Région liégeoise ») et nouvelles légendes.
-- Tout reste modifiable ensuite dans l'admin (Pages → Accueil → bloc Zone).
--
-- À importer dans phpMyAdmin APRÈS avoir envoyé les fichiers par FTP.

SET SESSION sql_mode = '';

-- 1) Copie de sécurité de la page d'accueil
DROP TABLE IF EXISTS kn_pages_backup_accueil_zone;
CREATE TABLE kn_pages_backup_accueil_zone AS
  SELECT * FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- 2) Position du bloc « zone » dans la page
SET @zb = (SELECT REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'zone', NULL, '$[*].type')), '.type', '')
           FROM kn_pages WHERE slug = 'home' AND lang = 'fr' LIMIT 1);

-- 3) Mise à jour des textes et des communes
UPDATE kn_pages
SET content = JSON_SET(content,
      CONCAT(@zb, '.h2'), 'Nettoyage à domicile à Liège, Verviers, Namur, Huy et en Ardenne',
      CONCAT(@zb, '.body'), 'Keepnew se déplace chez vous, sans frais de déplacement, dans plus de 100 communes : la région liégeoise, Verviers, Eupen et Malmedy, la Hesbaye, Huy, Namur, le Condroz et le nord de l''Ardenne (Marche, Durbuy, La Roche, Vielsalm). Votre commune n''est pas dans la liste ? Entrez votre code postal au moment de réserver ou appelez-nous.',
      CONCAT(@zb, '.map_view'), 'zone',
      CONCAT(@zb, '.legend_prov'), 'Provinces où nous intervenons',
      CONCAT(@zb, '.legend_city'), 'Principales communes desservies',
      CONCAT(@zb, '.pills'), JSON_EXTRACT('[{"label": "Liège"}, {"label": "Seraing"}, {"label": "Verviers"}, {"label": "Herstal"}, {"label": "Namur"}, {"label": "Huy"}, {"label": "Eupen"}, {"label": "Ans"}, {"label": "Andenne"}, {"label": "Gembloux"}, {"label": "Waremme"}, {"label": "Spa"}, {"label": "Visé"}, {"label": "Marche-en-Famenne"}, {"label": "Ciney"}, {"label": "Dinant"}, {"label": "Malmedy"}, {"label": "Hannut"}, {"label": "Herve"}, {"label": "Flémalle"}, {"label": "Saint-Nicolas"}, {"label": "Oupeye"}, {"label": "Esneux"}, {"label": "Aywaille"}, {"label": "Sprimont"}, {"label": "Amay"}, {"label": "Durbuy"}, {"label": "Stavelot"}, {"label": "Vielsalm"}, {"label": "La Roche-en-Ardenne"}]', '$')),
    updated_at = NOW()
WHERE slug = 'home' AND lang = 'fr' AND @zb IS NOT NULL;

-- Vérification : doit afficher le nouveau titre
SELECT @zb AS bloc, JSON_UNQUOTE(JSON_EXTRACT(content, CONCAT(@zb, '.h2'))) AS titre
FROM kn_pages WHERE slug = 'home' AND lang = 'fr';

-- Retour en arrière (si besoin) :
-- UPDATE kn_pages p JOIN kn_pages_backup_accueil_zone b ON b.id = p.id SET p.content = b.content;
-- Quand tout est bon, la copie peut être supprimée :
-- DROP TABLE kn_pages_backup_accueil_zone;
