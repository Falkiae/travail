<?php
/**
 * Modèle de configuration du serveur.
 * Copiez ce fichier en « config.local.php » (même dossier) sur le serveur et complétez-le.
 * config.local.php n'est PAS versionné : un « git pull » ne l'écrase jamais.
 * Ses valeurs priment sur celles de config.php.
 */

// Base de données (Espace client OVH › Hébergement › Bases de données)
define('DB_HOST', 'xxxxxx.mysql.db');
define('DB_NAME', 'nom_de_la_base');
define('DB_USER', 'utilisateur');
define('DB_PASS', 'mot_de_passe');

// Environnement : 'production' sur keepnew.be et test.aforet.be
define('APP_ENV', 'production');
define('BASE_URL', 'https://keepnew.be');

// Afficher les erreurs PHP à l'écran (uniquement pour dépanner, puis remettre à false)
define('SHOW_ERRORS', false);

// Autoriser la modification du code PHP des blocs dans l'admin (Admin › Blocs).
// À laisser à false : passer à true uniquement le temps d'une modification.
define('ALLOW_CODE_EDIT', false);

// Plateforme de réservation (tapis, terrasses, devis sur mesure). Facultatif :
// sans ces lignes, l'adresse se règle dans Admin › Réglages › Plateforme de réservation
// et la clé est lue automatiquement quand site et plateforme partagent la même base.
// define('KEEPNEW_API_URL', 'https://booking.keepnew.be');
// define('KEEPNEW_API_KEY', '');
