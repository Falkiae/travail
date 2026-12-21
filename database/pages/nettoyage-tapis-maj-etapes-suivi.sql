-- Page « Nettoyage de tapis » (/nettoyage-tapis) : section « Comment ça se passe » remise à jour.
-- Lien de suivi, messages reçus à chaque étape (étiquettes), choix du retour, carte « Votre lien de suivi ».
-- Remplace uniquement le bloc « Comment ça marche » de la page ; les autres blocs ne bougent pas.
-- À importer APRÈS l'envoi FTP de app/views/blocks/how.php, public/assets/css/public.css et public/assets/admin.js.
-- Sauvegarde automatique : une copie de la page est gardée dans kn_page_backup_tapis_etapes (à supprimer ensuite).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS kn_page_backup_tapis_etapes AS SELECT * FROM kn_pages WHERE slug = 'nettoyage-tapis' AND lang = 'fr';

UPDATE kn_pages
SET content = JSON_SET(
      content,
      REPLACE(JSON_UNQUOTE(JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type')), '.type', ''),
      JSON_EXTRACT('{"type":"how","bg":"alt","columns":"4","eyebrow":"COMMENT ÇA SE PASSE","h2":"Votre tapis propre, sans bouger de chez vous","intro":"Du premier clic au retour, un lien personnel vous montre où en sont vos tapis, et nous vous prévenons à chaque étape.","steps":[{"title":"Vous demandez en ligne","body":"Dimensions et jour d\'enlèvement : 2 minutes, sans paiement en ligne. Vous recevez aussitôt votre lien de suivi.","alt":"Ou déposez-les vous-même à l\'atelier de Visé : 20 € de moins.","tag_icon":"mail","tag":"E-mail de confirmation"},{"title":"On passe les chercher","body":"Un SMS vous donne l\'heure de passage. Le technicien mesure vos tapis devant vous : le prix annoncé ne change que si un tapis est plus grand.","tag_icon":"sms","tag":"SMS : heure de passage"},{"title":"Traitement complet à l\'atelier","body":"Dépoussiérage intégral, lavage à plat recto-verso, brossage manuel et traitement bactéricide.","tag_icon":"mail","tag":"E-mail : vos tapis sont chez nous"},{"title":"Vous choisissez votre retour","body":"Sous 10 jours, vos tapis sont prêts : choisissez le jour de retour en un clic. Un SMS vous donne l\'heure, vous payez à la remise.","alt":"Déposés à l\'atelier ? Vous choisissez quand venir les chercher.","tag_icon":"both","tag":"E-mail + SMS : tapis prêts"}],"track_title":"Votre lien de suivi","track_body":"Sans compte ni mot de passe : l\'état de vos tapis, le prix, l\'heure de passage et le choix du retour au même endroit.","track_current":"3","track_points":[{"label":"Demande reçue","sub":""},{"label":"Tapis enlevés","sub":""},{"label":"À l\'atelier","sub":"en cours"},{"label":"Prêts","sub":"choix du retour"},{"label":"Rendus","sub":""}],"visible":["desktop","tablet","mobile"]}', '$')
    )
WHERE slug = 'nettoyage-tapis' AND lang = 'fr'
  AND JSON_VALID(content)
  AND JSON_SEARCH(content, 'one', 'how', NULL, '$[*].type') IS NOT NULL;

-- Retour arrière si besoin :
-- UPDATE kn_pages p JOIN kn_page_backup_tapis_etapes b ON b.id = p.id SET p.content = b.content;
-- DROP TABLE kn_page_backup_tapis_etapes;
