<?php
/**
 * Simulateur auto : véhicule et lieu, deux questions, une odeur ou non → la formule et son prix exact.
 * Réglages : Admin › Simulateur auto (kn_settings.car_advisor_config). Le véhicule et le lieu suivent le bloc de prix de la page.
 */
require_once __DIR__ . '/_block_helpers.php';
require_once __DIR__ . '/_car_advisor_config.php';
$booking_url = isset($booking_url) ? $booking_url : '#';

$CA = knCaLoad($block);
if (!$CA['formulas']) return;

static $knCaCount = 0;
$knCaCount++;
$uid = 'kn-ca-' . $knCaCount;
$T   = $CA['txt'];
$oz  = $CA['ozone'];
$h   = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$t   = function ($key, $default) use ($block) {
    return isset($block[$key]) && trim((string) $block[$key]) !== '' ? (string) $block[$key] : $default;
};
$eur = function ($n) { return str_replace('.', ',', rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.')) . "\u{00A0}€"; };

$bg     = isset($block['bg']) ? $block['bg'] : 'cream';
$isDark = ($bg === 'blue' || $bg === 'night');

$ico = function ($id, $size, $w = '1.8') {
    $p = array(
        'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
    );
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[$id] . '</svg>';
};

// Lien du bouton : celui de la combinaison, sinon celui de la formule, sinon la page de réservation
$link = function ($u) use ($booking_url) {
    $u = trim((string) $u);
    if ($u === '') $u = (string) $booking_url;
    return array('u' => $u, 'r' => knIsRdv($u, $booking_url));
};
$jsForm = array();
foreach ($CA['formulas'] as $f) {
    $jsForm[$f['key']] = array('n' => $f['name'], 'd' => $f['duration'], 't' => $f['tagline'], 'p' => $f['prices'], 'l' => $link($f['cta_url']));
}
$jsGrid = $CA['grid'];
foreach ($jsGrid as $in => $row) foreach ($row as $ex => $c) $jsGrid[$in][$ex]['l'] = $c['url'] !== '' ? $link($c['url']) : null;
$jsCars = array();
foreach ($CA['vehicles'] as $v) $jsCars[$v['key']] = $v;
$cfg = array(
    'f' => $jsForm, 'grid' => $jsGrid, 'cars' => $jsCars, 'disc' => $CA['addon_discount'],
    'oz' => $oz['on'] ? array('p' => $oz['price'], 'n' => $oz['name'], 'b' => $oz['booking'], 'w' => $oz['with']) : null,
    'txt' => $T,
);
$trust    = array_values(array_filter(array_map('trim', explode(';', $T['trust'])), 'strlen'));
$firstCar = $CA['vehicles'][0];
$first    = $link('');
$caAnchor = blockAnchor($block);

$group = function ($name, $title, $rows, $cols) use ($uid, $h) { ?>
      <fieldset class="kn-ca__group" data-ca-group="<?php echo $name; ?>">
        <legend><?php echo $h($title); ?></legend>
        <div class="kn-ca__opts kn-ca__opts--<?php echo $cols; ?>">
          <?php foreach ($rows as $o): ?>
          <label class="kn-ca__opt">
            <input type="radio" name="<?php echo $uid . '-' . $name; ?>" value="<?php echo $h($o['key']); ?>" autocomplete="off">
            <span><b><?php echo $h($o['label']); ?></b><?php if ($o['sub'] !== ''): ?><small><?php echo $h($o['sub']); ?></small><?php endif; ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
<?php };
?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-ca'); ?>"<?php echo $caAnchor !== '' ? $caAnchor : ' id="' . ($knCaCount === 1 ? 'simulateur' : $uid) . '"'; ?> data-ca-root="<?php echo $uid; ?>">
  <div class="container">
    <header class="kn-ca__head">
      <div>
        <span class="kn-eyebrow" style="color:<?php echo $isDark ? 'var(--kn-rose-mid)' : ($bg === 'rose' ? 'var(--kn-rose-600)' : 'var(--kn-blue)'); ?>;"><?php echo $h($t('eyebrow', 'Vous hésitez ?')); ?></span>
        <h2 class="kn-section__title" style="color:<?php echo $isDark ? 'var(--kn-white)' : 'var(--kn-night)'; ?>;"><?php echo $h($t('h2', 'Trouvez la formule idéale en 2 questions')); ?></h2>
      </div>
      <p class="kn-ca__intro"><?php echo $h($t('intro', "Répondez : la formule qui convient et son prix exact s'affichent aussitôt.")); ?></p>
    </header>

    <div class="kn-ca__sim">
      <div class="kn-ca__form">
        <div class="kn-ca__selects">
          <label><span><?php echo $h($T['l_vehicle']); ?></span>
            <select data-ca-car autocomplete="off" aria-describedby="<?php echo $uid; ?>-car">
              <?php foreach ($CA['vehicles'] as $v): ?><option value="<?php echo $h($v['key']); ?>"><?php echo $h($v['label']); ?></option><?php endforeach; ?>
            </select>
            <small id="<?php echo $uid; ?>-car" data-ca-car-hint><?php echo $h($firstCar['sub']); ?></small></label>
          <label><span><?php echo $h($T['l_place']); ?></span>
            <select data-ca-place autocomplete="off" aria-describedby="<?php echo $uid; ?>-place">
              <option value="domicile"><?php echo $h($T['place_dom']); ?></option>
              <option value="atelier"><?php echo $h($T['place_at']); ?></option>
            </select>
            <small id="<?php echo $uid; ?>-place" data-ca-place-hint><?php echo $h($T['place_dom_sub']); ?></small></label>
        </div>
<?php
$group('int', $T['q_int'], $CA['interior'], 2);
$group('ext', $T['q_ext'], $CA['exterior'], 3);
?>
        <?php if ($oz['on']): ?>
        <label class="kn-ca__oz">
          <input type="checkbox" data-ca-oz autocomplete="off">
          <i><?php echo $ico('check', 16, '3'); ?></i>
          <span><b><?php echo $h($oz['label']); ?></b><small><?php echo $h($oz['sub']); ?></small></span>
          <em>+ <?php echo $h($eur($oz['price'])); ?></em>
        </label>
        <?php endif; ?>
      </div>

      <div class="kn-ca__res">
        <div class="kn-ca__wait" data-ca-wait>
          <h3 data-ca-wait-title><?php echo $h($T['wait_title']); ?></h3>
          <p class="kn-ca__why" data-ca-wait-text><?php echo $h($T['wait_text']); ?></p>
          <noscript><p class="kn-ca__why">Activez JavaScript pour utiliser le simulateur, ou <a href="<?php echo $h($booking_url); ?>">prenez rendez-vous directement</a>.</p></noscript>
          <?php if ($trust): ?><ul class="kn-ca__trust"><?php foreach ($trust as $x): ?><li><?php echo $ico('shield', 20) . $h($x); ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <div class="kn-ca__answer" data-ca-answer hidden>
          <p class="kn-ca__kick" data-ca-kick></p>
          <h3 data-ca-name></h3>
          <p class="kn-ca__why" data-ca-why></p>
          <div class="kn-ca__price"><strong data-ca-price></strong><span data-ca-dur-box><?php echo $ico('clock', 16); ?><span data-ca-dur></span></span></div>
          <p class="kn-ca__for" data-ca-for></p>
          <ul class="kn-ca__lines" data-ca-lines hidden></ul>
          <button type="button" class="kn-ca__link kn-ca__flip" data-ca-flip></button>
          <a class="kn-btn kn-rdv kn-rdv--on-dark kn-ca__cta" href="<?php echo $h($first['u']); ?>" data-ca-cta data-kn-hide-sticky><?php echo knRdvIco(20); ?><?php echo $h($T['cta']); ?></a>
          <div class="kn-ca__mem"><p><?php echo $h($T['mem']); ?></p><ol data-ca-steps></ol></div>
          <div class="kn-ca__alt" data-ca-alt hidden><span><span data-ca-alt-label></span><b data-ca-alt-name></b></span><button type="button" class="kn-ca__link" data-ca-swap></button></div>
        </div>
        <p class="kn-sr-only" aria-live="polite" data-ca-live></p>
      </div>
    </div>
  </div>
</section>
<script>
(function () {
  var root = document.querySelector('[data-ca-root="<?php echo $uid; ?>"]');
  if (!root || root.dataset.caInit) return;
  root.dataset.caInit = '1';
  var C = <?php echo json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>, T = C.txt;
  var S = { car: '<?php echo $firstCar['key']; ?>', place: 'domicile', int: '', ext: '', oz: false, alt: false };
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (n) { return root.querySelector('[data-ca-' + n + ']'); };
  var started = false, seen = false;

  function track(ev, data) {
    var o = { event: 'simulateur_auto_' + ev };
    for (var k in data) o[k] = data[k];
    (window.dataLayer = window.dataLayer || []).push(o);
  }
  function eur(n) { n = Math.round(n * 100) / 100; return (n % 1 ? n.toFixed(2).replace('.', ',') : String(n)) + '\u00a0€'; }
  // Prix d'une formule ; un prix atelier vide reprend le prix à domicile
  function one(key, place) {
    var p = C.f[key].p, v = p[S.car + '_' + place];
    if (v == null && place === 'atelier') v = p[S.car + '_domicile'];
    return v == null ? null : v;
  }
  function addPrice(key, place) { var p = one(key, place); return p == null ? null : Math.round(p * (100 - C.disc)) / 100; }
  function total(c, place) {
    var t = one(c.f, place), a = c.a ? addPrice(c.a, place) : 0;
    return t == null || a == null ? null : t + a + (S.oz && C.oz ? C.oz.p : 0);
  }
  function show(n) { return n == null ? T.quote : eur(n); }
  function title(c) { return C.f[c.f].n + (c.a ? ' + ' + C.f[c.a].n : ''); }
  function text(n, v) { $(n).textContent = v; }

  function choice() {
    if (!S.int || !S.ext) return null;
    var g = C.grid[S.int][S.ext];
    var rec = { f: g.rec, a: g.rec_addon, why: g.why || C.f[g.rec].t, d: g.rec_addon ? g.duration : (g.duration || C.f[g.rec].d), l: g.l || C.f[g.rec].l };
    var alt = g.alt ? { f: g.alt, a: g.alt_addon, why: C.f[g.alt].t, d: g.alt_addon ? '' : C.f[g.alt].d, l: C.f[g.alt].l } : null;
    return { rec: rec, alt: alt, label: g.alt_label, cur: S.alt && alt ? alt : rec };
  }
  function item(parts) { var li = document.createElement('li'); parts.forEach(function (p) { li.appendChild(p); }); return li; }
  function span(t, b) { var s = document.createElement('span'); s.appendChild(document.createTextNode(t)); if (b) { var e = document.createElement('b'); e.textContent = b; s.appendChild(e); } return s; }
  function data(c) { var t = total(c.cur, S.place); return { formule: c.cur.f + (c.cur.a ? '+' + c.cur.a : ''), recommandee: c.rec.f + (c.rec.a ? '+' + c.rec.a : ''), vehicule: S.car, interieur: S.int, exterieur: S.ext, odeur: S.oz, lieu: S.place, total: t == null ? 'devis' : t }; }

  function render() {
    var at = S.place === 'atelier', car = C.cars[S.car], c = choice();
    $('car').value = S.car; $('place').value = S.place;
    text('car-hint', car.sub); text('place-hint', at ? T.place_at_sub : T.place_dom_sub);
    $('wait').hidden = !!c; $('answer').hidden = !c;
    if (!c) {
      var half = S.int || S.ext;
      text('wait-title', half ? T.one_title : T.wait_title); text('wait-text', half ? T.one_text : T.wait_text);
      return sticky();
    }
    var cur = c.cur, isAlt = cur !== c.rec, sum = total(cur, S.place), other = total(cur, at ? 'domicile' : 'atelier');
    text('kick', isAlt ? T.kick_alt : T.kick); text('name', title(cur)); text('why', cur.why);
    text('price', show(sum)); text('dur', cur.d); $('dur-box').hidden = !cur.d;
    text('for', car.label + ', ' + (at ? T.for_at : T.for_dom) + '. ' + T.vat);

    var lines = $('lines'), rows = [[C.f[cur.f].n, one(cur.f, S.place), '']];
    if (cur.a) rows.push([C.f[cur.a].n + (C.disc ? ' (−' + String(C.disc).replace('.', ',') + '\u00a0%)' : ''), addPrice(cur.a, S.place), '']);
    if (S.oz && C.oz) rows.push([C.oz.n, C.oz.p, '+ ']);
    lines.textContent = '';
    if (rows.length > 1 && sum != null) rows.forEach(function (r) { lines.appendChild(item([span(r[0]), span(r[2] + eur(r[1]))])); });
    lines.hidden = !lines.firstChild;

    $('flip').hidden = sum == null || other == null;
    text('flip', 'ou ' + show(other) + ' ' + (at ? T.go_dom : T.go_at));
    var cta = $('cta'); cta.href = cur.l.u; cta.classList.toggle('kn-rdv', cur.l.r); cta.classList.toggle('kn-rdv--on-dark', cur.l.r);

    var steps = [[T.mem_formula, C.f[cur.f].n], [T.mem_size, car.booking]];
    if (S.oz && C.oz) steps.push([T.mem_option, C.oz.b]);
    if (cur.a) steps.push([T.mem_second, C.f[cur.a].n]);
    $('steps').textContent = '';
    steps.forEach(function (s) { $('steps').appendChild(item([span(s[0] + ' ', s[1])])); });

    var o = isAlt ? c.rec : c.alt; $('alt').hidden = !o;
    if (o) {
      var po = total(o, S.place);
      text('alt-label', isAlt ? T.kick : (c.label || (po != null && sum != null && po < sum ? 'Moins cher' : 'Plus complet')));
      text('alt-name', title(o) + ', ' + show(po) + (S.oz && C.oz && po != null ? ' ' + C.oz.w : ''));
      text('swap', isAlt ? T.back : T.see);
      $('swap').setAttribute('aria-label', (isAlt ? T.back : T.see) + ' : ' + title(o));
    }
    text('live', (isAlt ? T.kick_alt : T.kick) + ' : ' + title(cur) + ', ' + show(sum));
    sticky();
  }
  // La barre fixe du bas s'efface quand le bouton du simulateur est à l'écran
  function sticky() { window.dispatchEvent(new Event('kn:sticky')); }
  function start() { if (!started) { started = true; track('ouverture', { vehicule: S.car, lieu: S.place }); } }
  // Première réponse complète : sur téléphone, on fait juste apparaître le haut du résultat s'il est sous l'écran
  function reveal() {
    var gap = root.querySelector('.kn-ca__res').getBoundingClientRect().top + 250 - window.innerHeight;
    if (gap > 0) window.scrollBy({ top: gap, behavior: reduce ? 'auto' : 'smooth' });
  }
  // Véhicule et lieu partagés avec le bloc de prix de la page
  function share() { document.dispatchEvent(new CustomEvent('kn:car', { detail: { size: S.car, place: S.place, from: root.dataset.caRoot } })); }
  document.addEventListener('kn:car', function (e) {
    var d = e.detail || {};
    if (d.from === root.dataset.caRoot) return;
    if (C.cars[d.size]) S.car = d.size;
    if (d.place === 'domicile' || d.place === 'atelier') S.place = d.place;
    render();
  });

  root.addEventListener('change', function (e) {
    var el = e.target, grp = el.closest('[data-ca-group]');
    start();
    if (grp) {
      S[grp.dataset.caGroup] = el.value; S.alt = false; render();
      track('etape', { etape: grp.dataset.caGroup === 'int' ? 'interieur' : 'exterieur', valeur: el.value });
      var c = choice();
      if (c) { track('resultat', data(c)); if (!seen) { seen = true; reveal(); } }
    } else if (el.hasAttribute('data-ca-car')) { S.car = el.value; render(); share(); track('etape', { etape: 'vehicule', valeur: S.car }); }
    else if (el.hasAttribute('data-ca-place')) { S.place = el.value; render(); share(); track('lieu', { lieu: S.place }); }
    else if (el.hasAttribute('data-ca-oz')) { S.oz = el.checked; render(); track('etape', { etape: 'odeur', valeur: S.oz ? 'oui' : 'non' }); }
  });
  $('flip').addEventListener('click', function () { S.place = S.place === 'atelier' ? 'domicile' : 'atelier'; render(); share(); track('lieu', { lieu: S.place }); });
  $('swap').addEventListener('click', function () { S.alt = !S.alt; render(); var c = choice(); track('alternative', { formule: data(c).formule, alternative_choisie: S.alt ? 'oui' : 'retour' }); });
  $('cta').addEventListener('click', function () { var c = choice(); if (c) track('rdv', data(c)); });
  render();
})();
</script>
