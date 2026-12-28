-- Migration vers keepnew.be : redirections 301 des anciennes adresses WordPress + titres et descriptions de 5 pages.
-- À importer dans phpMyAdmin (onglet Importer). Peut être importé plusieurs fois sans risque.
-- Ne modifie ni le contenu des pages, ni les menus. Retour arrière en bas du fichier.
SET NAMES utf8mb4;

-- 1. Sauvegardes (créées une seule fois, jamais écrasées)
CREATE TABLE IF NOT EXISTS kn_redirections_backup_seo AS SELECT * FROM kn_redirections;
CREATE TABLE IF NOT EXISTS kn_pages_backup_seo AS
  SELECT id, slug, lang, meta_title, meta_description FROM kn_pages;

-- 2. Redirections 301
INSERT INTO kn_redirections (from_url, to_url) VALUES
('/nettoyage-canape-fauteuil-tissus', '/blog/nettoyage-canape-fauteuil-tissu'),
('/nettoyage-fin-de-leasing-professionnel', '/blog/nettoyage-fin-de-leasing-voiture'),
('/entreprise-nettoyage-canape-professionnel-domicile-liege', '/blog/entreprise-nettoyage-canape-domicile-liege'),
('/comment-bien-nettoyer-son-canape-et-quand-faire-appel-a-un-pro', '/blog/comment-bien-nettoyer-son-canape-et-quand-faire-appel-a-un-pro'),
('/nettoyage-de-vehicule-a-domicile-pour-independants-entrepreneurs', '/offre-professionnelle-de-nettoyage-voiture-entreprises-independants'),
('/nettoyage-voiture-interieur-exterieur', '/nettoyage-voiture-domicile'),
('/nettoyage-interieur-voiture-et-sieges', '/nettoyage-voiture-domicile'),
('/rendez-vous-canape', '/rendez-vous-en-ligne'),
('/rendez-vous-auto', '/rendez-vous-en-ligne'),
('/confirmation-reservation', '/rendez-vous-en-ligne'),
('/contact', '/contactez-nous'),
('/demande-devis', '/contactez-nous'),
('/wp-content/uploads/2025/01/keepnew-cgv.pdf', '/conditions-generales')
ON DUPLICATE KEY UPDATE to_url = VALUES(to_url);

-- 3. Titres et descriptions : 5 pages seulement
UPDATE kn_pages SET
  meta_title = 'Nettoyage de Canapé à Domicile - Service Professionnel | Keepnew',
  meta_description = 'Keepnew nettoie votre canapé à domicile en Belgique. Tissu, cuir, microfibre, velours. À partir de 110 €. Produits écologiques. Résultat garanti.'
WHERE slug = 'nettoyage-canape-domicile' AND lang = 'fr';

UPDATE kn_pages SET
  meta_title = 'Nettoyage de voiture à domicile, intérieur et extérieur | Keepnew'
WHERE slug = 'nettoyage-voiture-domicile' AND lang = 'fr';

UPDATE kn_pages SET
  meta_title = 'Contactez Keepnew - Nettoyage Professionnel à Domicile',
  meta_description = 'Une question ou un devis pour un canapé, un matelas, une voiture, un tapis ou une terrasse ? Contactez Keepnew par téléphone, e-mail ou formulaire.'
WHERE slug = 'contactez-nous' AND lang = 'fr';

UPDATE kn_pages SET
  meta_title = 'Prenez RDV en ligne - Nettoyage matelas, canapé et voiture | Keepnew',
  meta_description = 'Réservez en 2 minutes le nettoyage de votre canapé, matelas ou voiture. Choisissez votre créneau, le déplacement est offert et vous payez après.'
WHERE slug = 'rendez-vous-en-ligne' AND lang = 'fr';

UPDATE kn_pages SET
  meta_description = 'Nettoyage de tapis en province de Liège : enlèvement et retour à domicile inclus, dès 89 €. Prix exact en ligne, tapis rendu sous 10 jours.'
WHERE slug = 'nettoyage-tapis' AND lang = 'fr';

-- 4. Contrôle
SELECT from_url, to_url FROM kn_redirections ORDER BY id;
SELECT slug, meta_title, meta_description FROM kn_pages WHERE lang = 'fr' ORDER BY slug;

-- Retour arrière (retirer les « -- ») :
-- UPDATE kn_pages p JOIN kn_pages_backup_seo b ON b.id = p.id SET p.meta_title = b.meta_title, p.meta_description = b.meta_description;
-- DELETE FROM kn_redirections; INSERT INTO kn_redirections SELECT * FROM kn_redirections_backup_seo;
