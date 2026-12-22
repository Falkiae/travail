<?php
/**
 * Bloc « Grille de tarifs » : tous les prix du site sur une page.
 * En-tête (H1, pastilles), recherche de prix, barre de catégories collante,
 * bandeau de remise et une fiche par service (liste de prix, tableau par
 * véhicule ou tailles de tapis reprises du simulateur).
 */
require_once __DIR__ . '/_block_helpers.php';
require_once __DIR__ . '/_price_finder.php';

$pf = knPfData($block);
if (!$pf['sections']) return;
static $knPfCount = 0; $knPfCount++;
$uid = 'kpf' . $knPfCount;
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$booking = isset($booking_url) ? $booking_url : '#';
$phone = trim((string) ($block['phone'] ?? '')) !== '' ? (string) $block['phone'] : (isset($footer_phone) && $footer_phone !== '' ? $footer_phone : '+32 (0)4 55 13 84 19');
$phoneHref = 'tel:' . preg_replace('/[^+0-9]/', '', $phone);
$txt = function ($k, $def) use ($block) { $v = isset($block[$k]) ? trim((string) $block[$k]) : ''; return $v === '' ? $def : ($v === '-' ? '' : $v); };

$pills = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $txt('pills_text', "Paiement après la prestation\nDéplacement offert\n4,9/5 sur Google")))));
$sugg = array_values(array_filter(array_map('trim', explode(',', $txt('suggestions', 'canapé, SUV, tapis, céramique')))));

/** Bouton au style des boutons RDV du site. */
$btn = function ($label, $url, $extra = '') use ($e, $booking) {
    $u = trim((string) $url) === '' ? $booking : $url;
    return '<a class="kn-btn kn-rdv kpf__btn' . ($extra ? ' ' . $extra : '') . '" href="' . $e($u) . '">' . knRdvIco(18) . $e($label) . '</a>';
};
?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-pf'); ?>"<?php echo blockAnchor($block); ?> id="<?php echo $uid; ?>" data-kpf>
  <div class="container kn-pf__hero">
    <div class="kn-pf__intro">
      <?php if ($txt('eyebrow', 'Tarifs') !== ''): ?><span class="kn-eyebrow"><?php echo $e($txt('eyebrow', 'Tarifs')); ?></span><?php endif; ?>
      <?php if ($txt('h1', 'Nos tarifs') !== ''): ?><h1 class="kn-pf__h1"><?php echo $e($txt('h1', 'Nos tarifs')); ?></h1><?php endif; ?>
      <?php if ($txt('intro', '') !== ''): ?><p class="kn-pf__lead"><?php echo $e($txt('intro', '')); ?></p><?php endif; ?>
      <?php if ($pills): ?><ul class="kn-pf__trust"><?php foreach ($pills as $pl): ?><li><?php echo knIcon('check', array('size' => 15)); ?><?php echo $e(knReviewText($pl, isset($reviews) ? $reviews : null)); ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <div class="kn-pf__search" role="search">
      <label for="<?php echo $uid; ?>-q"><?php echo $e($txt('search_label', 'Trouver un prix')); ?></label>
      <div class="kn-pf__field" data-kpf-field>
        <svg class="kn-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        <input id="<?php echo $uid; ?>-q" type="search" placeholder="<?php echo $e($txt('search_placeholder', 'Ex. canapé 4 places, SUV, tapis…')); ?>" autocomplete="off" data-kpf-q>
        <button type="button" data-kpf-clear>Effacer</button>
      </div>
      <?php if ($sugg): ?><div class="kn-pf__sugg">Essayez : <?php foreach ($sugg as $s): ?><button type="button" data-kpf-sugg><?php echo $e($s); ?></button><?php endforeach; ?></div><?php endif; ?>
      <p class="kn-pf__result" aria-live="polite" data-kpf-result></p>
    </div>
  </div>

  <nav class="kn-pf__cats" aria-label="Catégories de prix" data-kpf-cats>
    <div class="container"><div class="kn-pf__track">
      <?php foreach ($pf['sections'] as $i => $s): ?>
      <a class="kn-pf__chip<?php echo $i === 0 ? ' is-active' : ''; ?>" href="#<?php echo $e($s['anchor']); ?>" data-kpf-chip="<?php echo $e($s['anchor']); ?>">
        <b><?php echo knIcon($s['icon'], array('size' => 17, 'fallback' => 'sparkles')); ?><?php echo $e($s['chip']); ?></b><?php if ($s['from'] !== ''): ?><small><?php echo $e($s['from']); ?></small><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div></div>
  </nav>

  <div class="container kn-pf__body">
    <?php if ($txt('promo_text', '**Plusieurs prestations ?** −10 % sur chaque prestation supplémentaire, dès la 2ᵉ, même si ce sont deux canapés ou un canapé et un tapis.') !== ''): ?>
    <p class="kn-pf__promo" data-kpf-promo><span class="kn-pf__pct"><?php echo $e($txt('promo_badge', '−10 %')); ?></span><span><?php echo knPfBold($txt('promo_text', '**Plusieurs prestations ?** −10 % sur chaque prestation supplémentaire, dès la 2ᵉ, même si ce sont deux canapés ou un canapé et un tapis.')); ?></span></p>
    <?php endif; ?>

    <?php foreach ($pf['sections'] as $s):
      $hasSwitch = $s['switch'][0] !== '' && $s['switch'][1] !== '' && $s['has_alt'];
      $cols = $s['columns'];
    ?>
    <section class="kn-pf__sheet" id="<?php echo $e($s['anchor']); ?>" data-kpf-sheet data-k="<?php echo $e($s['keywords']); ?>"<?php if ($cols): ?> data-cols="<?php echo $e(implode('|', $cols)); ?>"<?php endif; ?>>
      <div class="kn-pf__sheet-in">
        <div class="kn-pf__side">
          <span class="kn-pf__ico" aria-hidden="true"><?php echo knIcon($s['icon'], array('size' => 26, 'fallback' => 'sparkles')); ?></span>
          <h2 class="kn-pf__h2"><?php echo $e($s['title']); ?></h2>
          <?php if ($s['tags']): ?><div class="kn-pf__tags"><?php foreach ($s['tags'] as $t): ?><span class="kn-pf__tag<?php echo preg_match('/\bHT(VA)?\b/u', $t) ? ' kn-pf__tag--ht' : ''; ?>"><?php echo $e($t); ?></span><?php endforeach; ?></div><?php endif; ?>
          <?php if ($s['text'] !== ''): ?><p class="kn-pf__text"><?php echo $e($s['text']); ?></p><?php endif; ?>
          <div class="kn-pf__side-cta">
            <?php if ($s['cta_label'] !== ''): echo $btn($s['cta_label'], $s['cta_url']); endif; ?>
            <?php if ($s['more_label'] !== '' && $s['more_url'] !== ''): ?><a class="kn-pf__more" href="<?php echo $e($s['more_url']); ?>"><?php echo $e($s['more_label']); ?> →</a><?php endif; ?>
          </div>
        </div>
        <div class="kn-pf__prices">
          <?php if ($hasSwitch || $s['hint'] !== ''): ?>
          <div class="kn-pf__tools">
            <?php if ($hasSwitch): ?><div class="kn-pf__toggle" role="group" aria-label="<?php echo $e($s['title']); ?>" data-kpf-switch><button type="button" aria-pressed="true" data-v="0"><?php echo $e($s['switch'][0]); ?></button><button type="button" aria-pressed="false" data-v="1"><?php echo $e($s['switch'][1]); ?></button></div><?php endif; ?>
            <?php if ($s['hint'] !== ''): ?><span class="kn-pf__hint"><?php echo $e($s['hint']); ?></span><?php endif; ?>
          </div>
          <?php endif; ?>

          <?php if ($cols): ?>
          <div class="kn-pf__cols" role="group" aria-label="Type de véhicule" data-kpf-cols><?php foreach ($cols as $ci => $c): ?><button type="button" aria-pressed="<?php echo $ci === 0 ? 'true' : 'false'; ?>" data-c="<?php echo $ci; ?>"><?php echo $e($c); ?></button><?php endforeach; ?></div>
          <div class="kn-pf__tablewrap">
          <table class="kn-pf__table">
            <thead><tr><th scope="col"><?php echo $e($s['first_col']); ?></th><?php foreach ($cols as $c): ?><th scope="col"><?php echo $e($c); ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($s['rows'] as $r): ?>
              <tr data-kpf-row>
                <th scope="row"><?php echo $e($r['label']); ?><?php if ($r['badge'] !== ''): ?><span class="kn-pf__badge"><?php echo $e($r['badge']); ?></span><?php endif; ?><?php if ($r['detail'] !== ''): ?><small><?php echo $e($r['detail']); ?></small><?php endif; ?></th>
                <?php foreach ($cols as $ci => $c): ?><td class="kn-pf__c<?php echo $ci === 0 ? ' is-sel' : ''; ?>" data-c="<?php echo $ci; ?>"><?php echo knPfPriceHtml($r['prices'][$ci] ?? '', $hasSwitch ? ($r['alt'][$ci] ?? '') : null); ?></td><?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
          <?php else: ?>
          <ul class="kn-pf__rows">
            <?php foreach ($s['rows'] as $r): ?>
            <li class="kn-pf__row" data-kpf-row><span class="kn-pf__l"><?php echo $e($r['label']); ?><?php if ($r['badge'] !== ''): ?><span class="kn-pf__badge"><?php echo $e($r['badge']); ?></span><?php endif; ?><?php if ($r['detail'] !== ''): ?><small><?php echo $e($r['detail']); ?></small><?php endif; ?></span><span class="kn-pf__dots" aria-hidden="true"></span><span class="kn-pf__p"><?php echo knPfPriceHtml($r['prices'][0] ?? '', $hasSwitch ? ($r['alt'][0] ?? '') : null); ?></span></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>

          <?php if ($s['option_title'] !== '' || $s['option_text'] !== ''): ?>
          <p class="kn-pf__opt"><?php echo knIcon('wind', array('size' => 22)); ?><span><?php if ($s['option_title'] !== ''): ?><b><?php echo $e($s['option_title']); ?></b><?php echo $s['option_text'] !== '' ? ' · ' : ''; ?><?php endif; ?><?php echo $e($s['option_text']); ?></span><?php if ($s['option_price'] !== ''): ?><strong><?php echo $e($s['option_price']); ?></strong><?php endif; ?></p>
          <?php endif; ?>
          <?php if ($s['note'] !== ''): ?><p class="kn-pf__note"><svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span><?php echo $e($s['note']); ?></span></p><?php endif; ?>
        </div>
      </div>
      <?php if ($s['cta_label'] !== '' || ($s['more_label'] !== '' && $s['more_url'] !== '')): ?>
      <div class="kn-pf__bottom">
        <?php if ($s['cta_label'] !== ''): echo $btn($s['cta_label'], $s['cta_url'], 'kpf__btn--full'); endif; ?>
        <?php if ($s['more_label'] !== '' && $s['more_url'] !== ''): ?><a class="kn-pf__more" href="<?php echo $e($s['more_url']); ?>"><?php echo $e($s['more_label']); ?> →</a><?php endif; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <div class="kn-pf__empty" hidden data-kpf-empty>
      <p class="kn-pf__empty-title"><?php echo $e($txt('empty_title', 'Pas de prix pour')); ?> « <span data-kpf-eq></span> »</p>
      <p><?php echo $e($txt('empty_text', 'Dites-nous ce que vous souhaitez nettoyer : on vous répond avec un prix ferme.')); ?></p>
      <?php echo $btn($txt('empty_cta_label', 'Demander un devis'), $txt('empty_cta_url', '/contact')); ?>
      <p class="kn-pf__empty-tel">ou appelez le <a href="<?php echo $e($phoneHref); ?>"><?php echo $e($phone); ?></a></p>
    </div>
  </div>
</section>
<script>
(function () {
  var root = document.getElementById('<?php echo $uid; ?>');
  if (!root || root.dataset.init) return; root.dataset.init = '1';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var nav = document.querySelector('.kn-nav'), bar = root.querySelector('[data-kpf-cats]');
  var sheets = [].slice.call(root.querySelectorAll('[data-kpf-sheet]'));
  var chips = [].slice.call(root.querySelectorAll('[data-kpf-chip]'));
  var q = root.querySelector('[data-kpf-q]'), field = root.querySelector('[data-kpf-field]');
  var res = root.querySelector('[data-kpf-result]'), empty = root.querySelector('[data-kpf-empty]'), promo = root.querySelector('[data-kpf-promo]');
  // Bas du menu une fois arrivé : 0 quand il est caché (il se cache en descendant).
  function navBottom() {
    if (!nav || nav.classList.contains('kn-nav--hidden')) return 0;
    var ty = 0;
    try { var tf = getComputedStyle(nav).transform; if (tf && tf !== 'none') ty = new DOMMatrixReadOnly(tf).m42; } catch (e) {}
    return Math.max(0, nav.getBoundingClientRect().bottom - ty);
  }
  function offset() { return navBottom() + bar.offsetHeight + 14; }
  // En descendant, le menu se cache ; en remontant, il revient (le bandeau du haut, lui, a disparu).
  function stuckOffset(down) { return (down || !nav ? 0 : nav.offsetHeight) + bar.offsetHeight + 14; }
  function place() { bar.style.top = navBottom() + 'px'; root.style.setProperty('--kpf-offset', offset() + 'px'); }
  function goTo(el) {
    var down = el.getBoundingClientRect().top > offset();
    var y = el.getBoundingClientRect().top + window.scrollY - stuckOffset(down);
    window.scrollTo({ top: Math.max(0, y), behavior: reduce ? 'auto' : 'smooth' });
    // le bandeau du haut se replie pendant le défilement : petit recalage à l'arrivée
    var fixed = false;
    function fix() {
      if (fixed) return; fixed = true;
      var d = el.getBoundingClientRect().top - (navBottom() + bar.offsetHeight + 14);
      if (Math.abs(d) > 4) window.scrollBy({ top: d, behavior: reduce ? 'auto' : 'smooth' });
    }
    if ('onscrollend' in window) window.addEventListener('scrollend', fix, { once: true });
    setTimeout(fix, 1200);
  }
  chips.forEach(function (c) {
    c.addEventListener('click', function (ev) {
      var t = document.getElementById(c.dataset.kpfChip); if (!t || t.hidden) return;
      ev.preventDefault(); ev.stopPropagation(); goTo(t);
      if (history.replaceState) history.replaceState(null, '', '#' + c.dataset.kpfChip);
    });
  });

  // Choix « chez vous / atelier », « cire / céramique »…
  root.querySelectorAll('[data-kpf-switch]').forEach(function (g) {
    var sheet = g.closest('[data-kpf-sheet]');
    g.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      g.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      sheet.querySelectorAll('[data-kpf-v]').forEach(function (s) { s.hidden = s.dataset.kpfV !== b.dataset.v; });
    });
  });
  // Mobile : un véhicule à la fois
  function pickCol(sheet, c) {
    sheet.querySelectorAll('[data-kpf-cols] button').forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.c === String(c) ? 'true' : 'false'); });
    sheet.querySelectorAll('td[data-c]').forEach(function (td) { td.classList.toggle('is-sel', td.dataset.c === String(c)); });
  }
  root.querySelectorAll('[data-kpf-cols]').forEach(function (g) {
    var sheet = g.closest('[data-kpf-sheet]');
    g.addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (b) pickCol(sheet, b.dataset.c); });
  });

  // Recherche
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9²]+/g, ' '); }
  function filter() {
    var raw = q.value.trim(), words = norm(raw).split(' ').filter(function (w) { return w.length > 0; });
    var shown = 0;
    field.classList.toggle('has-value', raw !== '');
    sheets.forEach(function (s) {
      var key = norm(s.dataset.k + ' ' + s.querySelector('.kn-pf__h2').textContent);
      var all = !words.length || words.every(function (w) { return key.indexOf(w) > -1; });
      var any = false, rows = s.querySelectorAll('[data-kpf-row]');
      var cols = s.dataset.cols ? s.dataset.cols.split('|').map(norm) : [], col = -1;
      if (words.length && !all && cols.length) {
        col = cols.findIndex(function (c) { return words.some(function (w) { return w.length > 1 && c.indexOf(w) > -1; }); });
      }
      rows.forEach(function (r) {
        var hit = all || col > -1 || words.every(function (w) { return norm(r.textContent + ' ' + key).indexOf(w) > -1; });
        r.hidden = !hit; if (hit) any = true;
      });
      if (col > -1) pickCol(s, col);
      s.hidden = !any; if (any) shown++;
      var chip = root.querySelector('[data-kpf-chip="' + s.id + '"]');
      if (chip) chip.classList.toggle('is-off', !any);
    });
    empty.hidden = !(words.length && !shown);
    root.querySelector('[data-kpf-eq]').textContent = raw;
    res.textContent = words.length && shown ? (shown + (shown > 1 ? ' services correspondent' : ' service correspond') + ' à votre recherche') : '';
    if (promo) promo.hidden = words.length > 0;
    spy();
  }
  q.addEventListener('input', filter);
  root.querySelector('[data-kpf-clear]').addEventListener('click', function () { q.value = ''; filter(); q.focus(); });
  root.querySelectorAll('[data-kpf-sugg]').forEach(function (b) {
    b.addEventListener('click', function () {
      q.value = b.textContent; filter();
      var first = sheets.filter(function (s) { return !s.hidden; })[0]; if (first) goTo(first);
    });
  });
  q.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault();
    var first = sheets.filter(function (s) { return !s.hidden; })[0]; if (first) goTo(first);
  });

  // Catégorie active dans la barre
  var cur = null;
  function spy() {
    var line = offset() + 30, id = null;
    sheets.forEach(function (s) { if (!s.hidden && s.getBoundingClientRect().top <= line) id = s.id; });
    if (!id) { var f = sheets.filter(function (s) { return !s.hidden; })[0]; id = f ? f.id : null; }
    if (id === cur) return; cur = id;
    chips.forEach(function (c) {
      var on = c.dataset.kpfChip === id; c.classList.toggle('is-active', on);
      if (on) { var tr = c.parentNode, l = c.offsetLeft - 16; if (Math.abs(tr.scrollLeft - l) > 8) tr.scrollTo({ left: l, behavior: reduce ? 'auto' : 'smooth' }); }
    });
  }
  var ticking = false;
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(function () { ticking = false; place(); spy(); }); } }, { passive: true });
  window.addEventListener('resize', place);
  window.addEventListener('kn:nav', place);
  place(); spy();
  if (location.hash) { var t = document.getElementById(location.hash.slice(1)); if (t && root.contains(t)) setTimeout(function () { goTo(t); }, 60); }
})();
</script>
