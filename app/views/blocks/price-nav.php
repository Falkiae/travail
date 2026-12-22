<?php
require_once __DIR__ . '/_block_helpers.php';
$pnItems = array();
foreach ((isset($block['items']) && is_array($block['items']) ? $block['items'] : array()) as $it) {
    if (!is_array($it) || trim((string) ($it['label'] ?? '')) === '' || trim((string) ($it['anchor'] ?? '')) === '') continue;
    $pnItems[] = array(
        'anchor' => trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $it['anchor'])), '-'),
        'label'  => (string) $it['label'],
        'price'  => (string) ($it['price'] ?? ''),
        'icon'   => (string) ($it['icon'] ?? ''),
    );
}
if (!$pnItems) return;
static $knPnCount = 0; $knPnCount++;
$pnPills = isset($block['pills']) && is_array($block['pills']) ? $block['pills'] : array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($block['pills_text'] ?? '')))));
$pnTitle = isset($block['title']) && trim((string) $block['title']) !== '' ? (string) $block['title'] : 'Je cherche le prix pour…';
?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-pnav'); ?>"<?php echo blockAnchor($block); ?> data-pnav>
  <div class="container">
    <?php if (!empty($block['h1'])): ?>
    <header class="kn-pnav__head">
      <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
      <h1 class="kn-pnav__h1"><?php echo htmlspecialchars($block['h1']); ?></h1>
      <?php if (!empty($block['intro'])): ?><p class="kn-pnav__intro"><?php echo htmlspecialchars($block['intro']); ?></p><?php endif; ?>
      <?php if ($pnPills): ?><ul class="kn-pnav__pills"><?php foreach ($pnPills as $pl): ?><li><?php echo knIcon('check', array('size' => 14)); ?><?php echo htmlspecialchars(knReviewText($pl, isset($reviews) ? $reviews : null)); ?></li><?php endforeach; ?></ul><?php endif; ?>
    </header>
    <?php endif; ?>
    <p class="kn-pnav__title"><?php echo htmlspecialchars($pnTitle); ?></p>
    <nav class="kn-pnav__grid" aria-label="Aller aux tarifs d'une prestation">
      <?php foreach ($pnItems as $i => $it): ?>
      <a class="kn-pnav__tile" href="#<?php echo htmlspecialchars($it['anchor']); ?>" style="--d:<?php echo $i * 50; ?>ms">
        <span class="kn-pnav__ico" aria-hidden="true"><?php echo knIcon($it['icon'] !== '' ? $it['icon'] : 'sparkles', array('size' => 24, 'fallback' => 'sparkles')); ?></span>
        <span class="kn-pnav__txt"><strong><?php echo htmlspecialchars($it['label']); ?></strong><?php if ($it['price'] !== ''): ?><small><?php echo htmlspecialchars($it['price']); ?></small><?php endif; ?></span>
        <span class="kn-pnav__cta">Voir les prix <span class="kn-pnav__arrow" aria-hidden="true">↓</span></span>
      </a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>
<div class="kn-pnav-bar" data-pnav-bar aria-hidden="true">
  <div class="container"><div class="kn-pnav-bar__track">
    <?php foreach ($pnItems as $it): ?>
    <a class="kn-pnav-bar__pill" href="#<?php echo htmlspecialchars($it['anchor']); ?>" tabindex="-1" data-pnav-link="<?php echo htmlspecialchars($it['anchor']); ?>"><?php echo htmlspecialchars($it['label']); ?></a>
    <?php endforeach; ?>
  </div></div>
</div>
<script>
(function () {
  var root = document.querySelectorAll('[data-pnav]')[<?php echo $knPnCount - 1; ?>], bar = root && root.nextElementSibling;
  if (!root || !bar || bar.dataset.init) return; bar.dataset.init = '1';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var nav = document.querySelector('.kn-nav');
  // Bas du menu une fois arrivé (le menu glisse quand il se cache ou revient).
  function navH() {
    if (!nav) return 0;
    if (nav.classList.contains('kn-nav--hidden')) return 0;
    var ty = 0;
    try { var tf = getComputedStyle(nav).transform; if (tf && tf !== 'none') ty = new DOMMatrixReadOnly(tf).m42; } catch (e) {}
    return nav.getBoundingClientRect().bottom - ty;
  }
  var links = [].slice.call(bar.querySelectorAll('[data-pnav-link]'));
  function go(e) {
    var id = this.getAttribute('href').slice(1), t = document.getElementById(id);
    if (!t) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var y = t.getBoundingClientRect().top + window.scrollY - Math.max(0, navH()) - bar.offsetHeight - 8;
    window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
    if (history.replaceState) history.replaceState(null, '', '#' + id);
  }
  [].forEach.call(root.querySelectorAll('a[href^="#"]'), function (a) { a.addEventListener('click', go); });
  links.forEach(function (a) { a.addEventListener('click', go); });
  var ticking = false;
  function update() {
    ticking = false;
    var top = Math.max(0, navH());
    bar.style.top = top + 'px';
    var show = root.getBoundingClientRect().bottom < top;
    bar.classList.toggle('is-visible', show);
    bar.setAttribute('aria-hidden', show ? 'false' : 'true');
    links.forEach(function (a) { a.tabIndex = show ? 0 : -1; });
    var line = top + bar.offsetHeight + 40, active = -1;
    links.forEach(function (a, i) { var t = document.getElementById(a.dataset.pnavLink); if (t && t.getBoundingClientRect().top <= line) active = i; });
    links.forEach(function (a, i) { a.classList.toggle('is-active', i === active); });
    if (active >= 0 && show) {
      var a = links[active], tr = a.parentNode;
      var l = a.offsetLeft - tr.clientWidth / 2 + a.offsetWidth / 2;
      if (Math.abs(tr.scrollLeft - l) > 30) tr.scrollTo({ left: l, behavior: reduce ? 'auto' : 'smooth' });
    }
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  window.addEventListener('resize', update);
  window.addEventListener('kn:nav', update);
  update();
})();
</script>
