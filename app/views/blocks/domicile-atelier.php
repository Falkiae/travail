<?php
/* Bloc « Domicile ou atelier » : les services faits chez le client, l'atelier
   de Visé (uniquement sur rendez-vous) avec son adresse, un plan dessiné et
   le bouton Itinéraire. Tous les champs sont facultatifs : les valeurs par
   défaut reprennent la maquette validée. « - » masque un élément.
   Données structurées : voir StructuredData::workshop(). */
require_once __DIR__ . '/_block_helpers.php';

if (!function_exists('knLxIcon')) {
  function knLxIcon($name, $size = 20, $stroke = 1.8) {
    $p = array(
      'home'    => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
      'ws'      => '<path d="M3 21V10l6 3V10l6 3V6l6 3v12z"/><path d="M7 17h2M12 17h2M17 17h2"/>',
      'sofa'    => '<path d="M5 11V8a3 3 0 013-3h8a3 3 0 013 3v3"/><path d="M3 13a2 2 0 014 0v2h10v-2a2 2 0 014 0v5H3z"/><path d="M5 18v2M19 18v2"/>',
      'bed'     => '<path d="M3 18V7M3 14h18v4M21 18v-6a3 3 0 00-3-3h-7v5"/><circle cx="7" cy="11" r="1.6"/>',
      'car'     => '<path d="M5 16l1.5-5A2 2 0 018.4 9.6h7.2a2 2 0 011.9 1.4L19 16"/><rect x="3" y="15" width="18" height="4" rx="1.5"/><path d="M6 19v1.5M18 19v1.5"/>',
      'rug'     => '<rect x="5" y="4" width="14" height="16" rx="1"/><rect x="8" y="7" width="8" height="10" rx=".5"/><path d="M7 2v2M11 2v2M15 2v2M7 20v2M11 20v2M15 20v2"/>',
      'terrace' => '<circle cx="17" cy="6" r="2.5"/><path d="M3 21l3-8h12l3 8z"/><path d="M8 13l-1 8M12 13v8M16 13l1 8M4.5 17h15"/>',
      'van'     => '<path d="M2 16V7a2 2 0 012-2h11a2 2 0 012 2v2h2.5l2.5 4v3z"/><path d="M5 9h3M10 9h3"/><circle cx="6.5" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
      'fleet'   => '<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M9 8V5a1 1 0 011-1h4a1 1 0 011 1v3M3 13h18"/>',
      'spark'   => '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
      'route'   => '<path d="M3 11l18-8-8 18-2-8z"/>',
      'cal'     => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M9 15l2 2 4-4"/>',
      'coffee'  => '<path d="M4 9h13v5a5 5 0 01-5 5H9a5 5 0 01-5-5z"/><path d="M17 11h1.5a2.5 2.5 0 010 5H17M8 3v3M12 3v3"/>',
      'tag'     => '<path d="M3 12V4a1 1 0 011-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
      'gift'    => '<path d="M5 12h14v9H5zM3 8h18v4H3zM12 8v13"/><path d="M12 8S10.5 3 8 4s0 4 4 4zM12 8s1.5-5 4-4 0 4-4 4z"/>',
      'drop'    => '<path d="M12 3s6 6.5 6 11a6 6 0 01-12 0c0-4.5 6-11 6-11z"/>',
      'check'   => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
      'shield'  => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
      'clock'   => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5"/>',
      'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
      'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
      'copy'    => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3"/>',
      'pin'     => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0119 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    );
    $d = isset($p[$name]) ? $p[$name] : $p['check'];
    return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
  }
}

$bs = function ($k, $def = '') use ($block) {
  return isset($block[$k]) && trim((string) $block[$k]) !== '' ? trim((string) $block[$k]) : $def;
};
$rows = function ($k, $def) use ($block) {
  if (!isset($block[$k]) || !is_array($block[$k])) return $def;
  $out = array();
  foreach ($block[$k] as $r) if (is_array($r) && trim((string) ($r['title'] ?? '')) !== '') $out[] = $r;
  return $out;
};
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$on = function ($v) { return $v !== '-' && $v !== ''; };

$homeSvc = $rows('home_services', array(
  array('icon' => 'sofa', 'title' => 'Canapés & fauteuils', 'sub' => 'Tissu, cuir, velours', 'badge' => '', 'url' => ''),
  array('icon' => 'bed', 'title' => 'Matelas', 'sub' => 'Anti-acariens, taches', 'badge' => '', 'url' => ''),
  array('icon' => 'car', 'title' => 'Voitures', 'sub' => 'Intérieur & extérieur', 'badge' => '', 'url' => '/nettoyage-voiture-interieur-exterieur'),
  array('icon' => 'rug', 'title' => 'Tapis', 'sub' => 'Enlevé et ramené chez vous', 'badge' => '', 'url' => '/nettoyage-tapis'),
  array('icon' => 'terrace', 'title' => 'Terrasses', 'sub' => 'Haute pression, anti-mousse', 'badge' => 'Sur devis', 'url' => '/nettoyage-terrasse'),
  array('icon' => 'van', 'title' => 'Camping-cars & caravanes', 'sub' => 'Intérieur et extérieur', 'badge' => 'Sur devis', 'url' => '/nettoyage-camping-car-et-caravane'),
  array('icon' => 'fleet', 'title' => "Flottes d'entreprise", 'sub' => 'Sur votre parking, abonnement', 'badge' => 'Sur devis', 'url' => '/offre-professionnelle-de-nettoyage-voiture-entreprises-independants'),
));
$wsSvc = $rows('ws_services', array(
  array('icon' => 'car', 'title' => 'Voitures', 'sub' => "Jusqu'à 25 € de moins", 'badge' => '', 'url' => '/nettoyage-voiture-interieur-exterieur'),
  array('icon' => 'spark', 'title' => 'Polissage & céramique', 'sub' => 'Uniquement en atelier', 'badge' => 'Sur devis', 'url' => '/polissage-voiture-liege'),
  array('icon' => 'van', 'title' => 'Camping-cars & caravanes', 'sub' => 'Intérieur et extérieur', 'badge' => 'Sur devis', 'url' => '/nettoyage-camping-car-et-caravane'),
  array('icon' => 'rug', 'title' => 'Tapis', 'sub' => 'Vous le déposez et le reprenez', 'badge' => '−20 €', 'url' => '/nettoyage-tapis'),
));
$perks = $rows('ws_perks', array(
  array('icon' => 'coffee', 'title' => "Espace d'attente", 'text' => 'pour travailler ou vous détendre pendant le nettoyage.'),
  array('icon' => 'cal', 'title' => "Pas d'accueil sans rendez-vous :", 'text' => "réservez votre créneau en ligne, quelqu'un vous attend."),
));

static $knLxCount = 0;
$knLxCount++;
$uid    = 'kn-lx-' . $knLxCount;
$anchor = blockAnchor($block);
$baseId = $anchor !== '' ? trim(substr($anchor, 5), '"') : ($knLxCount > 1 ? $uid : 'domicile-ou-atelier');
$booking = isset($booking_url) ? $booking_url : '#';
$__bg = isset($block['bg']) ? $block['bg'] : 'rose'; $__dark = ($__bg === 'blue' || $__bg === 'night');

$street = $bs('ws_street', 'Rue des Cyclistes Frontières 24');
$city   = $bs('ws_city', '4600 Visé');
$region = $bs('ws_region', 'Province de Liège');
$maps   = $bs('ws_maps_url', 'https://maps.app.goo.gl/cbx4Z6Kn8rx6vNkr7');
// Carte Google intégrée : lien « Intégrer une carte » collé dans l'admin (src ou code iframe), sinon recherche « Keepnew + adresse »
$embed  = $bs('ws_map_embed', '');
if ($embed !== '' && preg_match('~src=["\']([^"\']+)~', $embed, $__m)) $embed = html_entity_decode($__m[1]);
if ($embed === '' || !preg_match('~^https://www\.google\.com/maps/~', $embed)) $embed = 'https://www.google.com/maps?q=' . rawurlencode('Keepnew, ' . $street . ', ' . $city . ', Belgique') . '&z=15&output=embed';
$fullAddr = $street . ', ' . $city;

$phone = $bs('phone', isset($footer_phone) && $footer_phone !== '' ? $footer_phone : '+32 (0)4 55 13 84 19');
$phoneHref = 'tel:' . preg_replace('/[^+0-9]/', '', $phone);

$tile = function ($s) use ($e) {
  $inner = '<i>' . knLxIcon($s['icon'] ?? 'check', 20) . '</i><span><b>' . $e($s['title'])
    . (trim((string) ($s['badge'] ?? '')) !== '' ? ' <em>' . $e($s['badge']) . '</em>' : '') . '</b>'
    . (trim((string) ($s['sub'] ?? '')) !== '' ? '<span>' . $e($s['sub']) . '</span>' : '') . '</span>';
  $url = trim((string) ($s['url'] ?? ''));
  return '<li>' . ($url !== '' ? '<a href="' . $e($url) . '">' . $inner . '</a>' : '<div>' . $inner . '</div>') . '</li>';
};
$flag = function ($text, $cls, $icon) use ($e) {
  return '<span class="kn-lx__flag ' . $cls . '">' . knLxIcon($icon, 16, 2) . $e($text) . '</span>';
};

$eyebrow = $bs('eyebrow', 'À domicile ou en atelier');
$intro   = $bs('intro', "Même équipe, mêmes produits, même prix ferme annoncé à l'avance. Vous choisissez le lieu dès la première étape de la réservation.");
$hFlag1 = $bs('home_flag1', 'Déplacement offert');
$hFlag2 = $bs('home_flag2', 'Nous apportons tout le matériel');
$wFlag1 = $bs('ws_flag1', 'Uniquement sur rendez-vous');
$wFlag2 = $bs('ws_flag2', "Moins cher qu'à domicile");
$hLbl = $bs('home_label', 'Ce que nous nettoyons chez vous');
$wLbl = $bs('ws_label', "Ce que nous faisons à l'atelier");
$tip  = $bs('home_tip', "Pour un véhicule, prévoyez simplement un accès à l'eau et une prise électrique à proximité.");
$hCta = $bs('home_cta_label', 'Réserver à domicile');
$wCta = $bs('ws_cta_label', "Réserver à l'atelier");
$foot = $bs('phone_label', 'Vous hésitez entre les deux ? Appelez-nous au');
$footEnd = $bs('phone_after', ', on vous conseille.');
?>
<section class="<?php echo blockClasses($block, 'rose', 'kn-lx'); ?>" id="<?php echo $e($baseId); ?>" aria-labelledby="<?php echo $uid; ?>-t">
  <div class="container">
    <header class="kn-lx__head">
      <?php if ($on($eyebrow)): ?><p class="kn-eyebrow"><?php echo $e($eyebrow); ?></p><?php endif; ?>
      <h2 class="kn-section__title" id="<?php echo $uid; ?>-t"><?php echo $e($bs('h2', 'On vient chez vous, ou vous venez à notre atelier de Visé')); ?></h2>
      <?php if ($on($intro)): ?><p class="kn-lx__intro"><?php echo $e($intro); ?></p><?php endif; ?>
    </header>

    <div class="kn-lx__duo">
      <article class="kn-lx__card kn-lx__card--home" aria-labelledby="<?php echo $uid; ?>-home">
        <div class="kn-lx__ch">
          <i><?php echo knLxIcon('home', 28); ?></i>
          <div>
            <h3 id="<?php echo $uid; ?>-home"><?php echo $e($bs('home_title', 'À domicile')); ?></h3>
            <?php $s = $bs('home_sub', 'Chez vous, au bureau ou sur le parking de votre entreprise'); if ($on($s)): ?><p><?php echo $e($s); ?></p><?php endif; ?>
          </div>
        </div>
        <?php if ($on($hFlag1) || $on($hFlag2)): ?>
        <div class="kn-lx__flags">
          <?php if ($on($hFlag1)) echo $flag($hFlag1, 'kn-lx__flag--rose', 'gift'); ?>
          <?php if ($on($hFlag2)) echo $flag($hFlag2, 'kn-lx__flag--cream', 'check'); ?>
        </div>
        <?php endif; ?>
        <?php if ($homeSvc): ?>
        <?php if ($on($hLbl)): ?><p class="kn-lx__lbl" id="<?php echo $uid; ?>-hl"><?php echo $e($hLbl); ?></p><?php endif; ?>
        <ul class="kn-lx__svc"<?php echo $on($hLbl) ? ' aria-labelledby="' . $uid . '-hl"' : ''; ?>>
          <?php foreach ($homeSvc as $s) echo $tile($s); ?>
        </ul>
        <?php endif; ?>
        <?php if ($on($tip)): ?><p class="kn-lx__tip"><?php echo knLxIcon('drop', 20, 2); ?><span><?php echo $e($tip); ?></span></p><?php endif; ?>
        <div class="kn-lx__grow"></div>
        <?php if ($on($hCta)): ?>
        <?php $lxU = $bs('home_cta_url', $booking); $lxR = knIsRdv($lxU, $booking); ?>
        <div class="kn-lx__ctas"><a class="kn-lx__cta<?php echo $lxR ? ' kn-btn kn-rdv' . ($__dark ? ' kn-rdv--on-dark' : '') : ''; ?>" href="<?php echo $e($lxU); ?>"><?php echo $lxR ? knRdvIco(18) . $e($hCta) : $e($hCta) . knLxIcon('arrow', 18, 2); ?></a></div>
        <?php endif; ?>
      </article>

      <article class="kn-lx__card kn-lx__card--ws" aria-labelledby="<?php echo $uid; ?>-ws">
        <div class="kn-lx__ch">
          <i><?php echo knLxIcon('ws', 28); ?></i>
          <div>
            <h3 id="<?php echo $uid; ?>-ws"><?php echo $e($bs('ws_title', 'Atelier de Visé')); ?></h3>
            <?php $s = $bs('ws_sub', 'Pour les traitements qui demandent notre équipement'); if ($on($s)): ?><p><?php echo $e($s); ?></p><?php endif; ?>
          </div>
        </div>
        <?php if ($on($wFlag1) || $on($wFlag2)): ?>
        <div class="kn-lx__flags">
          <?php if ($on($wFlag1)) echo $flag($wFlag1, 'kn-lx__flag--rdv', 'cal'); ?>
          <?php if ($on($wFlag2)) echo $flag($wFlag2, 'kn-lx__flag--ghost', 'tag'); ?>
        </div>
        <?php endif; ?>

        <div class="kn-lx__place">
          <div class="kn-lx__map" data-kn-mapbox>
            <svg viewBox="0 0 320 200" preserveAspectRatio="xMidYMid slice" fill="none" role="img" aria-label="<?php echo $e('Plan indicatif : ' . $bs('map_label', 'Atelier Keepnew') . ', ' . $city); ?>" focusable="false">
              <rect width="320" height="200" fill="#EEF0E6"/>
              <path d="M215 -10 C 200 40, 240 80, 222 120 S 200 180, 228 215" stroke="#C9DAEA" stroke-width="22"/>
              <path d="M-10 70 L 330 52" stroke="#fff" stroke-width="10"/>
              <path d="M60 -10 L 110 210" stroke="#fff" stroke-width="8"/>
              <path d="M-10 150 C 80 140, 150 120, 330 140" stroke="#fff" stroke-width="7"/>
              <path d="M150 -10 L 140 210" stroke="#fff" stroke-width="5"/>
              <path d="M-10 110 L 150 100" stroke="#fff" stroke-width="5"/>
              <rect x="20" y="82" width="34" height="16" rx="3" fill="#E3E6DA"/><rect x="160" y="70" width="40" height="22" rx="3" fill="#E3E6DA"/><rect x="30" y="160" width="50" height="22" rx="3" fill="#E3E6DA"/><rect x="250" y="150" width="50" height="24" rx="3" fill="#E3E6DA"/>
              <?php $river = $bs('map_river', 'Meuse'); if ($on($river)): ?><text x="236" y="44" font-family="Jost, sans-serif" font-size="11" fill="#7C95B3" font-style="italic"><?php echo $e($river); ?></text><?php endif; ?>
              <g transform="translate(118 64)"><path d="M14 40s-14-12-14-24a14 14 0 0128 0c0 12-14 24-14 24z" fill="#24355C"/><circle cx="14" cy="15" r="5.5" fill="#EFC6CB"/></g>
              <rect x="62" y="114" width="112" height="24" rx="12" fill="#fff" stroke="#E4DECF"/><text x="118" y="130" text-anchor="middle" font-family="Jost, sans-serif" font-size="12" font-weight="600" fill="#24355C"><?php echo $e($bs('map_label', 'Atelier Keepnew')); ?></text>
            </svg>
            <button type="button" class="kn-lx__mapbtn" data-kn-map="<?php echo $e($embed); ?>"><?php echo knLxIcon('pin', 15, 2); ?>Afficher la carte Google</button>
          </div>
          <div class="kn-lx__addr">
            <address><?php echo $e($street); ?><span><?php echo $e($city . ($on($region) ? ' · ' . $region : '')); ?></span></address>
            <div class="kn-lx__go">
              <a class="kn-lx__btn kn-lx__btn--navy" href="<?php echo $e($maps); ?>" target="_blank" rel="noopener"><?php echo knLxIcon('route', 16, 2); ?>Itinéraire<span class="sr-only"> vers l'atelier (nouvel onglet)</span></a>
              <button type="button" class="kn-lx__btn kn-lx__btn--line" data-kn-copy="<?php echo $e($fullAddr); ?>"><?php echo knLxIcon('copy', 16, 2); ?><span data-kn-copy-label>Copier</span><span class="sr-only"> l'adresse</span></button>
            </div>
          </div>
        </div>

        <?php if ($wsSvc): ?>
        <?php if ($on($wLbl)): ?><p class="kn-lx__lbl" id="<?php echo $uid; ?>-wl"><?php echo $e($wLbl); ?></p><?php endif; ?>
        <ul class="kn-lx__svc"<?php echo $on($wLbl) ? ' aria-labelledby="' . $uid . '-wl"' : ''; ?>>
          <?php foreach ($wsSvc as $s) echo $tile($s); ?>
        </ul>
        <?php endif; ?>
        <?php if ($perks): ?>
        <ul class="kn-lx__perks">
          <?php foreach ($perks as $p): ?>
          <li><?php echo knLxIcon($p['icon'] ?? 'check', 20, 2); ?><span><b><?php echo $e($p['title']); ?></b><?php echo trim((string) ($p['text'] ?? '')) !== '' ? ' ' . $e($p['text']) : ''; ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <div class="kn-lx__grow"></div>
        <?php if ($on($wCta)): ?>
        <?php $lxU = $bs('ws_cta_url', $booking); $lxR = knIsRdv($lxU, $booking); ?>
        <div class="kn-lx__ctas"><a class="kn-lx__cta<?php echo $lxR ? ' kn-btn kn-rdv kn-rdv--on-dark' : ''; ?>" href="<?php echo $e($lxU); ?>"><?php echo $lxR ? knRdvIco(18) . $e($wCta) : $e($wCta) . knLxIcon('arrow', 18, 2); ?></a></div>
        <?php endif; ?>
      </article>
    </div>

    <?php if ($on($foot)): ?>
    <p class="kn-lx__foot"><?php echo $e($foot); ?> <a href="<?php echo $e($phoneHref); ?>"><?php echo $e($phone); ?></a><?php echo $on($footEnd) ? $e($footEnd) : ''; ?></p>
    <?php endif; ?>
  </div>
</section>
<?php if ($knLxCount === 1): ?>
<script>
document.addEventListener('click', function (ev) {
  var b = ev.target.closest ? ev.target.closest('[data-kn-copy]') : null;
  if (!b) return;
  var txt = b.getAttribute('data-kn-copy'), lbl = b.querySelector('[data-kn-copy-label]');
  var done = function () { if (!lbl || b.dataset.knCopied) return; b.dataset.knCopied = '1'; var o = lbl.textContent; lbl.textContent = 'Copié'; setTimeout(function () { lbl.textContent = o; delete b.dataset.knCopied; }, 1800); };
  var legacy = function () {
    var t = document.createElement('textarea'); t.value = txt; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select(); try { if (document.execCommand('copy')) done(); } catch (e) {} document.body.removeChild(t);
  };
  if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(txt).then(done, legacy); } else { legacy(); }
});
// Vraie carte Google : chargée seulement si les cookies sont acceptés ou si le visiteur clique sur « Afficher la carte Google »
(function () {
  function load(btn) {
    var box = btn.closest('[data-kn-mapbox]'); if (!box || box.dataset.knMapOn) return;
    box.dataset.knMapOn = '1';
    var f = document.createElement('iframe');
    f.src = btn.getAttribute('data-kn-map'); f.title = 'Carte Google Maps : atelier Keepnew'; f.loading = 'lazy';
    f.referrerPolicy = 'no-referrer-when-downgrade'; f.setAttribute('allowfullscreen', '');
    box.classList.add('is-live');
    box.appendChild(f);
  }
  function loadAll() { document.querySelectorAll('[data-kn-map]').forEach(load); }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest ? ev.target.closest('[data-kn-map]') : null; if (b) { load(b); return; }
    if (ev.target.closest && ev.target.closest('[data-kn-cookie="accept"]')) loadAll();
  });
  var ok = null; try { ok = localStorage.getItem('kn_consent'); } catch (e) {}
  if (ok === 'granted') loadAll();
})();
</script>
<?php endif; ?>
