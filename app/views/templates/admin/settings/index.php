<?php
function s(array $settings, string $key, string $default = ''): string {
    return htmlspecialchars($settings[$key] ?? $default);
}
?>

<?php
$__secs = array(
  'Identité' => array('identite' => 'Nom, logo et icône', 'coordonnees' => 'Coordonnées et contact', 'footer' => 'Pied de page'),
  'Bandeaux et boutons' => array('topbar' => 'Bandeau de réassurance', 'cta' => 'Bouton « Réserver » flottant', 'cookies' => 'Bannière cookies'),
  'Google et suivi' => array('seo' => 'Référencement', 'stats' => 'Statistiques (Analytics)'),
  'Intégrations' => array('plateforme' => 'Plateforme de réservation', 'appli' => 'Application interne', 'avis' => 'Avis Google', 'social' => 'Réseaux sociaux'),
  'Avancé' => array('maintenance' => 'Maintenance et cache'),
);
?>
<div class="page-header">
  <div>
    <h1>Réglages</h1>
    <p class="page-sub">Une rubrique à la fois. « Enregistrer » garde toutes vos modifications, quelle que soit la rubrique.</p>
  </div>
</div>

<div class="st-layout">
<nav class="st-nav" aria-label="Rubriques des réglages">
<?php foreach ($__secs as $__g => $__items): ?>
  <div class="st-nav__g"><?= htmlspecialchars($__g) ?></div>
<?php foreach ($__items as $__k => $__l): ?>
  <a href="#<?= $__k ?>" class="st-nav__a" data-sec-link="<?= $__k ?>"><?= htmlspecialchars($__l) ?></a>
<?php endforeach; endforeach; ?>
</nav>
<div class="st-main">
<form method="POST" action="/admin/settings" id="st-form">
  <input type="hidden" name="_section" id="st-section" value="">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

  <!-- Mode développement -->
  <div class="card" style="border: 2px solid #f59e0b; background: #fffbeb;" data-sec="seo">
    <div class="card-title">Indexation par Google</div>
    <div class="form-group">
      <label style="display:flex; align-items:center; gap:.75rem; cursor:pointer; font-weight:600;">
        <input type="checkbox" name="noindex_all" value="1" <?= !empty($settings['noindex_all']) && $settings['noindex_all'] === '1' ? 'checked' : '' ?> style="width:1.25rem;height:1.25rem;">
        Bloquer l'indexation (noindex,nofollow sur toutes les pages)
      </label>
      <p style="margin-top:.5rem; color:#92400e; font-size:.85rem;">Active <code>noindex,nofollow</code> sur l'ensemble du site — à désactiver avant le lancement en production.</p>
    </div>
  </div>

  <!-- Général -->
  <div class="card" data-sec="identite">
    <div class="card-title">Nom du site et liens</div>
    <div class="form-row">
      <div class="form-group">
        <label for="site_name">Nom du site</label>
        <input type="text" id="site_name" name="site_name" value="<?= s($settings, 'site_name') ?>">
      </div>
      <div class="form-group">
        <label for="site_baseline">Baseline / Slogan</label>
        <input type="text" id="site_baseline" name="site_baseline" value="<?= s($settings, 'site_baseline') ?>">
      </div>
    </div>
    <div class="form-group">
      <label for="booking_url">URL de réservation <small style="font-weight:400;opacity:.6">(utilisée par tous les boutons « Réserver » du site, dont le CTA sticky)</small></label>
      <input type="text" id="booking_url" name="booking_url" value="<?= s($settings, 'booking_url') ?>" placeholder="/reservation">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="favicon">Icône du site</label>
        <?php $__fav = trim(s($settings, 'favicon')); ?>
        <div class="input-row">
          <img id="favicon-preview" src="<?= $__fav !== '' ? $__fav : '/public/assets/favicon/keepnew.svg' ?>" alt="" width="40" height="40" style="width:40px;height:40px;object-fit:contain;flex:none">
          <input type="text" id="favicon" name="favicon" value="<?= s($settings, 'favicon') ?>" placeholder="K Keepnew" style="flex:1">
          <button type="button" class="btn btn-secondary btn-sm" id="favicon-media-btn">Médiathèque</button>
        </div>
        <small style="color:var(--color-muted)">Affichée dans l'onglet, sur Google et sur l'écran d'accueil d'un téléphone. Vide : le K Keepnew. Sinon une image carrée PNG d'au moins 192 px.</small>
      </div>
      <div class="form-group">
        <label for="og_image_default">Image OG par défaut (URL)</label>
        <input type="text" id="og_image_default" name="og_image_default" value="<?= s($settings, 'og_image_default') ?>">
      </div>
    </div>
    <div class="form-group">
      <label for="robots_global">Robots global</label>
      <select id="robots_global" name="robots_global">
        <?php foreach (['index,follow' => 'index, follow', 'noindex,follow' => 'noindex, follow', 'noindex,nofollow' => 'noindex, nofollow'] as $v => $l): ?>
        <option value="<?= htmlspecialchars($v) ?>" <?= ($settings['robots_global'] ?? 'index,follow') === $v ? 'selected' : '' ?>><?= htmlspecialchars($l) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <!-- Logo -->
  <div class="card" data-sec="identite">
    <div class="card-title">Logo</div>
    <p class="help-text">Trois versions du logo, choisies automatiquement selon le fond du hero. Une fois la navigation défilée (fond crème fixe), c'est toujours la version sombre qui s'affiche — quel que soit le hero en dessous.</p>
    <div class="form-row">
      <div class="form-group">
        <label for="logo_url">Logo version sombre</label>
        <div class="input-row">
          <input type="text" id="logo_url" name="logo_url" value="<?= s($settings, 'logo_url') ?>" placeholder="/uploads/logo.svg" style="flex:1">
          <button type="button" class="btn btn-secondary btn-sm" id="logo-media-btn">Médiathèque</button>
        </div>
        <small style="color:var(--color-muted)">Affiché sur fond clair (blanc, ivoire, crème) et une fois la navigation défilée. Laissez vide pour afficher le nom du site en texte.</small>
      </div>
      <div class="form-group">
        <label for="logo_light_url">Logo version claire</label>
        <div class="input-row">
          <input type="text" id="logo_light_url" name="logo_light_url" value="<?= s($settings, 'logo_light_url') ?>" placeholder="/uploads/logo-light.svg" style="flex:1">
          <button type="button" class="btn btn-secondary btn-sm" id="logo-light-media-btn">Médiathèque</button>
        </div>
        <small style="color:var(--color-muted)">Affiché sur hero navy / navy foncé / vidéo. Si vide, le logo sombre est utilisé partout.</small>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="logo_rose_url">Logo version rose <small style="font-weight:400;opacity:.6">(optionnel)</small></label>
        <div class="input-row">
          <input type="text" id="logo_rose_url" name="logo_rose_url" value="<?= s($settings, 'logo_rose_url') ?>" placeholder="/uploads/logo-rose.svg" style="flex:1">
          <button type="button" class="btn btn-secondary btn-sm" id="logo-rose-media-btn">Médiathèque</button>
        </div>
        <small style="color:var(--color-muted)">Affiché uniquement sur hero à fond rose poudré. Si vide, le logo sombre est utilisé (comportement actuel).</small>
      </div>
      <div class="form-group">
        <label for="logo_alt">Texte alternatif du logo</label>
        <input type="text" id="logo_alt" name="logo_alt" value="<?= s($settings, 'logo_alt') ?>" placeholder="Keepnew — Nettoyage à domicile">
      </div>
    </div>
    <?php if (!empty($settings['logo_url']) || !empty($settings['logo_light_url']) || !empty($settings['logo_rose_url'])): ?>
    <div class="form-row">
      <?php if (!empty($settings['logo_url'])): ?>
      <div class="form-group">
        <label>Aperçu — fond clair / défilé</label>
        <div style="background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius);padding:1rem;display:inline-flex;align-items:center">
          <img src="<?= htmlspecialchars($settings['logo_url']) ?>" alt="" style="max-height:50px;max-width:180px;object-fit:contain">
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($settings['logo_light_url'])): ?>
      <div class="form-group">
        <label>Aperçu — fond navy</label>
        <div style="background:#24355C;border:1px solid #24355C;border-radius:var(--radius);padding:1rem;display:inline-flex;align-items:center">
          <img src="<?= htmlspecialchars($settings['logo_light_url']) ?>" alt="" style="max-height:50px;max-width:180px;object-fit:contain">
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($settings['logo_rose_url'])): ?>
      <div class="form-group">
        <label>Aperçu — fond rose</label>
        <div style="background:#F8E7E9;border:1px solid #EFC6CB;border-radius:var(--radius);padding:1rem;display:inline-flex;align-items:center">
          <img src="<?= htmlspecialchars($settings['logo_rose_url']) ?>" alt="" style="max-height:50px;max-width:180px;object-fit:contain">
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Tracking -->
  <div class="card" data-sec="stats">
    <div class="card-title">Statistiques et codes de suivi</div>
    <div class="form-group">
      <label for="gtm_id">Google Tag Manager ID</label>
      <input type="text" id="gtm_id" name="gtm_id" value="<?= s($settings, 'gtm_id') ?>" placeholder="GTM-XXXXXXX" pattern="\s*[Gg][Tt][Mm]-[A-Za-z0-9]{4,12}\s*" autocomplete="off" spellcheck="false" style="max-width:260px">
      <p class="help-text">Format <code>GTM-XXXXXXX</code>. Laissez vide pour couper tout le suivi. GTM est chargé sur toutes les pages, sauf dans l'aperçu de l'éditeur.</p>
    </div>
    <div class="help-text" style="background:#f0f9ff;border-left:4px solid var(--color-primary);padding:.75rem;border-radius:var(--radius);margin-bottom:1rem">
      <strong>Google Analytics 4, Meta, Google Ads…</strong> se configurent <strong>dans GTM</strong>, pas ici : balise Google avec votre ID <code style="white-space:nowrap">G-XXXXXXXXXX</code>, puis une balise par événement ci-dessous.
      Ne collez pas en plus le code GA4 dans les champs « Code personnalisé » : les visites seraient comptées deux fois.
    </div>
    <details class="form-group" style="margin-bottom:1rem">
      <summary style="cursor:pointer;font-weight:600">Événements envoyés au dataLayer (pour configurer GTM)</summary>
      <div style="font-size:.875rem;line-height:1.55;margin-top:.6rem">
        <p style="margin:.25rem 0"><strong>Réservation en ligne</strong> (formulaire de la plateforme, e-commerce GA4) :
          <code>view_item_list</code>, <code>view_item</code>, <code>add_to_cart</code>, <code>remove_from_cart</code>, <code>view_cart</code>, <code>begin_checkout</code>, <code>add_shipping_info</code>,
          <code>purchase</code> (rendez-vous confirmé ou commande tapis ; <code>transaction_id</code>, <code>value</code>, <code>items</code>, <code>event_id</code> pour Meta),
          <code>generate_lead</code> (demande de devis), <code>kn_step</code> (étape du formulaire).</p>
        <p style="margin:.25rem 0"><strong>Demandes</strong> : <code>demande_contact</code> (type_formulaire, sujet), <code>demande_terrasse</code> (value), <code>demande_abonnement</code>, <code>demande_tapis</code>.</p>
        <p style="margin:.25rem 0"><strong>Clics</strong> : <code>clic_rdv</code>, <code>clic_telephone</code>, <code>clic_email</code>, <code>clic_whatsapp</code>, <code>clic_messenger</code> (paramètre <code>emplacement</code> : menu, bandeau_haut, barre_fixe, pied_de_page, bloc_… ; plus <code>texte_lien</code> pour <code>clic_rdv</code>).</p>
        <p style="margin:.25rem 0"><strong>Simulateurs</strong> : <code>simulateur_tapis_*</code>, <code>simulateur_auto_*</code>. <strong>Cookies</strong> : <code>consentement_cookies</code> (choix).</p>
        <p style="margin:.25rem 0;opacity:.75">Aucun nom, e-mail ni téléphone n'est envoyé au dataLayer.</p>
      </div>
    </details>
    <div class="form-group">
      <label for="head_custom_code">Code personnalisé &lt;head&gt;</label>
      <textarea id="head_custom_code" name="head_custom_code" rows="4" placeholder="<!-- meta de vérification, scripts… -->" spellcheck="false" style="font-family:monospace;font-size:.85rem"><?= s($settings, 'head_custom_code') ?></textarea>
      <p class="help-text">Ajouté tel quel en fin de &lt;head&gt; sur toutes les pages publiques. Un script ici ne respecte pas le choix cookies : préférez GTM.</p>
    </div>
    <div class="form-group">
      <label for="body_custom_code">Code personnalisé &lt;body&gt; (début)</label>
      <textarea id="body_custom_code" name="body_custom_code" rows="4" placeholder="<!-- noscript, scripts… -->" spellcheck="false" style="font-family:monospace;font-size:.85rem"><?= s($settings, 'body_custom_code') ?></textarea>
      <p class="help-text">Ajouté juste après l'ouverture du &lt;body&gt;.</p>
    </div>
  </div>

  <!-- Cookies / Consent Mode v2 -->
  <div class="card" data-sec="cookies">
    <div class="card-title">Bannière cookies</div>
    <div class="form-group">
      <label>
        <input type="hidden" name="cookie_banner_enabled" value="0">
        <input type="checkbox" name="cookie_banner_enabled" value="1" <?= ($settings['cookie_banner_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
        Afficher le bandeau de cookies
      </label>
    </div>
    <div class="help-text" data-cookie-off-warn style="background:#fff4e5;border-left:4px solid #d97706;padding:.75rem;border-radius:var(--radius);margin-bottom:1rem<?= ($settings['cookie_banner_enabled'] ?? '1') === '1' ? ';display:none' : '' ?>">
      <strong>Attention :</strong> sans bandeau, personne ne peut accepter les cookies. Google Analytics et les publicités restent alors en mode refusé pour tous les visiteurs : presque aucune donnée.
    </div>
    <div class="form-group">
      <label for="cookie_banner_title">Titre du bandeau</label>
      <input type="text" id="cookie_banner_title" name="cookie_banner_title" value="<?= s($settings, 'cookie_banner_title') ?>" placeholder="Des cookies, si vous le voulez">
    </div>
    <div class="form-group">
      <label for="cookie_banner_text">Texte du bandeau</label>
      <textarea id="cookie_banner_text" name="cookie_banner_text" rows="3" placeholder="Avec votre accord, Keepnew et ses partenaires (Google, Meta) utilisent des cookies pour mesurer l'audience, suivre nos publicités et afficher les cartes. Vous pouvez changer d'avis à tout moment via « Gérer les cookies »."><?= s($settings, 'cookie_banner_text') ?></textarea>
      <small style="color:var(--color-muted)">Gardez : qui (Keepnew et ses partenaires), pourquoi, et comment changer d'avis. Laissé vide, le texte conforme ci-dessus est utilisé.</small>
    </div>
    <div class="form-group">
      <label for="cookie_policy_url">URL de la politique de cookies</label>
      <input type="text" id="cookie_policy_url" name="cookie_policy_url" value="<?= s($settings, 'cookie_policy_url') ?>" placeholder="/politique-cookies">
    </div>
    <div class="help-text" style="background:#f0f9ff;border-left:4px solid var(--color-primary);padding:.75rem;border-radius:var(--radius)">
      Le <strong>Consent Mode v2</strong> de Google est géré automatiquement, par catégorie : « Mesure d'audience » → <code>analytics_storage</code> ;
      « Publicité » → <code>ad_storage</code>, <code>ad_user_data</code>, <code>ad_personalization</code> ; « Contenus externes » → <code>personalization_storage</code>, carte Google et vidéos.
      Tout est refusé par défaut. Le choix est redemandé après 6 mois, et « Gérer les cookies » (pied de page) permet de le changer à tout moment.
      Dans GTM, l'événement <code>consentement_cookies</code> donne <code>choix</code> (accepte, refuse, personnalise) et les 3 catégories.
    </div>
    <?php $cs = isset($consentStats) && is_array($consentStats) ? $consentStats : array(); ?>
    <div class="help-text" style="margin-top:1rem;background:#f7f4ec;border-left:4px solid #b0821f;padding:.75rem;border-radius:var(--radius)">
      <strong>Choix des visiteurs, 30 derniers jours</strong> (preuve du consentement, sans donnée personnelle) :
      <?php if (empty($cs['total'])): ?>
        aucun choix enregistré pour l'instant.
      <?php else: $pc = function ($n) use ($cs) { return round(100 * $n / max(1, $cs['total'])) . ' %'; }; ?>
        <?= (int) $cs['total'] ?> visiteurs — tout accepté <?= $pc($cs['all']) ?>, tout refusé <?= $pc($cs['none']) ?>, personnalisé <?= $pc($cs['custom']) ?>.
        Par catégorie : mesure d'audience <?= $pc($cs['analytics']) ?>, publicité <?= $pc($cs['ads']) ?>, contenus externes <?= $pc($cs['external']) ?>.
      <?php endif; ?>
    </div>
    <script>
    (function () {
      var cb = document.querySelector('input[type="checkbox"][name="cookie_banner_enabled"]'), w = document.querySelector('[data-cookie-off-warn]');
      if (cb && w) cb.addEventListener('change', function () { w.style.display = cb.checked ? 'none' : ''; });
    })();
    </script>
  </div>

  <!-- Réseaux sociaux -->
  <div class="card" data-sec="social">
    <div class="card-title">Réseaux sociaux</div>
    <div class="form-row">
      <div class="form-group">
        <label for="social_linkedin">LinkedIn</label>
        <input type="url" id="social_linkedin" name="social_linkedin" value="<?= s($settings, 'social_linkedin') ?>" placeholder="https://linkedin.com/company/…">
      </div>
      <div class="form-group">
        <label for="social_twitter">Twitter / X</label>
        <input type="url" id="social_twitter" name="social_twitter" value="<?= s($settings, 'social_twitter') ?>" placeholder="https://twitter.com/…">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="social_facebook">Facebook</label>
        <input type="url" id="social_facebook" name="social_facebook" value="<?= s($settings, 'social_facebook') ?>" placeholder="https://facebook.com/…">
      </div>
      <div class="form-group">
        <label for="social_instagram">Instagram</label>
        <input type="url" id="social_instagram" name="social_instagram" value="<?= s($settings, 'social_instagram') ?>" placeholder="https://instagram.com/…">
      </div>
    </div>
  </div>

  <!-- Contact (bloc « Contact ») -->
  <div class="card" data-sec="coordonnees">
    <div class="card-title">Contact &amp; messagerie</div>
    <p class="help-text">Utilisés par le bloc « Contact » : réception du formulaire, boutons WhatsApp et Messenger. Les messages arrivent dans l'app booking (Demandes) et une copie part à l'adresse ci-dessous. Si la plateforme ne répond pas, le message reste sur le site et lui est renvoyé automatiquement.</p>
    <div class="form-row">
      <div class="form-group">
        <label for="contact_notify_email">E-mail qui reçoit les messages</label>
        <input type="email" id="contact_notify_email" name="contact_notify_email" value="<?= s($settings, 'contact_notify_email') ?>" placeholder="contact@keepnew.be">
      </div>
      <div class="form-group">
        <label for="contact_from_email">Adresse d'expédition <small style="font-weight:400;opacity:.6">(optionnel)</small></label>
        <input type="email" id="contact_from_email" name="contact_from_email" value="<?= s($settings, 'contact_from_email') ?>" placeholder="no-reply@votre-domaine.be">
        <small class="help-text">Vide = no-reply@ votre domaine. Chez OVH, utilisez une adresse de votre domaine pour éviter le spam.</small>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="whatsapp_number">Numéro WhatsApp</label>
        <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?= s($settings, 'whatsapp_number') ?>" placeholder="+32 455 13 84 19">
        <small class="help-text">Format international (avec l'indicatif du pays).</small>
      </div>
      <div class="form-group">
        <label for="messenger_page">Page Messenger</label>
        <input type="text" id="messenger_page" name="messenger_page" value="<?= s($settings, 'messenger_page') ?>" placeholder="keepnew.be ou https://m.me/keepnew.be">
        <small class="help-text">Identifiant de votre page Facebook (la partie après facebook.com/).</small>
      </div>
    </div>
  </div>

  <!-- Plateforme de réservation (tapis, terrasse, devis sur mesure) -->
  <?php $__bk = \App\Core\BookingApi::config(\App\Core\Database::getInstance()); ?>
  <div class="card" id="plateforme" data-sec="plateforme">
    <div class="card-title">Plateforme de réservation</div>
    <p class="help-text">Le formulaire de contact, le simulateur tapis, le simulateur terrasse et les formulaires « devis sur mesure » envoient leurs demandes à la plateforme (suivi, réponses et e-mails envoyés par Brevo). Si la plateforme est injoignable, la demande reste sur le site, part aussi par e-mail et est renvoyée automatiquement : l'accueil de l'admin vous prévient si elle tarde.</p>
    <div class="form-row">
      <div class="form-group">
        <label for="booking_api_url">Adresse de la plateforme</label>
        <input type="url" id="booking_api_url" name="booking_api_url" value="<?= s($settings, 'booking_api_url') ?>" placeholder="https://booking.keepnew.be"<?= defined('KEEPNEW_API_URL') ? ' disabled' : '' ?>>
        <small class="help-text"><?= defined('KEEPNEW_API_URL') ? 'Fixée dans config.local.php.' : 'Vide = liaison coupée (les demandes restent sur le site, comme avant).' ?></small>
      </div>
      <div class="form-group">
        <label for="booking_api_key">Clé de liaison</label>
        <input type="password" id="booking_api_key" name="booking_api_key" value="<?= s($settings, 'booking_api_key') ?>" autocomplete="off" onfocus="this.type='text'" placeholder="<?= $__bk['key_source'] === 'platform' ? 'Lue automatiquement dans la plateforme' : 'Copiée depuis la plateforme' ?>"<?= defined('KEEPNEW_API_KEY') ? ' disabled' : '' ?>>
        <small class="help-text"><?php if (defined('KEEPNEW_API_KEY')): ?>Fixée dans config.local.php.<?php elseif ($__bk['key_source'] === 'platform'): ?>Site et plateforme partagent la même base : la clé est lue automatiquement. Laissez vide.<?php else: ?>Plateforme › Tapis › Réglages › « Liaison avec le site ».<?php endif; ?></small>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
      <button type="button" class="btn btn-secondary btn-sm" data-test-booking>Tester la liaison</button>
      <span class="help-text" data-test-booking-out style="margin:0"></span>
    </div>
    <ul data-test-booking-list hidden style="margin:.6rem 0 0;padding-left:1.1rem;font-size:.875rem;line-height:1.6"></ul>
  </div>
  <script>
  (function () {
    var b = document.querySelector('[data-test-booking]'), out = document.querySelector('[data-test-booking-out]');
    if (!b) return;
    b.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
      fd.append('url', document.getElementById('booking_api_url').value);
      fd.append('key', document.getElementById('booking_api_key').value);
      b.disabled = true; out.textContent = 'Test en cours…'; out.style.color = '';
      fetch('/<?= ADMIN_PATH ?>/settings/test-booking', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          out.textContent = j.message || ''; out.style.color = j.ok ? '#15803d' : '#b91c1c';
          var ul = document.querySelector('[data-test-booking-list]'), d = j.details || {}, items = [];
          (d.info || []).forEach(function (t) { items.push([t, '']); });
          (d.warnings || []).forEach(function (t) { items.push([t, '#b45309']); });
          ul.innerHTML = ''; items.forEach(function (it) { var li = document.createElement('li'); li.textContent = it[0]; if (it[1]) li.style.color = it[1]; ul.appendChild(li); });
          ul.hidden = !items.length;
        })
        .catch(function () { out.textContent = 'Test impossible (erreur du site).'; out.style.color = '#b91c1c'; })
        .then(function () { b.disabled = false; });
    });
  })();
  </script>

  <!-- Avis Google -->
  <div class="card" data-sec="avis">
    <div class="card-title">Avis Google (My Business)</div>
    <p class="help-text">Récupère automatiquement vos 5 avis Google les plus récents (note ≥ 4/5, les 3 meilleurs affichés), mis en cache 24h. Nécessite les deux champs ci-dessous.</p>
    <div class="form-row">
      <div class="form-group">
        <label for="google_reviews_api_key">Clé API Google Places</label>
        <input type="text" id="google_reviews_api_key" name="google_reviews_api_key" value="<?= s($settings, 'google_reviews_api_key') ?>" placeholder="AIzaSy…">
      </div>
      <div class="form-group">
        <label for="google_place_id">Place ID (établissement)</label>
        <input type="text" id="google_place_id" name="google_place_id" value="<?= s($settings, 'google_place_id') ?>" placeholder="ChIJ…">
        <small style="color:var(--color-muted)">Trouvez votre Place ID sur <a href="https://developers.google.com/maps/documentation/places/web-service/place-id" target="_blank" rel="noopener">developers.google.com</a>. Si votre compte Google gère plusieurs fiches établissement, veillez à choisir celle de la bonne adresse : cherchez son nom exact dans l'outil, vérifiez l'adresse affichée sur la carte, puis copiez le Place ID correspondant.</small>
      </div>
    </div>
    <div class="form-group">
      <button type="button" id="test-google-reviews-btn" class="btn btn-secondary btn-sm">Tester la connexion</button>
      <div id="test-google-reviews-result" style="margin-top:.75rem;font-size:.875rem;"></div>
    </div>
  </div>

  <!-- Entreprise : données structurées -->
  <div class="card" data-sec="coordonnees">
    <div class="card-title">Entreprise (lue par Google)</div>
    <p class="help-text">Ces informations décrivent l'entreprise aux moteurs de recherche (schema.org), sur toutes les pages. Un champ vide n'est pas publié. Le nom, le logo, le téléphone (Footer), les réseaux sociaux et la note Google sont repris automatiquement.</p>
    <div class="form-row">
      <div class="form-group">
        <label for="business_type">Type d'activité</label>
        <?php $__bt = s($settings, 'business_type', 'LocalBusiness'); ?>
        <select id="business_type" name="business_type">
          <?php foreach (array('LocalBusiness' => 'Entreprise locale (LocalBusiness)', 'ProfessionalService' => 'Service professionnel', 'HomeAndConstructionBusiness' => 'Services pour la maison', 'AutoWash' => 'Nettoyage automobile (AutoWash)') as $__k => $__l): ?>
          <option value="<?= $__k ?>"<?= $__bt === $__k ? ' selected' : '' ?>><?= htmlspecialchars($__l) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="business_email">E-mail public</label>
        <input type="email" id="business_email" name="business_email" value="<?= s($settings, 'business_email') ?>" placeholder="info@keepnew.be">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="business_street">Rue et numéro</label>
        <input type="text" id="business_street" name="business_street" value="<?= s($settings, 'business_street') ?>" placeholder="Rue des Cyclistes Frontières 24">
      </div>
      <div class="form-group">
        <label for="business_postal_code">Code postal</label>
        <input type="text" id="business_postal_code" name="business_postal_code" value="<?= s($settings, 'business_postal_code') ?>" placeholder="4600">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="business_city">Ville</label>
        <input type="text" id="business_city" name="business_city" value="<?= s($settings, 'business_city') ?>" placeholder="Visé">
      </div>
      <div class="form-group">
        <label for="business_region">Province / région</label>
        <input type="text" id="business_region" name="business_region" value="<?= s($settings, 'business_region') ?>" placeholder="Province de Liège">
      </div>
      <div class="form-group">
        <label for="business_country">Pays (code)</label>
        <input type="text" id="business_country" name="business_country" value="<?= s($settings, 'business_country') ?>" placeholder="BE" maxlength="2">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="business_lat">Latitude <small>(optionnel)</small></label>
        <input type="text" id="business_lat" name="business_lat" value="<?= s($settings, 'business_lat') ?>" placeholder="50.7385">
      </div>
      <div class="form-group">
        <label for="business_lng">Longitude <small>(optionnel)</small></label>
        <input type="text" id="business_lng" name="business_lng" value="<?= s($settings, 'business_lng') ?>" placeholder="5.6915">
      </div>
      <div class="form-group">
        <label for="business_price_range">Fourchette de prix</label>
        <input type="text" id="business_price_range" name="business_price_range" value="<?= s($settings, 'business_price_range') ?>" placeholder="€€">
      </div>
    </div>
    <div class="form-group">
      <label for="business_opening_hours">Horaires <small>(format schema.org, séparés par des virgules)</small></label>
      <input type="text" id="business_opening_hours" name="business_opening_hours" value="<?= s($settings, 'business_opening_hours') ?>" placeholder="Mo-Fr 08:00-19:00, Sa 09:00-17:00">
    </div>
    <div class="form-group">
      <label for="business_area_served">Zone desservie <small>(séparée par des virgules)</small></label>
      <input type="text" id="business_area_served" name="business_area_served" value="<?= s($settings, 'business_area_served') ?>" placeholder="Province de Liège, Namur, Bruxelles, Luxembourg">
    </div>
  </div>

  <!-- Footer -->
  <div class="card" data-sec="footer">
    <div class="card-title">Pied de page</div>
    <div class="form-group">
      <label for="footer_tagline">Tagline (sous le logo)</label>
      <textarea id="footer_tagline" name="footer_tagline" rows="2"><?= s($settings, 'footer_tagline') ?></textarea>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="footer_phone">Téléphone affiché</label>
        <input type="text" id="footer_phone" name="footer_phone" value="<?= s($settings, 'footer_phone') ?>" placeholder="+32 (0)4 55 13 84 19">
      </div>
      <div class="form-group">
        <label for="footer_legal_text">Texte légal (bas de footer)</label>
        <input type="text" id="footer_legal_text" name="footer_legal_text" value="<?= s($settings, 'footer_legal_text') ?>" placeholder="Tous droits réservés.">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="footer_company">Société (bas de page)</label>
        <input type="text" id="footer_company" name="footer_company" value="<?= s($settings, 'footer_company', 'Keepnew SRL') ?>">
      </div>
      <div class="form-group">
        <label for="footer_vat">N° d'entreprise (BCE)</label>
        <input type="text" id="footer_vat" name="footer_vat" value="<?= s($settings, 'footer_vat', 'BE 1009.875.116') ?>">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="footer_address">Adresse affichée <small style="font-weight:400;opacity:.6">(vide = adresse des données d'entreprise)</small></label>
        <input type="text" id="footer_address" name="footer_address" value="<?= s($settings, 'footer_address') ?>" placeholder="Atelier : Rue des Cyclistes Frontières 24, 4600 Visé">
      </div>
      <div class="form-group">
        <label for="footer_hours">Horaires <small style="font-weight:400;opacity:.6">(facultatif, une ligne par plage)</small></label>
        <textarea id="footer_hours" name="footer_hours" rows="2" placeholder="Lun–Sam : 8 h – 19 h"><?= s($settings, 'footer_hours') ?></textarea>
      </div>
    </div>
    <div class="form-group">
      <label style="display:flex; align-items:center; gap:.75rem; cursor:pointer; font-weight:600;">
        <input type="hidden" name="footer_show_rating" value="0">
        <input type="checkbox" name="footer_show_rating" value="1" <?= ($settings['footer_show_rating'] ?? '1') === '1' ? 'checked' : '' ?> style="width:1.25rem;height:1.25rem;">
        Afficher la note Google sous le logo
      </label>
    </div>
    <p class="help-text">E-mail, WhatsApp et réseaux sociaux reprennent les champs déjà présents plus haut (un réseau sans lien n'est pas affiché). Les colonnes de liens se gèrent dans <a href="/admin/menus">Menus</a> avec l'emplacement « Footer (colonne) » (une colonne par menu, son nom sert de titre). Les liens de la barre du bas (CGV, confidentialité…) : emplacement « Footer : liens légaux ».</p>
  </div>

  <!-- Barre de réassurance -->
  <div class="card" id="topbar" data-sec="topbar">
    <div class="card-title">Barre de réassurance (au-dessus du menu)</div>
    <p class="help-text">Fine barre bleu nuit en haut de toutes les pages, qui disparaît au défilement. Champs automatiques : <code>{note}</code> et <code>{avis}</code> (note et nombre d'avis Google), <code>{telephone}</code> (téléphone du pied de page). Laissez un texte vide pour masquer une zone.</p>
    <div class="form-group">
      <label style="display:flex; align-items:center; gap:.75rem; cursor:pointer; font-weight:600;">
        <input type="hidden" name="topbar_enabled" value="0">
        <input type="checkbox" name="topbar_enabled" value="1" <?= ($settings['topbar_enabled'] ?? '1') === '1' ? 'checked' : '' ?> style="width:1.25rem;height:1.25rem;">
        Afficher la barre de réassurance
      </label>
    </div>
    <h4 style="margin:1.2rem 0 .6rem">Zone gauche</h4>
    <div class="form-row">
      <div class="form-group" style="flex:2">
        <label for="topbar_left">Texte <small style="font-weight:400;opacity:.6">(plusieurs éléments séparés par « | », **gras**)</small></label>
        <input type="text" id="topbar_left" name="topbar_left" value="<?= s($settings, 'topbar_left', '**{note}/5** · +{avis} avis Google') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_left_icon">Icône <small style="font-weight:400;opacity:.6">(star, check, phone, none ou une icône du site)</small></label>
        <input type="text" list="kn-icon-list" id="topbar_left_icon" name="topbar_left_icon" value="<?= s($settings, 'topbar_left_icon', 'star') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_left_url">Lien <small style="font-weight:400;opacity:.6">(facultatif)</small></label>
        <input type="text" id="topbar_left_url" name="topbar_left_url" value="<?= s($settings, 'topbar_left_url', '') ?>" placeholder="/avis ou tel:…">
      </div>
    </div>
    <h4 style="margin:1.2rem 0 .6rem">Zone centre</h4>
    <div class="form-row">
      <div class="form-group" style="flex:2">
        <label for="topbar_center">Texte <small style="font-weight:400;opacity:.6">(plusieurs éléments séparés par « | », **gras**)</small></label>
        <input type="text" id="topbar_center" name="topbar_center" value="<?= s($settings, 'topbar_center', 'Déplacement offert | Paiement après la prestation') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_center_icon">Icône <small style="font-weight:400;opacity:.6">(star, check, phone, none ou une icône du site)</small></label>
        <input type="text" list="kn-icon-list" id="topbar_center_icon" name="topbar_center_icon" value="<?= s($settings, 'topbar_center_icon', 'check') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_center_url">Lien <small style="font-weight:400;opacity:.6">(facultatif)</small></label>
        <input type="text" id="topbar_center_url" name="topbar_center_url" value="<?= s($settings, 'topbar_center_url', '') ?>" placeholder="/avis ou tel:…">
      </div>
    </div>
    <h4 style="margin:1.2rem 0 .6rem">Zone droite</h4>
    <div class="form-row">
      <div class="form-group" style="flex:2">
        <label for="topbar_right">Texte <small style="font-weight:400;opacity:.6">(plusieurs éléments séparés par « | », **gras**)</small></label>
        <input type="text" id="topbar_right" name="topbar_right" value="<?= s($settings, 'topbar_right', '**{telephone}**') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_right_icon">Icône <small style="font-weight:400;opacity:.6">(star, check, phone, none ou une icône du site)</small></label>
        <input type="text" list="kn-icon-list" id="topbar_right_icon" name="topbar_right_icon" value="<?= s($settings, 'topbar_right_icon', 'phone') ?>">
      </div>
      <div class="form-group">
        <label for="topbar_right_url">Lien <small style="font-weight:400;opacity:.6">(facultatif)</small></label>
        <input type="text" id="topbar_right_url" name="topbar_right_url" value="<?= s($settings, 'topbar_right_url', 'tel:{telephone}') ?>" placeholder="/avis ou tel:…">
      </div>
    </div>
    <hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">
    <div class="form-row">
      <div class="form-group">
        <label for="topbar_mobile">Sur mobile</label>
        <select id="topbar_mobile" name="topbar_mobile">
          <?php $__tm = $settings['topbar_mobile'] ?? 'short'; ?>
          <option value="short" <?= $__tm === 'short' ? 'selected' : '' ?>>Gauche + 1er élément du centre</option>
          <option value="left" <?= $__tm === 'left' ? 'selected' : '' ?>>Zone gauche seulement</option>
          <option value="none" <?= $__tm === 'none' ? 'selected' : '' ?>>Masquer sur mobile</option>
        </select>
      </div>
      <div class="form-group">
        <label for="topbar_note">Note de secours <small style="font-weight:400;opacity:.6">(si Google indisponible)</small></label>
        <input type="text" id="topbar_note" name="topbar_note" value="<?= s($settings, 'topbar_note', '4,9') ?>" style="max-width:120px">
      </div>
      <div class="form-group">
        <label for="topbar_avis">Nombre d'avis de secours</label>
        <input type="text" id="topbar_avis" name="topbar_avis" value="<?= s($settings, 'topbar_avis', '159') ?>" style="max-width:120px">
      </div>
    </div>
  </div>

  <!-- CTA sticky -->
  <div class="card" data-sec="cta">
    <div class="card-title">Bouton « Réserver » flottant</div>
    <p class="help-text">Barre qui apparaît en bas de page après un certain pourcentage de défilement, avec un bouton d'appel et un bouton de réservation. Les champs laissés vides reprennent le téléphone et l'URL de réservation définis ailleurs dans les réglages.</p>

    <div class="form-group">
      <label style="display:flex; align-items:center; gap:.75rem; cursor:pointer; font-weight:600;">
        <input type="hidden" name="sticky_cta_enabled" value="0">
        <input type="checkbox" name="sticky_cta_enabled" value="1" <?= ($settings['sticky_cta_enabled'] ?? '1') === '1' ? 'checked' : '' ?> style="width:1.25rem;height:1.25rem;">
        Afficher le CTA sticky
      </label>
    </div>

    <div class="form-group">
      <label for="sticky_cta_threshold">Apparition après (% de la page défilée)</label>
      <input type="number" id="sticky_cta_threshold" name="sticky_cta_threshold" min="0" max="100" step="5" value="<?= s($settings, 'sticky_cta_threshold', '40') ?>" style="max-width:140px">
    </div>

    <div class="form-group">
      <label for="sticky_cta_mobile_hide">Masquer sur mobile pour ces pages <small style="font-weight:400;opacity:.6">(une adresse par ligne, ex. /tarifs — la barre reste visible sur ordinateur)</small></label>
      <textarea id="sticky_cta_mobile_hide" name="sticky_cta_mobile_hide" rows="4" placeholder="/tarifs"><?= htmlspecialchars(isset($settings['sticky_cta_mobile_hide']) ? (string) $settings['sticky_cta_mobile_hide'] : "/tarifs\n/polissage-voiture-liege\n/nettoyage-terrasse\n/nettoyage-tapis") ?></textarea>
    </div>

    <hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">
    <h4 style="margin:.5rem 0 1rem">Bouton téléphone</h4>
    <div class="form-row">
      <div class="form-group">
        <label for="sticky_cta_phone_label">Libellé <small style="font-weight:400;opacity:.6">(optionnel — sinon le numéro s'affiche seul)</small></label>
        <input type="text" id="sticky_cta_phone_label" name="sticky_cta_phone_label" value="<?= s($settings, 'sticky_cta_phone_label') ?>" placeholder="Nous appeler">
      </div>
      <div class="form-group">
        <label for="sticky_cta_phone_number">Numéro <small style="font-weight:400;opacity:.6">(optionnel — sinon reprend le téléphone du Footer)</small></label>
        <input type="text" id="sticky_cta_phone_number" name="sticky_cta_phone_number" value="<?= s($settings, 'sticky_cta_phone_number') ?>" placeholder="<?= s($settings, 'footer_phone', '+32 (0)4 55 13 84 19') ?>">
      </div>
    </div>
    <div class="form-group">
      <label for="sticky_cta_phone_icon">Icône</label>
      <div class="input-row icon-field">
        <input type="text" list="kn-icon-list" id="sticky_cta_phone_icon" name="sticky_cta_phone_icon" value="<?= s($settings, 'sticky_cta_phone_icon') ?>" placeholder="phone" style="flex:1">
        <button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button>
        <span class="icon-field__preview"></span>
      </div>
    </div>

    <hr style="margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb">
    <h4 style="margin:.5rem 0 1rem">Bouton réservation</h4>
    <div class="form-row">
      <div class="form-group">
        <label for="sticky_cta_book_label">Libellé</label>
        <input type="text" id="sticky_cta_book_label" name="sticky_cta_book_label" value="<?= s($settings, 'sticky_cta_book_label') ?>" placeholder="Réserver un créneau">
      </div>
      <div class="form-group">
        <label for="sticky_cta_book_url">URL <small style="font-weight:400;opacity:.6">(optionnel — sinon reprend l'URL de réservation du bloc Général)</small></label>
        <input type="text" id="sticky_cta_book_url" name="sticky_cta_book_url" value="<?= s($settings, 'sticky_cta_book_url') ?>" placeholder="<?= s($settings, 'booking_url', '#') ?>">
      </div>
    </div>
    <div class="form-group">
      <label for="sticky_cta_book_icon">Icône</label>
      <div class="input-row icon-field">
        <input type="text" list="kn-icon-list" id="sticky_cta_book_icon" name="sticky_cta_book_icon" value="<?= s($settings, 'sticky_cta_book_icon') ?>" placeholder="calendar" style="flex:1">
        <button type="button" class="btn btn-secondary btn-sm icon-pick-btn">Choisir</button>
        <span class="icon-field__preview"></span>
      </div>
    </div>
  </div>

  <!-- Maintenance -->
  <div class="card" data-sec="maintenance">
    <div class="card-title">Maintenance</div>
    <div class="form-group">
      <label>
        <input type="hidden" name="maintenance_mode" value="0">
        <input type="checkbox" name="maintenance_mode" value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>>
        Activer le mode maintenance
      </label>
    </div>
    <div class="form-group">
      <label for="maintenance_message">Message de maintenance</label>
      <textarea id="maintenance_message" name="maintenance_message" rows="3"><?= s($settings, 'maintenance_message', 'Site en maintenance, revenez bientôt.') ?></textarea>
    </div>
  </div>

  <div class="st-savebar"><span class="st-dirty" hidden>Modifications non enregistrées</span><button type="submit" class="btn">Enregistrer</button></div>
</form>

<div class="card" id="app-interne" style="margin-top:1.5rem;" data-sec="appli">
  <div class="card-title">Application interne (app.keepnew.be)</div>
  <p class="help-text" style="margin-top:0">L'application vient chercher toute seule les demandes de nettoyage de tapis du site, puis confirme leur réception. Elle s'identifie avec un jeton secret : générez-le ici et collez-le dans l'application (Administration › Tapis).</p>
  <?php if (!empty($token_once)): ?>
  <div class="form-group">
    <label>Jeton à copier maintenant (il ne sera plus affiché)</label>
    <input type="text" readonly value="<?= htmlspecialchars($token_once) ?>" onclick="this.select()" style="font-family:ui-monospace,Menlo,monospace">
  </div>
  <?php endif; ?>
  <div class="form-group">
    <label>Adresse à indiquer dans l'application</label>
    <input type="text" readonly value="<?= htmlspecialchars($api_url ?? '') ?>" onclick="this.select()" style="font-family:ui-monospace,Menlo,monospace">
  </div>
  <p class="help-text">
    Jeton : <strong><?= !empty($settings['app_api_token_hash']) ? 'configuré' . (!empty($settings['app_api_token_hint']) ? ', se termine par …' . htmlspecialchars($settings['app_api_token_hint']) : '') : 'aucun' ?></strong>
    · Dernier passage de l'application : <strong><?= !empty($settings['app_api_last_call']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($settings['app_api_last_call']))) : 'jamais' ?></strong>
    <?php if ($rug_pending !== null): ?> · Demandes de tapis en attente de transmission : <strong><?= (int) $rug_pending ?></strong><?php endif; ?>
  </p>
  <form method="POST" action="/admin/settings/app-token" style="display:flex;gap:.6rem;flex-wrap:wrap">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
    <button type="submit" class="btn btn-secondary" onclick="return <?= !empty($settings['app_api_token_hash']) ? "confirm('Générer un nouveau jeton ? L\\'ancien cessera de fonctionner : il faudra coller le nouveau dans l\\'application.')" : 'true' ?>"><?= !empty($settings['app_api_token_hash']) ? 'Générer un nouveau jeton' : 'Générer le jeton' ?></button>
    <?php if (!empty($app_refused)): ?><button type="submit" name="unlock" value="1" class="btn btn-primary">Débloquer l'application (<?= (int) $app_refused ?> refus récent<?= $app_refused > 1 ? 's' : '' ?>)</button><?php endif; ?>
    <?php if (!empty($settings['app_api_token_hash'])): ?><button type="submit" name="revoke" value="1" class="btn btn-secondary" onclick="return confirm('Supprimer le jeton ? L\'application ne pourra plus récupérer les demandes.')">Supprimer le jeton</button><?php endif; ?>
  </form>
</div>

<form method="POST" action="/admin/settings/clear-cache" class="card" data-sec="maintenance">
  <div class="card-title">Cache du navigateur</div>
  <p class="help-text" style="margin-top:0">Les visiteurs gardent les photos, vidéos, polices et styles du site sur leur appareil : la page suivante s'affiche plus vite. Quand un fichier change, sa nouvelle version est chargée automatiquement.</p>
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
  <button type="submit" class="btn btn-secondary">Vider le cache</button>
  <span class="help-text" style="margin-left:.75rem;">Utile seulement si un visiteur voit encore un ancien affichage.</span>
</form>
</div>
</div>
<script>
(function () {
  var alias = { booking: 'plateforme', 'app-interne': 'appli' };
  var secs = document.querySelectorAll('.st-main [data-sec]'), links = document.querySelectorAll('[data-sec-link]');
  var input = document.getElementById('st-section'), form = document.getElementById('st-form');
  function show(k) {
    k = alias[k] || k;
    if (!document.querySelector('.st-main [data-sec="' + k + '"]')) k = 'identite';
    secs.forEach(function (el) { el.hidden = el.getAttribute('data-sec') !== k; });
    links.forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-sec-link') === k); });
    input.value = k;
    form.querySelector('.st-savebar').hidden = !form.querySelector('[data-sec="' + k + '"]');
    var on = document.querySelector('.st-nav__a.on'); if (on && on.scrollIntoView && window.innerWidth < 900) on.scrollIntoView({ block: 'nearest', inline: 'center' });
  }
  function fromHash() { var h = location.hash.replace('#', ''); var el = h && document.getElementById(h); show(h); if (el && !el.hasAttribute('data-sec')) el.scrollIntoView(); else window.scrollTo(0, 0); }
  window.addEventListener('hashchange', fromHash); fromHash();
  var dirty = false, flag = form.querySelector('.st-dirty');
  function on() { dirty = true; flag.hidden = false; }
  form.addEventListener('input', on); form.addEventListener('change', on);
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
<script>
document.getElementById('logo-media-btn').addEventListener('click', function() {
  openMediaModal(function(media) {
    document.getElementById('logo_url').value = media.webp_path || media.path;
  });
});
(function () {
  var f = document.getElementById('favicon'), img = document.getElementById('favicon-preview');
  function show() { img.src = f.value.trim() || '/public/assets/favicon/keepnew.svg'; }
  f.addEventListener('change', show);
  document.getElementById('favicon-media-btn').addEventListener('click', function () {
    openMediaModal(function (media) { f.value = media.path; f.dispatchEvent(new Event('input', { bubbles: true })); show(); });
  });
})();
document.getElementById('logo-light-media-btn').addEventListener('click', function() {
  openMediaModal(function(media) {
    document.getElementById('logo_light_url').value = media.webp_path || media.path;
  });
});
document.getElementById('logo-rose-media-btn').addEventListener('click', function() {
  openMediaModal(function(media) {
    document.getElementById('logo_rose_url').value = media.webp_path || media.path;
  });
});

document.getElementById('test-google-reviews-btn').addEventListener('click', function() {
  var btn    = this;
  var result = document.getElementById('test-google-reviews-result');
  var apiKey  = document.getElementById('google_reviews_api_key').value.trim();
  var placeId = document.getElementById('google_place_id').value.trim();

  result.style.color = '';
  result.textContent = 'Test en cours…';
  btn.disabled = true;

  var body = new URLSearchParams();
  body.set('csrf_token', <?= json_encode($csrf_token) ?>);
  body.set('api_key', apiKey);
  body.set('place_id', placeId);

  fetch('/admin/settings/test-google-reviews', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: body.toString(),
  })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      btn.disabled = false;
      if (data.ok) {
        result.style.color = 'var(--color-success, #16a34a)';
        result.textContent = '✓ Connecté à « ' + data.name + ' » — note ' + data.rating + '/5 (' + data.total + ' avis au total), ' + data.review_count + ' avis récupérés par cet appel.';
      } else {
        result.style.color = 'var(--color-danger, #dc2626)';
        result.textContent = '✗ ' + data.message;
      }
    })
    .catch(function() {
      btn.disabled = false;
      result.style.color = 'var(--color-danger, #dc2626)';
      result.textContent = '✗ Erreur réseau pendant le test.';
    });
});
</script>
