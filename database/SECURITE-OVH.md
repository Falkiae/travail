# Sécurité : actions à faire sur OVH (une seule fois)

Ces deux réglages se font par FTP (ou le gestionnaire de fichiers OVH), sur **test.aforet.be** puis sur **keepnew.be**.

## 1. Fichier de configuration du serveur : `config/config.local.php`

Objectif : les identifiants de base de données ne sont plus dans le code (git), et le site tourne toujours en mode « production » (erreurs PHP jamais affichées aux visiteurs, cookies sécurisés).

1. Ouvrez par FTP le fichier `config/config.php` **actuellement sur le serveur** et notez les valeurs de `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
2. Copiez `config/config.local.example.php` en `config/config.local.php` (même dossier).
3. Dans `config.local.php`, remplacez les valeurs par celles notées à l'étape 1, et `BASE_URL` par l'adresse du site (`https://test.aforet.be` ou `https://keepnew.be`).
4. Rechargez le site : il doit fonctionner normalement.
5. Seulement ensuite : si `config/config.php` du serveur a été modifié à la main (vrais identifiants dedans), remettez-le à la version du dépôt (sur le serveur : `git checkout config/config.php`, ou demandez-moi). Les identifiants vivent désormais uniquement dans `config.local.php`, que `git pull` n'écrase jamais.

> En cas de page blanche : mettez temporairement `define('SHOW_ERRORS', true);` dans `config.local.php` pour voir l'erreur, puis remettez `false`. Les erreurs sont aussi enregistrées dans `storage/logs/php-errors.log`.

### Modifier le code PHP d'un bloc (Admin › Blocs)
C'est désormais désactivé par sécurité (un accès admin volé ne permet plus d'exécuter du code sur le serveur). Pour une modification ponctuelle : `define('ALLOW_CODE_EDIT', true);` dans `config.local.php`, faites la modification, puis remettez `false`.

## 2. Mot de passe devant le site de TEST (test.aforet.be uniquement)

1. Générez une ligne utilisateur/mot de passe chiffrée : sur votre ordinateur avec la commande `htpasswd -nB keepnew`, ou avec un générateur « htpasswd bcrypt » en ligne de confiance. Résultat du type `keepnew:$2y$10$…`.
2. Créez par FTP un fichier `.htpasswd` **à la racine de votre hébergement, hors du dossier web du site** (dossier au-dessus de `www`), contenant cette ligne.
3. Trouvez le chemin complet : Espace client OVH › Hébergement › onglet « Informations générales » (ligne « Chemin absolu » / « homez… »). Exemple : `/homez.123/monlogin/.htpasswd`.
4. Dans le `.htaccess` à la racine du site, en bas, remplacez le chemin d'exemple par le vôtre et retirez les `#` du bloc « Protection du site de TEST ».
5. Ouvrez test.aforet.be : le navigateur doit demander l'identifiant. keepnew.be n'est pas concerné (la règle ne vise que test.aforet.be).

> Si le site affiche « Erreur 500 » après l'étape 4 : le chemin du `.htpasswd` est faux. Remettez les `#` et vérifiez le chemin.

## 3. Sauvegardes : à vérifier

- [ ] Espace client OVH › Hébergement › Bases de données : les sauvegardes automatiques sont actives (OVH garde en général plusieurs jours). Notez la durée.
- [ ] Faites un export manuel de la base (bouton « Créer une sauvegarde ») et téléchargez-le une fois, pour vérifier que ça fonctionne.
- [ ] Sauvegardez aussi le dossier `storage/uploads/` (vos images et fichiers) : par FTP, une copie sur votre ordinateur ou un cloud, au moins une fois par mois.
- [ ] Testez une restauration une fois (par exemple sur la base du site de test) pour être sûr de savoir le faire le jour où il le faudra.

## Ce qui est déjà en place dans le code

- Connexion admin : blocage 15 minutes après 5 échecs (même adresse IP ou même e-mail), ralentissement après chaque échec, journal des connexions sur le tableau de bord.
- Fichiers SVG nettoyés à l'envoi (scripts et liens dangereux retirés, fichiers suspects refusés) ; aucun script ne peut s'exécuter dans un fichier de la médiathèque.
- En-têtes de sécurité : HSTS (HTTPS imposé), Permissions-Policy, version de PHP masquée, politique de contenu (CSP) en mode observation.
