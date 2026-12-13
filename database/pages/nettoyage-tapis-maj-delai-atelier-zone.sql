-- Page « Nettoyage de tapis » (/nettoyage-tapis) : MISE À JOUR CIBLÉE de textes existants.
-- Délai « rendus sous 10 jours », option dépôt à l'atelier (−20 €), zone « province de Liège ».
-- Chaque remplacement ne touche que la phrase d'origine exacte : un texte déjà modifié dans l'admin reste tel quel.
-- Sauvegarde automatique : une copie de la page est gardée dans kn_page_backup_tapis (à supprimer ensuite).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS kn_page_backup_tapis AS SELECT * FROM kn_pages WHERE slug = 'nettoyage-tapis' AND lang = 'fr';

UPDATE kn_pages SET content = REPLACE(content, '"body":"On vient le chercher chez vous, on vous le rend propre et emballé. Prix fixe dès 89 €, au jour et au créneau que vous choisissez."', '"body":"On vient le chercher chez vous, au jour et au créneau que vous choisissez : vos tapis vous sont rendus sous 10 jours après la collecte, propres et emballés. Prix fixe dès 89 €, ou 20 € de moins si vous le déposez vous-même à l\'atelier. Disponible pour le moment dans la province de Liège, bientôt dans d\'autres zones."') WHERE slug = 'nettoyage-tapis' AND lang = 'fr';
UPDATE kn_pages SET content = REPLACE(content, '"body":"Dimensions, jour et créneau d\'enlèvement : 2 minutes, sans paiement en ligne."', '"body":"Dimensions, jour et créneau d\'enlèvement, ou dépôt à l\'atelier : 2 minutes, sans paiement en ligne."') WHERE slug = 'nettoyage-tapis' AND lang = 'fr';
UPDATE kn_pages SET content = REPLACE(content, '"title":"Retour emballé","body":"On vous le rapporte emballé pour le transport, prêt à être déballé et posé."', '"title":"Retour sous 10 jours","body":"Vos tapis vous sont rendus sous 10 jours après la collecte, emballés pour le transport et prêts à être posés."') WHERE slug = 'nettoyage-tapis' AND lang = 'fr';
UPDATE kn_pages SET content = REPLACE(content, '"a":"La date de retour est convenue avec vous lors de l\'enlèvement."}', '"a":"Vos tapis vous sont rendus sous 10 jours après la collecte."},{"q":"Puis-je déposer mon tapis moi-même ?","a":"Oui. Si vous déposez votre tapis à notre atelier de Visé et venez le rechercher, vous bénéficiez de 20 € de réduction sur le prix global. Choisissez cette option dans le simulateur : les horaires de dépôt et de retrait vous sont communiqués lors de la confirmation."},{"q":"Dans quelles zones intervenez-vous ?","a":"Pour le moment, l\'enlèvement à domicile est disponible uniquement dans la province de Liège. Le service sera bientôt disponible dans d\'autres zones. En attendant, vous pouvez déposer votre tapis à notre atelier de Visé."}') WHERE slug = 'nettoyage-tapis' AND lang = 'fr';
UPDATE kn_pages SET content = REPLACE(content, '"intro":"Prix exact en ligne, enlèvement au jour de votre choix, retour emballé."', '"intro":"Prix exact en ligne, enlèvement au jour de votre choix, tapis rendus sous 10 jours. Province de Liège."') WHERE slug = 'nettoyage-tapis' AND lang = 'fr';
UPDATE kn_pages SET meta_description = 'Nettoyage de tapis avec enlèvement et retour à domicile inclus, dès 89 €. Rendus sous 10 jours, prix exact en ligne. Province de Liège, ou dépôt à l\'atelier (-20 €).' WHERE slug = 'nettoyage-tapis' AND lang = 'fr' AND meta_description = 'Nettoyage de tapis avec enlèvement et retour à domicile inclus, dès 89 €. Prix exact en ligne, jour de passage au choix. Liège, Namur, Luxembourg.';

-- Retour arrière si besoin :
-- UPDATE kn_pages p JOIN kn_page_backup_tapis b ON b.id = p.id SET p.content = b.content, p.meta_description = b.meta_description;
-- DROP TABLE kn_page_backup_tapis;
