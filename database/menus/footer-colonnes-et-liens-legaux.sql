-- Nouveau pied de page : colonnes « Nos services », « Keepnew » et liens légaux — À EXÉCUTER UNE FOIS
-- Les anciens menus de pied de page ne sont pas supprimés : ils passent à l'emplacement « footer_old » (invisibles).
-- Pour revenir en arrière : remettez-les sur « footer » dans Admin › Menus et supprimez les trois nouveaux.
-- Tout reste modifiable ensuite dans Admin › Menus.
SET NAMES utf8mb4;

UPDATE kn_menus SET location = 'footer_old' WHERE location IN ('footer', 'footer_legal') AND lang = 'fr';

INSERT INTO kn_menus (name, location, lang, items) VALUES
('Nos services', 'footer', 'fr', '[{"label":"Canapés & fauteuils","url":"/nettoyage-canape-domicile","target":"_self","cta":false,"children":[]},{"label":"Matelas","url":"/nettoyage-matelas-domicile","target":"_self","cta":false,"children":[]},{"label":"Véhicules","url":"/nettoyage-voiture-domicile","target":"_self","cta":false,"children":[]},{"label":"Polissage & céramique","url":"/polissage-voiture-liege","target":"_self","cta":false,"children":[]},{"label":"Tapis","url":"/nettoyage-tapis","target":"_self","cta":false,"children":[]},{"label":"Terrasses","url":"/nettoyage-terrasse","target":"_self","cta":false,"children":[]},{"label":"Camping-cars & caravanes","url":"/nettoyage-camping-car-et-caravane","target":"_self","cta":false,"children":[]},{"label":"Flottes & abonnements","url":"/offre-professionnelle-de-nettoyage-voiture-entreprises-independants","target":"_self","cta":false,"children":[]}]'),
('Keepnew', 'footer', 'fr', '[{"label":"Tarifs","url":"/tarifs","target":"_self","cta":false,"children":[]},{"label":"Atelier de Visé","url":"/atelier","target":"_self","cta":false,"children":[]},{"label":"Blog","url":"/blog","target":"_self","cta":false,"children":[]},{"label":"Prendre RDV","url":"/rendez-vous-en-ligne","target":"_self","cta":false,"children":[]},{"label":"Contact","url":"/contactez-nous","target":"_self","cta":false,"children":[]}]'),
('Liens légaux', 'footer_legal', 'fr', '[{"label":"Conditions générales","url":"/conditions-generales","target":"_self","cta":false,"children":[]},{"label":"Confidentialité & cookies","url":"/politique-confidentialite","target":"_self","cta":false,"children":[]}]');
