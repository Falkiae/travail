-- Menu principal « Nos services » (en-tête) — À EXÉCUTER UNE FOIS
-- 1) Sauvegarde l'ancien menu dans les réglages (clé menu_header_backup_20261208), pour pouvoir revenir en arrière.
-- 2) Remplace les liens du menu d'en-tête (fr) par la nouvelle structure.
-- Vous pouvez ensuite tout modifier dans Admin › Menus (icônes, descriptions, ordre, liens).
-- À VÉRIFIER : le lien « Atelier de Visé » pointe vers /atelier : adaptez-le si votre page a une autre adresse.
SET NAMES utf8mb4;

INSERT INTO kn_settings (`key`, `value`)
SELECT 'menu_header_backup_20261208', items FROM kn_menus WHERE location = 'header' AND lang = 'fr' ORDER BY id LIMIT 1
ON DUPLICATE KEY UPDATE `value` = `value`;

UPDATE kn_menus SET items = '[{"label":"Nos services","url":"#","target":"_self","cta":false,"panel_link_label":"Voir tous nos tarifs","panel_link_url":"/tarifs","children":[{"label":"Canapés & fauteuils","url":"/nettoyage-canape-domicile","target":"_self","col":null,"badge":"","icon":"canape","desc":"Tissu, cuir, microfibre"},{"label":"Matelas","url":"/nettoyage-matelas-domicile","target":"_self","col":null,"badge":"","icon":"matelas","desc":"Acariens, taches, odeurs"},{"label":"Véhicules","url":"/nettoyage-voiture-domicile","target":"_self","col":null,"badge":"","icon":"voiture","desc":"Intérieur & extérieur"},{"label":"Polissage & céramique","url":"/polissage-voiture-liege","target":"_self","col":null,"badge":"","icon":"polissage","desc":"En atelier à Visé"},{"label":"Tapis","url":"/nettoyage-tapis","target":"_self","col":null,"badge":"","icon":"tapis","desc":"Enlèvement et retour inclus"},{"label":"Terrasses","url":"/nettoyage-terrasse","target":"_self","col":null,"badge":"","icon":"terrasse","desc":"Nettoyage haute pression"},{"label":"Camping-cars & caravanes","url":"/nettoyage-camping-car-et-caravane","target":"_self","col":null,"badge":"","icon":"truck","desc":"Intérieur & extérieur, sur devis"},{"label":"Flottes & abonnements","url":"/offre-professionnelle-de-nettoyage-voiture-entreprises-independants","target":"_self","col":null,"badge":"PRO","icon":"abonnement","desc":"Pour les entreprises"}]},{"label":"Tarifs","url":"/tarifs","target":"_self","cta":false,"children":[]},{"label":"Atelier de Visé","url":"/atelier","target":"_self","cta":false,"children":[]},{"label":"Contact","url":"/contactez-nous","target":"_self","cta":false,"children":[]},{"label":"Prendre RDV","url":"/rendez-vous-en-ligne","target":"_self","cta":true,"children":[]}]'
WHERE location = 'header' AND lang = 'fr'
ORDER BY id LIMIT 1;

-- Pour revenir à l'ancien menu :
-- UPDATE kn_menus SET items = (SELECT `value` FROM kn_settings WHERE `key` = 'menu_header_backup_20261208') WHERE location = 'header' AND lang = 'fr' ORDER BY id LIMIT 1;
