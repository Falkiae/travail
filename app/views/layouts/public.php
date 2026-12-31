<?php
// Modèle « Réservation (plein écran) » : ni menu, ni pied de page, ni bouton collant.
$__bare = isset($template) && $template === 'reservation';
// ID GTM nettoyé (espaces, minuscules) ; un ID mal formé n'est pas chargé
$gtm_id = isset($gtm_id) ? strtoupper(preg_replace('/\s+/', '', (string) $gtm_id)) : '';
if (!preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm_id)) $gtm_id = '';
?>
<?php
require_once APP_PATH . '/views/blocks/_block_helpers.php';
// Page de devis (bloc Contact réglé ainsi) : le menu et la barre collante mènent à son formulaire
$__quote = knQuotePage(isset($blocks) ? $blocks : null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Consent Mode v2 — défaut refusé (DOIT être avant tout autre script) -->
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    // Choix cookies : { s: 'granted' | 'denied' | 'custom', c: { a: mesure, p: publicité, e: contenus externes },
    // t: horodatage, id: identifiant aléatoire (preuve du choix) }, redemandé après 6 mois.
    window.knConsentData = function () {
      try {
        var v = localStorage.getItem('kn_consent');
        if (!v) return null;
        var o = (v === 'granted' || v === 'denied') ? { s: v, t: Date.now() } : JSON.parse(v); // ancien format
        if (!o || (o.s !== 'granted' && o.s !== 'denied' && o.s !== 'custom') || !o.t || Date.now() - o.t > 182 * 864e5) {
          localStorage.removeItem('kn_consent');
          return null;
        }
        if (!o.c) { var g = o.s === 'granted'; o.c = { a: g, p: g, e: g }; }
        return o;
      } catch (e) { return null; }
    };
    window.knConsent = function () { var o = window.knConsentData(); return o ? o.s : null; };
    window.knConsentCat = function (k) { var o = window.knConsentData(); return !!(o && o.c[k]); };
    window.knSetConsent = function (c) {
      if (typeof c === 'string') { var g = c === 'granted'; c = { a: g, p: g, e: g }; }
      c = { a: !!c.a, p: !!c.p, e: !!c.e };
      var old = window.knConsentData(), id = old && /^[a-f0-9]{32}$/.test(old.id || '') ? old.id : '';
      if (!id) {
        var b = new Uint8Array(16); (window.crypto || window.msCrypto).getRandomValues(b);
        for (var i = 0; i < 16; i++) id += ('0' + b[i].toString(16)).slice(-2);
      }
      var o = { s: c.a && c.p && c.e ? 'granted' : (!c.a && !c.p && !c.e ? 'denied' : 'custom'), c: c, t: Date.now(), id: id };
      try { localStorage.setItem('kn_consent', JSON.stringify(o)); } catch (e) {}
      return o;
    };
    (function(){
      var o = window.knConsentData(), c = o ? o.c : { a: false, p: false, e: false };
      var st = function (b) { return b ? 'granted' : 'denied'; };
      gtag('consent', 'default', {
        'ad_storage':            st(c.p),
        'analytics_storage':     st(c.a),
        'ad_user_data':          st(c.p),
        'ad_personalization':    st(c.p),
        'personalization_storage': st(c.e),
        'functionality_storage': 'granted',
        'security_storage':      'granted',
        'wait_for_update':       500
      });
      gtag('set', 'ads_data_redaction', !c.p);
      gtag('set', 'url_passthrough', true);
    })();
    </script>

    <?php include __DIR__ . '/_visite.php'; ?>

    <?php if (isset($gtm_id) && $gtm_id): ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','<?php echo htmlspecialchars($gtm_id); ?>');</script>
    <!-- End Google Tag Manager -->
    <?php endif; ?>

    <?php
    // Titre : entités décodées (pas de « &amp;amp; ») et « — Keepnew » ajouté seulement s'il n'y est pas déjà
    $__pageTitle = isset($meta_title) && $meta_title ? $meta_title : (isset($title) && $title ? $title : '');
    $__pageTitle = trim(html_entity_decode((string) $__pageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $__docTitle  = $__pageTitle === '' ? 'Keepnew — Nettoyage à domicile'
        : (stripos($__pageTitle, 'keepnew') === false ? $__pageTitle . ' — Keepnew' : $__pageTitle);
    ?>
    <title><?php echo htmlspecialchars($__docTitle); ?></title>

    <?php if (isset($meta_description) && $meta_description): ?>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <?php else: ?>
    <meta name="description" content="Keepnew — Service de nettoyage professionnel à domicile : canapés, matelas, voitures, terrasses. Zone Liège, Namur, Bruxelles, Luxembourg. Atelier à Visé.">
    <?php endif; ?>

    <?php if ((isset($noindex_all) && $noindex_all) || \App\Core\SiteAddress::isTestSite($_SERVER)): ?>
    <meta name="robots" content="noindex,nofollow">
    <?php elseif (isset($robots_global) && $robots_global && $robots_global !== 'index,follow'): ?>
    <meta name="robots" content="<?php echo htmlspecialchars($robots_global); ?>">
    <?php elseif (isset($robots) && is_string($robots) && $robots !== '' && $robots !== 'index,follow'): /* case « visible sur Google » de la page */ ?>
    <meta name="robots" content="<?php echo htmlspecialchars($robots); ?>">
    <?php endif; ?>

    <?php
    // Auto-référencée si aucune canonical_url explicite n'est fournie par le contrôleur
    // (canonical_url est le nom utilisé par PageController/FrontController ; canonical
    // est conservé en repli au cas où un bloc ou template plus ancien l'utiliserait encore).
    $__canonical = isset($canonical_url) && $canonical_url ? $canonical_url : (isset($canonical) && $canonical ? $canonical : '');
    if ($__canonical === '' && isset($_SERVER['REQUEST_URI'])) {
        $__https  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $__host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'keepnew.be';
        $__canonical = ($__https ? 'https' : 'http') . '://' . $__host . '/' . trim((string) strtok($_SERVER['REQUEST_URI'], '?'), '/');
    }
    ?>
    <?php if ($__canonical !== ''): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($__canonical); ?>">
    <?php endif; ?>

    <?php if (isset($og_image) && $og_image): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($og_image); ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?php echo isset($og_type) && $og_type ? htmlspecialchars($og_type) : 'website'; ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($__pageTitle !== '' ? $__pageTitle : 'Keepnew — Nettoyage à domicile'); ?>">
    <?php if ($__canonical !== ''): ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($__canonical); ?>">
    <?php endif; ?>
    <?php if (isset($meta_description) && $meta_description): ?>
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="<?php echo isset($og_image) && $og_image ? 'summary_large_image' : 'summary'; ?>">

    <?php if (!empty($article_published_time)): ?>
    <meta property="article:published_time" content="<?php echo htmlspecialchars($article_published_time); ?>">
    <?php endif; ?>
    <?php if (!empty($article_modified_time)): ?>
    <meta property="article:modified_time" content="<?php echo htmlspecialchars($article_modified_time); ?>">
    <?php endif; ?>
    <?php if (!empty($article_section)): ?>
    <meta property="article:section" content="<?php echo htmlspecialchars($article_section); ?>">
    <?php endif; ?>

    <?php if (!empty($structured_data)): ?>
    <?php foreach ((array) $structured_data as $__ld): ?>
    <script type="application/ld+json"><?php echo json_encode($__ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php $__ico = knSiteIcon(); ?>
    <?php if ($__ico['fallback'] !== ''): ?><link rel="icon" href="<?php echo $__ico['fallback']; ?>" sizes="48x48">
    <?php endif; ?><link rel="icon" href="<?php echo htmlspecialchars($__ico['icon']); ?>"<?php echo $__ico['type'] !== '' ? ' type="' . $__ico['type'] . '" sizes="any"' : ''; ?>>
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($__ico['touch']); ?>">

    <!-- Polices du site : les deux principales sont demandées d'emblée -->
    <link rel="preload" href="/public/assets/fonts/playfair.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/public/assets/fonts/jost.woff2" as="font" type="font/woff2" crossorigin>

    <?php
    $__cssMtimeT = @filemtime(ROOT_PATH . '/public/assets/css/tokens.css');
    $__cssMtimeP = @filemtime(ROOT_PATH . '/public/assets/css/public.css');
    $__jsMtime   = @filemtime(ROOT_PATH . '/public/assets/js/public.js');
    $__cvBase    = isset($cache_version) && $cache_version ? $cache_version : '';
    $__cvT = '?v=' . htmlspecialchars((string)($__cvBase . ($__cssMtimeT ?: '')));
    $__cvP = '?v=' . htmlspecialchars((string)($__cvBase . ($__cssMtimeP ?: '')));
    $__cv  = $__cvP;
    ?>
    <link rel="stylesheet" href="/public/assets/css/fonts.css?v=<?php echo @filemtime(ROOT_PATH . '/public/assets/css/fonts.css') ?: 1; ?>">
    <link rel="stylesheet" href="/public/assets/css/tokens.css<?php echo $__cvT; ?>">
    <link rel="stylesheet" href="/public/assets/css/public.css<?php echo $__cvP; ?>">
    <?php if (isset($block_styles) && $block_styles): ?>
    <style id="kn-block-styles"><?php echo $block_styles; ?></style>
    <?php endif; ?>

    <?php if (!empty($head_custom_code)) echo $head_custom_code, "\n"; ?>
</head>
<body<?php echo $__bare ? ' class="kn-body--booking"' : ''; ?>>

<?php if (isset($gtm_id) && $gtm_id): ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo htmlspecialchars($gtm_id); ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
<?php endif; ?>
<?php if (!empty($body_custom_code)) echo $body_custom_code, "\n"; ?>

<?php if (!$__bare): ?>
<!-- ── Navigation ──────────────────────────────────────────── -->
<?php
// Trois variantes de logo possibles ; la version rose n'entre en jeu
// que si elle est réellement configurée, sinon on garde le comportement
// existant (logo sombre) sur un hero rose.
$__logoAlt   = htmlspecialchars(!empty($logo_alt) ? $logo_alt : (!empty($site_name) ? $site_name : 'Keepnew')); // jamais vide : c'est le nom du lien vers l'accueil
$__logoDark  = !empty($logo_url)       ? htmlspecialchars($logo_url)       : '';
$__logoLight = !empty($logo_light_url) ? htmlspecialchars($logo_light_url) : $__logoDark;
$__logoRose  = !empty($logo_rose_url)  ? htmlspecialchars($logo_rose_url)  : $__logoDark;
$__hasRoseLogo = ($__logoRose !== $__logoDark);

$__navClass = 'kn-nav';
if (!empty($blocks) && is_array($blocks)) {
    $__firstBlock = $blocks[0];
    if (isset($__firstBlock['type']) && $__firstBlock['type'] === 'hero') {
        $__navClass .= ' kn-nav--transparent';
        $__heroBg = isset($__firstBlock['bg']) ? $__firstBlock['bg'] : 'cream';
        $__heroVideoBg = (isset($__firstBlock['visual_type']) && $__firstBlock['visual_type'] === 'video_bg');
        if ($__heroBg === 'blue' || $__heroBg === 'night' || $__heroVideoBg) {
            $__navClass .= ' kn-nav--light';
        } elseif ($__heroBg === 'rose' && $__hasRoseLogo) {
            // Uniquement si un logo rose distinct est configuré : sinon on
            // reste dans l'état par défaut, qui affiche déjà le logo sombre.
            $__navClass .= ' kn-nav--rose';
        }
    }
}
?>
<?php
// ── Barre de réassurance (Réglages › Barre de réassurance) ──
$__tb = isset($topbar) && is_array($topbar) ? $topbar : array('enabled' => false);
$__tbOn = !empty($__tb['enabled']);
$__tbIcons = array(
  'star'  => '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.5 1.1 6.3L12 17.3l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/></svg>',
  'check' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
  'phone' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>',
);
$__tbIcon = function ($name) use ($__tbIcons) {
  $name = trim((string) $name);
  if ($name === '' || $name === 'none') return '';
  return '<span class="kn-topbar__ico">' . (isset($__tbIcons[$name]) ? $__tbIcons[$name] : knIcon($name, array('size' => 15))) . '</span>';
};
$__tbText = function ($t) { return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', htmlspecialchars((string) $t)); };
?>
<?php if ($__tbOn): ?>
<div class="kn-topbar kn-topbar--m-<?php echo htmlspecialchars($__tb['mobile']); ?>" role="complementary" aria-label="Informations">
  <div class="container kn-topbar__inner">
    <?php foreach (array('left', 'center', 'right') as $__z): $__zd = $__tb['zones'][$__z]; if (!$__zd['items']) continue; ?>
    <div class="kn-topbar__zone kn-topbar__zone--<?php echo $__z; ?>">
      <?php foreach ($__zd['items'] as $__i => $__it): ?>
        <?php $__inner = $__tbIcon($__zd['icon']) . '<span>' . $__tbText($__it) . '</span>'; ?>
        <?php if ($__zd['url'] !== ''): ?>
        <a class="kn-topbar__item<?php echo $__i > 0 ? ' kn-topbar__item--more' : ''; ?>" href="<?php echo htmlspecialchars($__zd['url']); ?>"<?php echo preg_match('#^https?://#', $__zd['url']) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo $__inner; ?></a>
        <?php else: ?>
        <span class="kn-topbar__item<?php echo $__i > 0 ? ' kn-topbar__item--more' : ''; ?>"><?php echo $__inner; ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<nav class="<?php echo $__navClass . ($__tbOn ? ' kn-nav--with-topbar' : ''); ?>" aria-label="Navigation principale">
  <div class="container">
    <div class="kn-nav__inner">
      <a class="kn-nav__logo" href="/">
        <?php if ($__logoDark !== ''): ?>
          <img src="<?php echo $__logoDark; ?>" alt="<?php echo $__logoAlt; ?>" class="kn-nav__logo-img kn-nav__logo-img--dark">
          <?php if ($__logoLight !== $__logoDark): ?>
          <img src="<?php echo $__logoLight; ?>" alt="<?php echo $__logoAlt; ?>" class="kn-nav__logo-img kn-nav__logo-img--light">
          <?php endif; ?>
          <?php if ($__hasRoseLogo): ?>
          <img src="<?php echo $__logoRose; ?>" alt="<?php echo $__logoAlt; ?>" class="kn-nav__logo-img kn-nav__logo-img--rose">
          <?php endif; ?>
        <?php else: ?>
          <?php echo htmlspecialchars(isset($site_name) ? $site_name : 'Keepnew'); ?>
        <?php endif; ?>
      </a>
      <ul class="kn-nav__menu" role="list">
        <?php if (!empty($nav_items)): ?>
          <?php foreach ($nav_items as $item): ?>
            <?php
              $has_children = !empty($item['children']);
              $has_rich = false;
              $__curP = strtolower(rtrim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH), '/'));
              $__isOn = function ($u) use ($__curP) { $u = strtolower(rtrim((string) parse_url((string) $u, PHP_URL_PATH), '/')); return $u !== '' && $u === $__curP; };
              $is_active = $__isOn(isset($item['url']) ? $item['url'] : '');
              if ($has_children) {
                foreach ($item['children'] as $child) {
                  if (!empty($child['icon']) || !empty($child['desc'])) $has_rich = true;
                  if ($__isOn(isset($child['url']) ? $child['url'] : '')) $is_active = true;
                }
              }
              $has_cols = false;
              if ($has_children) {
                foreach ($item['children'] as $child) {
                  if (!empty($child['col'])) { $has_cols = true; break; }
                }
              }
              $is_cta = !empty($item['cta']);
            ?>
            <?php if ($is_cta): ?>
              <?php if ($__quote): ?>
              <li class="kn-nav__pill-li"><a href="<?php echo htmlspecialchars($__quote['url']); ?>" class="kn-btn kn-rdv kn-rdv--devis kn-nav__pill"><?php echo knDevisIco(16); ?><?php echo htmlspecialchars($__quote['nav']); ?></a></li>
              <?php else: ?>
              <li class="kn-nav__pill-li"><a href="<?php echo htmlspecialchars(isset($item['url']) && $item['url'] !== '' ? $item['url'] : (isset($booking_url) ? $booking_url : '#')); ?>" class="kn-btn kn-rdv kn-nav__pill" target="<?php echo htmlspecialchars(isset($item['target']) ? $item['target'] : '_self'); ?>"><?php echo knRdvIco(16); ?><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endif; ?>
            <?php elseif ($has_children && $has_rich): ?>
              <!-- PANNEAU SERVICES (sous-items avec icône / description) -->
              <li class="kn-nav__has-drop kn-nav__has-svc">
                <a href="<?php echo htmlspecialchars(isset($item['url']) && $item['url'] !== '' ? $item['url'] : '#'); ?>" class="kn-nav__parent<?php echo $is_active ? ' is-active' : ''; ?>" aria-haspopup="true"><?php echo htmlspecialchars($item['label']); ?> <span class="kn-nav__arrow">&#9662;</span></a>
                <div class="kn-svc">
                  <div class="kn-svc__grid">
                  <?php foreach ($item['children'] as $ci): ?>
                    <a href="<?php echo htmlspecialchars(isset($ci['url']) ? $ci['url'] : '#'); ?>" class="kn-svc__link<?php echo $__isOn(isset($ci['url']) ? $ci['url'] : '') ? ' is-active' : ''; ?>" target="<?php echo htmlspecialchars(isset($ci['target']) ? $ci['target'] : '_self'); ?>">
                      <span class="kn-svc__ico"><?php echo knIcon(!empty($ci['icon']) ? $ci['icon'] : 'sparkles', array('size' => 26, 'fallback' => 'sparkle')); ?></span>
                      <span class="kn-svc__txt"><b><?php echo htmlspecialchars($ci['label']); ?><?php if (!empty($ci['badge'])): ?> <span class="kn-mega__badge"><?php echo htmlspecialchars($ci['badge']); ?></span><?php endif; ?></b><?php if (!empty($ci['desc'])): ?><small><?php echo htmlspecialchars($ci['desc']); ?></small><?php endif; ?></span>
                    </a>
                  <?php endforeach; ?>
                  </div>
                  <?php if (!empty($item['panel_link_label']) && !empty($item['panel_link_url'])): ?>
                  <a class="kn-svc__all" href="<?php echo htmlspecialchars($item['panel_link_url']); ?>"><span><?php echo htmlspecialchars($item['panel_link_label']); ?></span><span aria-hidden="true">&#8594;</span></a>
                  <?php endif; ?>
                </div>
              </li>
            <?php elseif ($has_children && $has_cols): ?>
              <!-- MEGA MENU -->
              <li class="kn-nav__has-mega">
                <a href="<?php echo htmlspecialchars(isset($item['url']) ? $item['url'] : '#'); ?>" class="kn-nav__parent"><?php echo htmlspecialchars($item['label']); ?> <span class="kn-nav__arrow">&#9662;</span></a>
                <div class="kn-mega">
                  <div class="container">
                    <div class="kn-mega__grid">
                      <?php
                        $cols = array();
                        foreach ($item['children'] as $child) {
                          $c = (int)(isset($child['col']) ? $child['col'] : 1);
                          $cols[$c][] = $child;
                        }
                        ksort($cols);
                        foreach ($cols as $col_items):
                      ?>
                      <div class="kn-mega__col">
                        <?php foreach ($col_items as $ci): ?>
                        <a href="<?php echo htmlspecialchars(isset($ci['url']) ? $ci['url'] : '#'); ?>" class="kn-mega__link" target="<?php echo htmlspecialchars(isset($ci['target']) ? $ci['target'] : '_self'); ?>">
                          <?php echo htmlspecialchars($ci['label']); ?>
                          <?php if (!empty($ci['badge'])): ?>
                          <span class="kn-mega__badge"><?php echo htmlspecialchars($ci['badge']); ?></span>
                          <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                      </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </li>
            <?php elseif ($has_children): ?>
              <!-- DROPDOWN -->
              <li class="kn-nav__has-drop">
                <a href="<?php echo htmlspecialchars(isset($item['url']) ? $item['url'] : '#'); ?>" class="kn-nav__parent"><?php echo htmlspecialchars($item['label']); ?> <span class="kn-nav__arrow">&#9662;</span></a>
                <ul class="kn-dropdown">
                  <?php foreach ($item['children'] as $ci): ?>
                  <li>
                    <a href="<?php echo htmlspecialchars(isset($ci['url']) ? $ci['url'] : '#'); ?>" target="<?php echo htmlspecialchars(isset($ci['target']) ? $ci['target'] : '_self'); ?>">
                      <?php echo htmlspecialchars($ci['label']); ?>
                      <?php if (!empty($ci['badge'])): ?>
                      <span class="kn-mega__badge"><?php echo htmlspecialchars($ci['badge']); ?></span>
                      <?php endif; ?>
                    </a>
                  </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php else: ?>
              <li><a href="<?php echo htmlspecialchars(isset($item['url']) ? $item['url'] : '#'); ?>"<?php echo $is_active ? ' class="is-active" aria-current="page"' : ''; ?> target="<?php echo htmlspecialchars(isset($item['target']) ? $item['target'] : '_self'); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <li><a href="/services">Services</a></li>
          <li><a href="/zones">Zones</a></li>
          <li><a href="/atelier">Atelier</a></li>
          <li><a href="/blog">Blog</a></li>
          <li><a href="/contact">Contact</a></li>
        <?php endif; ?>
      </ul>
      <a href="<?php echo htmlspecialchars(isset($booking_url) ? $booking_url : '#'); ?>" class="kn-btn kn-nav__cta kn-rdv" style="display:none;"><?php echo knRdvIco(16); ?>Prendre RDV</a>
      <button class="kn-nav__toggle" aria-label="Menu" aria-expanded="false" aria-controls="mobile-nav">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
  <!-- mega menu overlay -->
  <div class="kn-mega-overlay"></div>
</nav>
<?php if ($__tbOn): ?>
<script>
(function () {
  var tb = document.querySelector('.kn-topbar'), root = document.documentElement;
  if (!tb) return;
  var last = -1, queued = false;
  function upd() {
    queued = false;
    // scrollY peut être négatif pendant le rebond iOS : on le borne pour que le menu ne saute pas
    var y = Math.max(0, window.scrollY || 0), v = Math.max(0, tb.offsetHeight - y);
    if (v !== last) { last = v; root.style.setProperty('--kn-nav-top', v + 'px'); }
  }
  function req() { if (!queued) { queued = true; window.requestAnimationFrame(upd); } }
  window.addEventListener('scroll', req, { passive: true }); window.addEventListener('resize', req); upd();
})();
</script>
<?php endif; ?>
<!-- mobile nav: flat list of all links -->
<div id="mobile-nav" class="kn-nav__mobile" role="navigation">
  <?php if (!empty($nav_items)): ?>
    <?php foreach ($nav_items as $item):
      if (!empty($item['cta'])) continue; // le bouton RDV est affiché en bas du menu
      $__mRich = false;
      foreach (isset($item['children']) && is_array($item['children']) ? $item['children'] : array() as $ci) { if (!empty($ci['icon']) || !empty($ci['desc'])) { $__mRich = true; break; } }
    ?>
      <?php if ($__mRich): ?>
      <p class="kn-mnav__title"><?php echo htmlspecialchars($item['label']); ?></p>
      <div class="kn-mnav__tiles">
        <?php foreach ($item['children'] as $ci): ?>
        <a class="kn-mnav__tile" href="<?php echo htmlspecialchars(isset($ci['url']) ? $ci['url'] : '#'); ?>">
          <span class="kn-mnav__ico"><?php echo knIcon(!empty($ci['icon']) ? $ci['icon'] : 'sparkles', array('size' => 26, 'fallback' => 'sparkle')); ?></span>
          <b><?php echo htmlspecialchars($ci['label']); ?></b>
          <?php if (!empty($ci['desc'])): ?><small><?php echo htmlspecialchars($ci['desc']); ?></small><?php endif; ?>
        </a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <a href="<?php echo htmlspecialchars(isset($item['url']) ? $item['url'] : '#'); ?>"><?php echo htmlspecialchars($item['label']); ?></a>
      <?php if (!empty($item['children'])): ?>
        <?php foreach ($item['children'] as $ci): ?>
          <a href="<?php echo htmlspecialchars(isset($ci['url']) ? $ci['url'] : '#'); ?>" style="padding-left:1.5rem; font-size:.875rem; opacity:.8;"><?php echo htmlspecialchars($ci['label']); ?></a>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php else: ?>
    <a href="/services">Services</a>
    <a href="/zones">Zones</a>
    <a href="/atelier">Atelier</a>
    <a href="/blog">Blog</a>
    <a href="/contact">Contact</a>
  <?php endif; ?>
  <?php if ($__quote): ?>
  <a href="<?php echo htmlspecialchars($__quote['url']); ?>" class="kn-btn kn-nav__mobile-cta kn-rdv kn-rdv--devis"><?php echo knDevisIco(18); ?><?php echo htmlspecialchars($__quote['sticky']); ?></a>
  <?php else: ?>
  <a href="<?php echo htmlspecialchars(isset($booking_url) ? $booking_url : '#'); ?>" class="kn-btn kn-nav__mobile-cta kn-rdv"><?php echo knRdvIco(18); ?>Prendre RDV en 2 min</a>
  <?php endif; ?>
  <?php $__mPhone = isset($footer_phone) && $footer_phone ? $footer_phone : ''; if ($__mPhone !== ''): ?>
  <a class="kn-mnav__phone" href="tel:<?php echo htmlspecialchars(preg_replace('/[^+0-9]/', '', $__mPhone)); ?>"><?php echo knIcon('phone', array('size' => 18)); ?><?php echo htmlspecialchars($__mPhone); ?></a>
  <?php endif; ?>
</div>

<?php endif; /* !$__bare : navigation */ ?>

<!-- ── Flash Messages ───────────────────────────────────────── -->
<?php if (isset($_SESSION['flash']) && $_SESSION['flash']): ?>
    <?php foreach ($_SESSION['flash'] as $flash_type => $flash_msg): ?>
    <div class="kn-flash kn-flash--<?php echo htmlspecialchars($flash_type); ?>" role="alert">
        <?php echo htmlspecialchars($flash_msg); ?>
    </div>
    <?php endforeach; ?>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- ── Page Content ─────────────────────────────────────────── -->
<?php $this->content(); ?>

<?php if (!$__bare): ?>
<!-- ── Footer ───────────────────────────────────────────────── -->
<?php
$__fs            = knSettings();
$__fg            = function ($k, $d = '') use ($__fs) { return isset($__fs[$k]) && trim($__fs[$k]) !== '' ? trim($__fs[$k]) : $d; };
$__footerMenus   = isset($footer_menus) && is_array($footer_menus) ? $footer_menus : [];
$__footerTag     = isset($footer_tagline) && $footer_tagline ? $footer_tagline : 'Nettoyage professionnel à domicile et en atelier : canapés, matelas, véhicules, tapis et terrasses. Liège, Namur, Luxembourg et Bruxelles.';
$__footerPhone   = isset($footer_phone) && $footer_phone ? $footer_phone : '+32 (0)4 55 13 84 19';
$__footerLegalTx = isset($footer_legal_text) && $footer_legal_text ? $footer_legal_text : 'Tous droits réservés.';
$__siteName      = isset($site_name) && $site_name ? $site_name : 'Keepnew';
$__fEmail        = $__fg('business_email', 'info@keepnew.be');
$__fWa           = preg_replace('/[^0-9]/', '', $__fg('whatsapp_number'));
$__fAddr         = $__fg('footer_address', trim($__fg('business_street') . ($__fg('business_street') !== '' ? ', ' : '') . trim($__fg('business_postal_code') . ' ' . $__fg('business_city'))));
$__fHours        = $__fg('footer_hours');
$__fCompany      = $__fg('footer_company', 'Keepnew SRL');
$__fVat          = $__fg('footer_vat', 'BE 1009.875.116');
$__fLogo         = isset($logo_light_url) && $logo_light_url ? $logo_light_url : '';
$__fRev          = knReviewStats(isset($reviews) ? $reviews : null);
if ($__fRev['note'] === null) { $__fRev['note'] = '4,9'; } if (!$__fRev['avis']) { $__fRev['avis'] = 159; }
$__fShowRate     = $__fg('footer_show_rating', '1') === '1' && $__fRev['note'] !== null;
$__fSocial       = array();
foreach (array('facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'twitter' => 'X') as $__sk => $__sl) { $__u = $__fg('social_' . $__sk); if ($__u !== '') $__fSocial[$__sk] = array($__sl, $__u); }
$__fSocIco = array(
  'facebook'  => '<path d="M14 8.5h2.5V5.2H14c-2.3 0-3.8 1.6-3.8 3.9v1.8H8v3.3h2.2V21h3.3v-6.8h2.6l.5-3.3h-3.1V9.4c0-.5.3-.9.5-.9z" fill="currentColor"/>',
  'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.8" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor"/>',
  'linkedin'  => '<path d="M5 9h3v10H5zM6.5 4.3a1.7 1.7 0 1 1 0 3.4 1.7 1.7 0 0 1 0-3.4zM10.3 9h2.9v1.4c.4-.8 1.4-1.6 2.9-1.6 3.1 0 3.6 2 3.6 4.6V19h-3v-4.9c0-1.2 0-2.6-1.6-2.6s-1.8 1.2-1.8 2.5v5h-3z" fill="currentColor"/>',
  'twitter'   => '<path d="M4 4h4.3l4 5.6L17 4h2.8l-6.3 7.3L20 20h-4.3l-4.3-6-5.2 6H3.4l6.8-7.8z" fill="currentColor"/>',
);
$__fLegal = knMenus('footer_legal', isset($lang) ? $lang : 'fr');
$__fLegalItems = $__fLegal ? $__fLegal[0]['items'] : array(array('label' => 'Conditions générales', 'url' => '/conditions-generales'), array('label' => 'Confidentialité & cookies', 'url' => '/politique-confidentialite'));
?>
<footer class="kn-footer" aria-label="Pied de page" style="--kn-fcols:<?php echo max(1, count($__footerMenus)); ?>">
    <div class="container">
        <div class="kn-footer__grid">
            <div class="kn-footer__brand">
                <a class="kn-footer__logo" href="/"><?php if ($__fLogo !== ''): ?><img src="<?php echo htmlspecialchars($__fLogo); ?>" alt="<?php echo htmlspecialchars($__siteName); ?>" loading="lazy"><?php else: echo htmlspecialchars($__siteName); endif; ?></a>
                <p class="kn-footer__tagline"><?php echo htmlspecialchars($__footerTag); ?></p>
                <?php if ($__fShowRate): ?>
                <p class="kn-footer__rating"><span aria-hidden="true">★</span> <b><?php echo $__fRev['note']; ?>/5</b><?php if ($__fRev['avis']): ?> · <?php echo (int) $__fRev['avis']; ?> avis Google<?php endif; ?></p>
                <?php endif; ?>
                <?php if ($__fSocial): ?>
                <div class="kn-footer__social">
                    <?php foreach ($__fSocial as $__sk => $__sv): ?>
                    <a href="<?php echo htmlspecialchars($__sv[1]); ?>" target="_blank" rel="noopener" aria-label="<?php echo htmlspecialchars($__sv[0]); ?>"><svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true"><?php echo $__fSocIco[$__sk]; ?></svg></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php foreach ($__footerMenus as $menu): ?>
            <div>
                <p class="kn-footer__heading"><?php echo htmlspecialchars($menu['name']); ?></p>
                <nav class="kn-footer__links" aria-label="<?php echo htmlspecialchars($menu['name']); ?>">
                    <?php foreach ($menu['items'] as $item): ?>
                    <a href="<?php echo htmlspecialchars(isset($item['url']) ? $item['url'] : '#'); ?>"<?php echo isset($item['target']) && $item['target'] === '_blank' ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo htmlspecialchars(isset($item['label']) ? $item['label'] : ''); ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <?php endforeach; ?>

            <div>
                <p class="kn-footer__heading">Contact</p>
                <ul class="kn-footer__contact">
                    <li><?php echo knIcon('phone', array('size' => 17)); ?><a class="kn-footer__phone" href="tel:<?php echo htmlspecialchars(preg_replace('/[^+0-9]/', '', $__footerPhone)); ?>"><?php echo htmlspecialchars($__footerPhone); ?></a></li>
                    <?php if ($__fEmail !== ''): ?><li><?php echo knIcon('mail', array('size' => 17)); ?><a href="mailto:<?php echo htmlspecialchars($__fEmail); ?>"><?php echo htmlspecialchars($__fEmail); ?></a></li><?php endif; ?>
                    <?php if ($__fWa !== ''): ?><li><svg class="kn-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.6c0 3.1 3.3 6.4 6.4 6.4l1.1-1.6-1.9-1-1 .9a5 5 0 0 1-2.9-2.9l.9-1-1-1.9z"/></svg><a href="https://wa.me/<?php echo htmlspecialchars($__fWa); ?>" target="_blank" rel="noopener">WhatsApp</a></li><?php endif; ?>
                    <?php if ($__fAddr !== ''): ?><li><?php echo knIcon('pin', array('size' => 17)); ?><span><?php echo htmlspecialchars($__fAddr); ?></span></li><?php endif; ?>
                    <?php if ($__fHours !== ''): ?><li><?php echo knIcon('clock', array('size' => 17)); ?><span><?php echo nl2br(htmlspecialchars($__fHours)); ?></span></li><?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="kn-footer__bottom">
            <span>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($__fCompany); ?><?php if ($__fVat !== ''): ?> · BCE <?php echo htmlspecialchars($__fVat); ?><?php endif; ?> · <?php echo htmlspecialchars($__footerLegalTx); ?></span>
            <?php if ($__fLegalItems || !empty($cookie_banner_enabled)): ?>
            <nav class="kn-footer__legal" aria-label="Informations légales">
                <?php foreach ($__fLegalItems as $__li): ?>
                <a href="<?php echo htmlspecialchars(isset($__li['url']) ? $__li['url'] : '#'); ?>"><?php echo htmlspecialchars(isset($__li['label']) ? $__li['label'] : ''); ?></a>
                <?php endforeach; ?>
                <?php if (!empty($cookie_banner_enabled)): ?>
                <button type="button" class="kn-footer__cookies" data-kn-cookie-open>Gérer les cookies</button>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</footer>
<?php endif; /* !$__bare : pied de page */ ?>

<?php if (!empty($cookie_banner_enabled)):
    $__ckIco = function ($n) {
        $p = array(
            'cookie' => '<path d="M12 3a9 9 0 1 0 9 9 3 3 0 0 1-3.5-3A3 3 0 0 1 14 5.5 3 3 0 0 1 12 3Z"/><circle cx="8.5" cy="10.5" r="1"/><circle cx="14.5" cy="15" r="1"/><circle cx="9.5" cy="15.5" r=".8"/>',
            'shield' => '<path d="M12 3 5 6v5c0 4.5 3 8.3 7 10 4-1.7 7-5.5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
            'chart'  => '<path d="M4 20h16"/><path d="M7 16v-4M12 16V8M17 16v-6"/>',
            'target' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r=".8"/>',
            'map'    => '<path d="m9 4-5 2v14l5-2 6 2 5-2V4l-5 2-6-2Z"/><path d="M9 4v14M15 6v14"/>',
            'x'      => '<path d="M6 6l12 12M18 6 6 18"/>',
        );
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[$n] . '</svg>';
    };
    $__ckCats = array(
        array('n', 'shield', 'Nécessaires', 'Font fonctionner le site, la réservation en ligne et retiennent votre choix de cookies.', 'Keepnew'),
        array('a', 'chart', "Mesure d'audience", 'Comptent les visites et les pages vues pour améliorer le site. Données agrégées.', 'Google Analytics'),
        array('p', 'target', 'Publicité', 'Mesurent quelles publicités vous ont amené ici et adaptent celles que vous voyez ailleurs.', 'Google Ads, Meta'),
        array('e', 'map', 'Contenus externes', 'Affichent la carte Google Maps et les vidéos YouTube intégrées.', 'Google, YouTube'),
    );
?>
<div id="kn-cookie-banner" class="kn-cookie" role="dialog" aria-modal="false" aria-label="Choix des cookies" hidden>
    <div class="kn-cookie__view" data-kn-cookie-view="main">
        <div class="kn-cookie__head">
            <span class="kn-cookie__ico"><?php echo $__ckIco('cookie'); ?></span>
            <p class="kn-cookie__title"><?php echo htmlspecialchars($cookie_banner_title ?? 'Des cookies, si vous le voulez'); ?></p>
        </div>
        <p class="kn-cookie__text"><?php echo htmlspecialchars($cookie_banner_text ?? ''); ?></p>
        <?php if (!empty($cookie_policy_url)): ?>
        <a class="kn-cookie__link" href="<?php echo htmlspecialchars($cookie_policy_url); ?>">En savoir plus</a>
        <?php endif; ?>
        <div class="kn-cookie__actions">
            <button type="button" class="kn-cookie__btn" data-kn-cookie="reject">Tout refuser</button>
            <button type="button" class="kn-cookie__btn" data-kn-cookie="accept">Tout accepter</button>
        </div>
        <button type="button" class="kn-cookie__more" data-kn-cookie="customize">Personnaliser mes choix</button>
    </div>
    <div class="kn-cookie__view" data-kn-cookie-view="custom" hidden>
        <div class="kn-cookie__head kn-cookie__head--between">
            <p class="kn-cookie__title">Vos choix de cookies</p>
            <button type="button" class="kn-cookie__close" data-kn-cookie="back" aria-label="Revenir au bandeau"><?php echo $__ckIco('x'); ?></button>
        </div>
        <ul class="kn-cookie__cats">
            <?php foreach ($__ckCats as $c): ?>
            <li class="kn-cookie__cat">
                <span class="kn-cookie__cat-ico"><?php echo $__ckIco($c[1]); ?></span>
                <span class="kn-cookie__cat-body">
                    <span class="kn-cookie__cat-name" id="kn-ck-<?php echo $c[0]; ?>"><?php echo htmlspecialchars($c[2]); ?></span>
                    <span class="kn-cookie__cat-desc"><?php echo htmlspecialchars($c[3]); ?></span>
                    <span class="kn-cookie__cat-who"><?php echo htmlspecialchars($c[4]); ?></span>
                </span>
                <?php if ($c[0] === 'n'): ?>
                <span class="kn-cookie__always">Toujours actif</span>
                <?php else: ?>
                <label class="kn-cookie__switch"><input type="checkbox" role="switch" data-kn-cookie-cat="<?php echo $c[0]; ?>" aria-labelledby="kn-ck-<?php echo $c[0]; ?>"><span aria-hidden="true"></span></label>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="kn-cookie__btn kn-cookie__btn--full" data-kn-cookie="save">Enregistrer mes choix</button>
        <div class="kn-cookie__actions">
            <button type="button" class="kn-cookie__btn" data-kn-cookie="reject">Tout refuser</button>
            <button type="button" class="kn-cookie__btn" data-kn-cookie="accept">Tout accepter</button>
        </div>
    </div>
</div>
<script>
(function(){
  var banner = document.getElementById('kn-cookie-banner');
  if (!banner) return;
  var VERSION = <?php echo json_encode(\App\Controllers\ConsentController::BANNER_VERSION); ?>;
  var views = banner.querySelectorAll('[data-kn-cookie-view]');
  var cats = banner.querySelectorAll('[data-kn-cookie-cat]');
  function show(name) {
    for (var i = 0; i < views.length; i++) views[i].hidden = views[i].getAttribute('data-kn-cookie-view') !== name;
  }
  function fill() {
    var o = window.knConsentData();
    for (var i = 0; i < cats.length; i++) cats[i].checked = !!(o && o.c[cats[i].getAttribute('data-kn-cookie-cat')]);
  }
  function focusFirst(name) {
    var v = banner.querySelector('[data-kn-cookie-view="' + name + '"]');
    var f = v && v.querySelector('input, button');
    if (f) f.focus();
  }
  // Efface les cookies déjà posés d'une catégorie retirée
  function dropCookies(prefixes) {
    var host = location.hostname.split('.'), doms = [''];
    for (var i = 0; i < host.length - 1; i++) doms.push('.' + host.slice(i).join('.'));
    document.cookie.split(';').forEach(function (kv) {
      var n = kv.split('=')[0].trim();
      if (!prefixes.some(function (p) { return n.indexOf(p) === 0; })) return;
      doms.forEach(function (d) { document.cookie = n + '=; Max-Age=0; path=/' + (d ? '; domain=' + d : ''); });
    });
  }
  function apply(c) {
    var o = window.knSetConsent(c);
    var st = function (b) { return b ? 'granted' : 'denied'; };
    if (typeof gtag === 'function') {
      gtag('consent', 'update', {
        'ad_storage':              st(o.c.p),
        'analytics_storage':       st(o.c.a),
        'ad_user_data':            st(o.c.p),
        'ad_personalization':      st(o.c.p),
        'personalization_storage': st(o.c.e)
      });
    }
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: 'consentement_cookies',
      choix: o.s === 'granted' ? 'accepte' : (o.s === 'denied' ? 'refuse' : 'personnalise'),
      mesure_audience: o.c.a, publicite: o.c.p, contenus_externes: o.c.e });
    if (!o.c.a) dropCookies(['_ga', '_gid', '_gat']);
    if (!o.c.p) dropCookies(['_gcl', '_fbp', '_fbc']);
    try { document.dispatchEvent(new CustomEvent('kn:consent', { detail: o.c })); } catch (e) {}
    // Preuve du choix (identifiant aléatoire, sans donnée personnelle)
    try {
      fetch('/api/consentement', { method: 'POST', credentials: 'same-origin', keepalive: true,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: o.id, a: o.c.a ? 1 : 0, p: o.c.p ? 1 : 0, e: o.c.e ? 1 : 0, v: VERSION }) })
        .catch(function () {});
    } catch (e) {}
    banner.hidden = true;
  }
  if (!window.knConsent()) { fill(); show('main'); banner.hidden = false; }
  // « Gérer les cookies » (pied de page, pages légales) : rouvre sur les choix actuels
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest ? ev.target.closest('[data-kn-cookie-open], a[href="#gerer-cookies"]') : null;
    if (!t) return;
    ev.preventDefault();
    fill();
    var view = window.knConsent() ? 'custom' : 'main';
    show(view);
    banner.hidden = false;
    focusFirst(view);
  });
  banner.addEventListener('click', function (ev) {
    var b = ev.target.closest ? ev.target.closest('[data-kn-cookie]') : null;
    if (!b) return;
    var act = b.getAttribute('data-kn-cookie');
    if (act === 'accept') apply({ a: true, p: true, e: true });
    else if (act === 'reject') apply({ a: false, p: false, e: false });
    else if (act === 'save') {
      var c = {};
      for (var i = 0; i < cats.length; i++) c[cats[i].getAttribute('data-kn-cookie-cat')] = cats[i].checked;
      apply(c);
    }
    else if (act === 'customize') { fill(); show('custom'); focusFirst('custom'); }
    else if (act === 'back') { show('main'); focusFirst('main'); }
  });
  banner.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && !banner.querySelector('[data-kn-cookie-view="custom"]').hidden) { show('main'); focusFirst('main'); }
  });
})();
</script>
<?php endif; ?>

<script>
// Suivi des clics utiles (téléphone, e-mail, WhatsApp, prise de RDV) pour GTM — sans donnée personnelle
(function () {
  var bookingUrl = <?php echo json_encode(isset($booking_url) ? (string) $booking_url : '', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?>;
  function where(el) {
    if (el.closest('#kn-sticky-cta')) return 'barre_fixe';
    if (el.closest('.kn-topbar')) return 'bandeau_haut';
    if (el.closest('.kn-nav, .kn-mobile-menu, header')) return 'menu';
    if (el.closest('footer')) return 'pied_de_page';
    var sec = el.closest('section[class]');
    var m = sec ? /\bkn-(?!section\b|bg--)([a-z0-9-]+)/.exec(sec.className) : null;
    return m ? 'bloc_' + m[1] : 'contenu';
  }
  function isRdv(a, href) {
    if (a.classList.contains('kn-rdv--devis')) return false; // bouton « devis » : même style, mais pas une prise de RDV
    if (a.classList.contains('kn-rdv')) return true;
    var path = '';
    try { path = new URL(href, location.href).pathname.replace(/\/+$/, ''); } catch (e) { return false; }
    if (path === '/rendez-vous-en-ligne') return true;
    if (bookingUrl && bookingUrl !== '#') {
      try { var b = new URL(bookingUrl, location.href); return b.pathname.replace(/\/+$/, '') === path && b.host === location.host; } catch (e) {}
    }
    return false;
  }
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '', ev2 = null;
    if (/^tel:/i.test(href)) ev2 = 'clic_telephone';
    else if (/^mailto:/i.test(href)) ev2 = 'clic_email';
    else if (/wa\.me\/|whatsapp\.com\//i.test(href)) ev2 = 'clic_whatsapp';
    else if (/m\.me\/|messenger\.com\//i.test(href)) ev2 = 'clic_messenger';
    else if (isRdv(a, href)) ev2 = 'clic_rdv';
    if (!ev2) return;
    window.dataLayer = window.dataLayer || [];
    var o = { event: ev2, emplacement: where(a) };
    // Texte du lien seulement pour les boutons (jamais un numéro ou une adresse e-mail)
    if (ev2 === 'clic_rdv') o.texte_lien = (a.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 60);
    window.dataLayer.push(o);
  });
})();
</script>

<?php if (!$__bare): ?>
<!-- ── CTA sticky (apparaît après N % de défilement, réglable) ─── -->
<?php
$__stickyEnabled  = !isset($sticky_cta_enabled) || $sticky_cta_enabled;
$__stickyPhone    = isset($sticky_cta_phone_number) && $sticky_cta_phone_number !== '' ? $sticky_cta_phone_number : $__footerPhone;
$__stickyHasPhone = trim($__stickyPhone) !== '';
$__stickyPhoneDigits = preg_replace('/[^+0-9]/', '', $__stickyPhone);
$__stickyPhoneLabel  = isset($sticky_cta_phone_label) && $sticky_cta_phone_label !== '' ? $sticky_cta_phone_label : $__stickyPhone;
$__stickyPhoneIcon   = isset($sticky_cta_phone_icon) && $sticky_cta_phone_icon !== '' ? $sticky_cta_phone_icon : 'phone';
$__stickyBookLabel   = isset($sticky_cta_book_label) && $sticky_cta_book_label !== '' ? $sticky_cta_book_label : 'Réserver un créneau';
$__stickyBookUrl     = isset($sticky_cta_book_url) && $sticky_cta_book_url !== '' ? $sticky_cta_book_url : (isset($booking_url) ? $booking_url : '#');
$__stickyBookIcon    = isset($sticky_cta_book_icon) && $sticky_cta_book_icon !== '' ? $sticky_cta_book_icon : 'calendar';
// Page de devis : la barre mène au formulaire de la page
if ($__quote) { $__stickyBookLabel = $__quote['sticky']; $__stickyBookUrl = $__quote['url']; }
$__stickyThreshold   = isset($sticky_cta_threshold) ? max(0, min(100, (float) $sticky_cta_threshold)) : 40;
?>
<?php if ($__stickyEnabled): ?>
<?php
// Pages où la barre est masquée sur mobile (Réglages › CTA sticky)
$__stickyNoMobile = false;
$__curPath = strtolower(rtrim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH), '/'));
foreach (preg_split('/\R/', isset($sticky_cta_mobile_hide) ? (string) $sticky_cta_mobile_hide : '') as $__h) {
    $__h = trim($__h); if ($__h === '') continue;
    $__hp = strtolower(rtrim((string) parse_url(preg_match('#^https?://#i', $__h) ? $__h : '/' . ltrim($__h, '/'), PHP_URL_PATH), '/'));
    if ($__hp !== '' && $__hp === $__curPath) { $__stickyNoMobile = true; break; }
}
?>
<div id="kn-sticky-cta" class="kn-sticky-cta<?php echo $__stickyNoMobile ? ' kn-sticky-cta--no-mobile' : ''; ?>" data-threshold="<?php echo htmlspecialchars((string) ($__stickyThreshold / 100)); ?>"<?php echo $__quote ? ' data-target="' . htmlspecialchars(substr($__quote['url'], 1)) . '"' : ''; ?> aria-hidden="true">
    <?php if ($__stickyHasPhone): ?>
    <a href="tel:<?php echo htmlspecialchars($__stickyPhoneDigits); ?>" class="kn-sticky-cta__phone" aria-label="Appeler <?php echo htmlspecialchars($__stickyPhone); ?>">
        <?php echo knIcon($__stickyPhoneIcon, array('size' => 18, 'class' => 'kn-sticky-cta__icon', 'fallback' => 'sparkle')); ?>
        <span class="kn-sticky-cta__phone-text"><?php echo htmlspecialchars($__stickyPhoneLabel); ?></span>
    </a>
    <?php endif; ?>
    <?php $__stickyRdv = !$__quote && knIsRdv($__stickyBookUrl, isset($booking_url) ? $booking_url : '#'); ?>
    <a href="<?php echo htmlspecialchars($__stickyBookUrl); ?>" class="kn-btn kn-sticky-cta__book<?php echo $__quote ? ' kn-rdv kn-rdv--devis' : ($__stickyRdv ? ' kn-rdv' : ''); ?>">
        <?php echo $__quote ? knDevisIco(18) : ($__stickyRdv ? knRdvIco(18) : knIcon($__stickyBookIcon, array('size' => 17, 'class' => 'kn-sticky-cta__icon', 'fallback' => 'sparkle'))); ?>
        <?php echo htmlspecialchars($__stickyBookLabel); ?>
    </a>
</div>
<script>
(function () {
  var bar = document.getElementById('kn-sticky-cta');
  if (!bar) return;
  var threshold = parseFloat(bar.dataset.threshold);
  if (isNaN(threshold)) threshold = 0.4;
  var shown = false;
  // Page de devis : visible dès que le bouton du haut n'est plus à l'écran, masquée tant que le formulaire l'est
  var target = bar.dataset.target ? document.getElementById(bar.dataset.target) : null;
  var topBtn = target ? document.querySelector('.kn-hero a[href="#' + bar.dataset.target + '"]') : null;
  var covered = document.querySelectorAll('[data-kn-hide-sticky]');
  function onScroll() {
    var doc = document.documentElement;
    var scrollable = doc.scrollHeight - doc.clientHeight;
    var ratio = scrollable > 0 ? window.scrollY / scrollable : 0;
    var show = ratio > threshold;
    if (target) {
      var r = target.getBoundingClientRect();
      show = topBtn ? topBtn.getBoundingClientRect().bottom < 0 : window.scrollY > 200;
      if (r.top < window.innerHeight - 120 && r.bottom > 160) show = false;
    }
    // Masquée tant qu'un bouton de réservation qu'elle recouvrirait est à l'écran (simulateur auto)
    for (var i = 0; show && i < covered.length; i++) {
      var c = covered[i].getBoundingClientRect();
      if (c.height && c.top < window.innerHeight && c.bottom > 0) show = false;
    }
    // Masquée quand le pied de page arrive à l'écran : elle ne recouvre plus ses liens (CGV, confidentialité…)
    var ft = document.querySelector('.kn-footer');
    if (ft && ft.getBoundingClientRect().top < window.innerHeight - 40) show = false;
    if (show !== shown) {
      shown = show;
      bar.classList.toggle('is-visible', show);
      bar.setAttribute('aria-hidden', show ? 'false' : 'true');
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  window.addEventListener('kn:sticky', onScroll);
  onScroll();
})();
</script>
<?php endif; ?>

<script src="/public/assets/js/public.js<?php echo '?v=' . htmlspecialchars((string)(($__cvBase ?? '') . ($__jsMtime ?? ''))); ?>"></script>
<?php endif; /* !$__bare : CTA collant + public.js */ ?>
</body>
</html>
