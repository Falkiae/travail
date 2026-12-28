<?php
require_once __DIR__ . '/_block_helpers.php';
/*
 * Prestation zone par zone : une photo avec des repères numérotés et sa liste, puis une
 * deuxième liste (avec ou sans photo). Sur téléphone, les listes se replient.
 */
$zpRows = function ($key) use ($block) {
    $out = array();
    foreach (isset($block[$key]) && is_array($block[$key]) ? $block[$key] : array() as $r) {
        if (is_array($r) && trim((string) ($r['title'] ?? '')) !== '') $out[] = $r;
    }
    return $out;
};
// Position d'un repère : « gauche,haut » en pour cent de la photo
$zpPos = function ($r) {
    if (!preg_match('/^\s*(\d{1,3}(?:[.,]\d+)?)\s*[;,\s]\s*(\d{1,3}(?:\.\d+)?)\s*$/', (string) ($r['pos'] ?? ''), $m)) return null;
    return array(min(100, (float) str_replace(',', '.', $m[1])), min(100, (float) $m[2]));
};
$zp1 = $zpRows('items1');
$zp2 = $zpRows('items2');
$zpImg1 = trim((string) ($block['image_url'] ?? ''));
$zpImg2 = trim((string) ($block['image2_url'] ?? ''));
$zpList = function ($rows, $start) {
    $h = '<ol class="kn-zp__list" start="' . $start . '">';
    foreach ($rows as $i => $r) {
        $h .= '<li><span class="kn-zp__num" aria-hidden="true">' . ($start + $i) . '</span><div><b>' . htmlspecialchars((string) $r['title']) . '</b>'
            . (trim((string) ($r['text'] ?? '')) !== '' ? '<span>' . htmlspecialchars((string) $r['text']) . '</span>' : '') . '</div></li>';
    }
    return $h . '</ol>';
};
$zpId = 'kn-zp-' . (isset($__block_index) ? (int) $__block_index : 0);
$zpDots = '';
if ($zpImg1 !== '') foreach ($zp1 as $i => $r) {
    $xy = $zpPos($r);
    if ($xy) $zpDots .= '<span class="kn-zp__dot" aria-hidden="true" style="left:' . $xy[0] . '%;top:' . $xy[1] . '%">' . ($i + 1) . '</span>';
}
?>
<section class="<?php echo blockClasses($block, 'white', 'kn-section--lg kn-zp'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container" id="<?php echo $zpId; ?>">
    <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
    <?php if (!empty($block['h2'])): ?><h2 class="kn-section__title"><?php echo knTitle($block['h2']); ?></h2><?php endif; ?>
    <?php if (!empty($block['intro'])): ?><p class="kn-lg__lead"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p><?php endif; ?>
    <?php if ($zp1): ?>
    <div class="kn-zp__row<?php echo $zpImg1 === '' ? ' kn-zp__row--nophoto' : ''; ?>">
      <?php if ($zpImg1 !== ''): ?>
      <figure class="kn-zp__photo"><?php echo knImage($zpImg1, (string) ($block['image_alt'] ?? ''), array('imgSizes' => '(max-width: 900px) 100vw, 580px')); ?><?php echo $zpDots; ?></figure>
      <?php endif; ?>
      <details class="kn-zp__part" open>
        <summary><h3><?php echo htmlspecialchars((string) ($block['list1_title'] ?? '')); ?></h3></summary>
        <?php echo $zpList($zp1, 1); ?>
      </details>
    </div>
    <?php endif; ?>
    <?php if ($zp2): ?>
    <div class="kn-zp__row kn-zp__row--alt<?php echo $zpImg2 === '' ? ' kn-zp__row--nophoto' : ''; ?>">
      <details class="kn-zp__part" open data-zp-fold>
        <summary><h3><?php echo htmlspecialchars((string) ($block['list2_title'] ?? '')); ?></h3></summary>
        <?php echo $zpList($zp2, count($zp1) + 1); ?>
      </details>
      <?php if ($zpImg2 !== ''): ?>
      <figure class="kn-zp__photo kn-zp__photo--2"><?php echo knImage($zpImg2, (string) ($block['image2_alt'] ?? ''), array('imgSizes' => '(max-width: 900px) 100vw, 580px')); ?></figure>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <script>
  // Téléphone : la deuxième liste démarre repliée. Grand écran : tout reste ouvert.
  (function () {
    var root = document.getElementById('<?php echo $zpId; ?>');
    if (!root || !window.matchMedia) return;
    var mq = window.matchMedia('(max-width: 900px)');
    function apply() {
      root.querySelectorAll('.kn-zp__part').forEach(function (d) { d.open = mq.matches ? !d.hasAttribute('data-zp-fold') : true; });
      root.querySelectorAll('summary').forEach(function (s) { s.tabIndex = mq.matches ? 0 : -1; });
    }
    apply();
    if (mq.addEventListener) mq.addEventListener('change', apply);
    root.addEventListener('click', function (ev) { if (!mq.matches && ev.target.closest('summary')) ev.preventDefault(); });
  })();
  </script>
</section>
