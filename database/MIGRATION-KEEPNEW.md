# Migration de test.aforet.be vers keepnew.be : liste complète

Le code ne contient aucune adresse « test.aforet.be » écrite en dur : les liens, les URL canoniques, les données structurées et les e-mails utilisent automatiquement le domaine sur lequel le site tourne. La migration consiste donc surtout à **copier, configurer et rediriger**.

---

## A. Avant la bascule (sans toucher au site actuel)

### 1. Inventaire de l'ancien site WordPress (le plus important pour le référencement)
- [ ] Exporter **toutes les URL de l'ancien keepnew.be** : Google Search Console › Pages (exporter), et/ou le sitemap actuel (`keepnew.be/sitemap_index.xml`), et/ou Screaming Frog (gratuit jusqu'à 500 URL).
- [ ] Pour chaque ancienne URL, noter la nouvelle page correspondante (tableau « ancienne → nouvelle »). Les pages qui gardent le même slug n'ont besoin de rien.
- [ ] Repérer les fichiers liés de l'extérieur (`/wp-content/uploads/…`, ex. `keepnew-cgv.pdf`) : les rediriger vers la nouvelle page ou le nouveau fichier.
- [ ] Préparer les redirections dans **Admin › Redirections** (301) sur le site de test : elles seront copiées avec la base.

### 2. Contenu final sur le site de test
- [ ] Importer et publier les pages préparées (SQL dans `database/pages/`) : conditions générales, politique de confidentialité, nettoyage de tapis, tarifs…
- [ ] Importer le menu principal et le pied de page (`database/menus/`), vérifier chaque lien (dont **« Atelier de Visé » : `/atelier` n'existe pas encore**).
- [ ] Toutes les pages en brouillon à publier sont publiées ; aucune page de test ne reste publiée.
- [ ] Remplacer les photos manquantes (blocs « héros » sans image).
- [ ] Vérifier Admin › Erreurs 404 : plus rien dans « À traiter » qui viendrait du site lui-même.

### 3. Comptes et services externes à préparer
- [ ] **Clé API Google** (avis Google) : dans Google Cloud Console › Identifiants, si la clé est restreinte par site web, ajouter `keepnew.be` et `www.keepnew.be`.
- [ ] **Google Tag Manager / GA4** : le même conteneur peut servir ; vérifier dans GA4 que le flux de données pointe vers `https://keepnew.be`.
- [ ] **Meta (pixel)**, **Google Ads** : vérifier le domaine déclaré / le domaine vérifié dans le Business Manager.
- [ ] **Zenbooker** : vérifier que la page de réservation et ses e-mails renvoient vers keepnew.be (et non test.aforet.be ou l'ancien WordPress).
- [ ] **Mailchimp** : liens des formulaires et de la signature vers le nouveau site.
- [ ] **Fiche Google Business Profile** : lien du site et lien de réservation.
- [ ] Réseaux sociaux (Facebook, Instagram, LinkedIn) : lien du site.

---

## B. Le jour de la bascule (sur OVH)

### 4. Hébergement et fichiers
- [ ] Faire une **sauvegarde complète de l'ancien WordPress** (fichiers + base) et la garder plusieurs mois.
- [ ] Déployer le code (même méthode que pour test.aforet.be : `git pull` de la branche `deploy`) dans le dossier de keepnew.be (ou faire pointer le domaine vers le dossier du site de test).
- [ ] Copier le dossier **`storage/uploads/`** (images, PDF, vidéos) depuis le site de test.
- [ ] Vérifier que les dossiers `storage/` (uploads, cache, logs) sont accessibles en écriture.

### 5. Base de données
- [ ] Exporter la base du site de test (phpMyAdmin › Exporter) et l'importer dans la base de production (ou réutiliser la base de test si c'est la même).
- [ ] Créer **`config/config.local.php`** (modèle : `config/config.local.example.php`) avec les identifiants de la base de production, `APP_ENV = 'production'`, `BASE_URL = 'https://keepnew.be'`, `SHOW_ERRORS = false`, `ALLOW_CODE_EDIT = false`.

### 6. Domaine et HTTPS
- [ ] Domaine OVH : `keepnew.be` et `www.keepnew.be` pointent vers l'hébergement (Multisite OVH).
- [ ] Activer le **certificat SSL** (Let's Encrypt OVH) pour `keepnew.be` **et** `www.keepnew.be`.
- [ ] Choisir une seule adresse (recommandé : `https://keepnew.be` sans www) et rediriger le reste en 301. À ajouter en haut du `.htaccess`, juste après `RewriteEngine On` :
  ```
  RewriteCond %{HTTP_HOST} ^www\.keepnew\.be$ [NC]
  RewriteRule ^ https://keepnew.be%{REQUEST_URI} [R=301,L]
  RewriteCond %{HTTPS} !=on
  RewriteCond %{HTTP:X-Forwarded-Proto} !=https
  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
  ```
  (Je peux l'ajouter au code : il ne s'activera que sur keepnew.be.)

### 7. Réglages dans l'admin (Admin › Réglages), sur keepnew.be
- [ ] **Référencement** : décocher « noindex sur tout le site » (le site de test est en noindex : **ne pas oublier**, sinon Google n'indexera rien).
- [ ] Robots global : `index,follow`.
- [ ] **Maintenance** : désactivée.
- [ ] **URL de réservation** : adresse définitive (Zenbooker ou `/rendez-vous-en-ligne`).
- [ ] **E-mails** : adresse qui reçoit les notifications, et **adresse d'expédition en `@keepnew.be`** (ex. `contact@keepnew.be`) : sinon les e-mails clients (tapis, contact, mot de passe) risquent d'arriver en spam.
- [ ] Données de l'entreprise (structured data) : nom, adresse, téléphone, e-mail, horaires, zone servie, coordonnées GPS.
- [ ] Pied de page : société, BCE, adresse, horaires.
- [ ] Logo, favicon, image de partage par défaut (Open Graph).
- [ ] Bandeau cookies : actif, lien « En savoir plus » → `/politique-confidentialite#cookies`.
- [ ] Google Place ID et clé API : identiques, puis bouton « Tester » les avis.
- [ ] Vider le cache (Réglages › Vider le cache) après la bascule.

### 8. E-mails du domaine (OVH › E-mails)
- [ ] Les boîtes `@keepnew.be` existantes continuent de fonctionner : ne pas toucher aux **enregistrements MX** de la zone DNS en changeant d'hébergement.
- [ ] Zone DNS : vérifier/ajouter **SPF** (autoriser l'envoi depuis l'hébergement OVH), **DKIM** (activable dans OVH) et **DMARC** (`v=DMARC1; p=none; rua=mailto:…` pour commencer). Indispensable pour que les e-mails envoyés par le site ne tombent pas en spam.

---

## C. Juste après la bascule (même jour)

### 9. Vérifications fonctionnelles
- [ ] `https://keepnew.be`, `http://keepnew.be`, `https://www.keepnew.be` : tous aboutissent sur `https://keepnew.be`.
- [ ] Une page inexistante renvoie bien la page 404 (et pas une page vide).
- [ ] 5 anciennes URL WordPress au hasard : redirection 301 vers la bonne page.
- [ ] Formulaire de contact : envoi + réception de la notification.
- [ ] Demande d'enlèvement de tapis : réception de la notification + **e-mail de confirmation client** (tester avec votre propre adresse, regarder aussi les spams).
- [ ] Simulateurs (auto, tapis, canapé, terrasse) : prix affichés.
- [ ] Avis Google affichés, note dans la barre du haut et le pied de page.
- [ ] Connexion admin, « Mot de passe oublié » (le lien reçu doit pointer vers keepnew.be).
- [ ] Mobile : menu, barre fixe RDV, pied de page.
- [ ] Code source d'une page : pas de `noindex`, balise `canonical` en `https://keepnew.be/…`.

### 10. Référencement
- [ ] **Google Search Console** : la propriété `keepnew.be` existe déjà (WordPress) → soumettre le nouveau sitemap, surveiller l'onglet Pages (404, redirections) pendant 4 à 6 semaines.
- [ ] ⚠️ **Le site n'a pas encore de `sitemap.xml` ni de `robots.txt`** : je peux les générer automatiquement (toutes les pages et articles publiés). À faire **avant** la bascule.
- [ ] Tester quelques pages dans l'outil « Test des résultats enrichis » de Google (avis, FAQ, services).
- [ ] Mettre à jour les liens dans Google Business Profile, les annuaires, les signatures e-mail.

---

## D. Après la bascule (semaines suivantes)
- [ ] Admin › Erreurs 404, onglet « À traiter » : rediriger les anciennes adresses qui apparaissent (une fois par semaine le premier mois).
- [ ] Search Console : vérifier l'indexation des nouvelles pages et l'absence de « soft 404 ».
- [ ] Politique de contenu (CSP) : si aucune alerte, la passer en mode bloquant.
- [ ] Garder test.aforet.be (protégé par mot de passe, en noindex) comme site de préproduction, ou le désactiver.
- [ ] Conserver la sauvegarde de l'ancien WordPress au moins 6 mois.
