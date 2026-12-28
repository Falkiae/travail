<?php
require_once __DIR__ . '/_block_helpers.php';
/*
 * Cartes avec liste à coches : formules (bouton qui ouvre le devis avec le bon choix coché),
 * lieux d'intervention (rubrique du bas avec icônes)… Une carte peut être mise en avant.
 */
$booking_url = isset($booking_url) ? $booking_url : '#';
$lcLines = function ($raw) {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $raw)), 'strlen'));
};
$lcCards = array();
foreach (isset($block['cards']) && is_array($block['cards']) ? $block['cards'] : array() as $c) {
    if (is_array($c) && trim((string) ($c['title'] ?? '')) !== '') $lcCards[] = $c;
}
$lcCols = min(4, max(1, count($lcCards)));
?>
<section class="<?php echo blockClasses($block, 'white', 'kn-section--lg kn-lc'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
    <?php if (!empty($block['h2'])): ?><h2 class="kn-section__title"><?php echo knTitle($block['h2']); ?></h2><?php endif; ?>
    <?php if (!empty($block['intro'])): ?><p class="kn-lg__lead"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p><?php endif; ?>
    <div class="kn-lc__grid kn-lc__grid--<?php echo $lcCols; ?>">
      <?php foreach ($lcCards as $c):
        $main    = !empty($c['highlight']);
        $lines   = $lcLines($c['lines'] ?? '');
        $foot    = $lcLines($c['foot_lines'] ?? '');
        $btn     = trim((string) ($c['btn_label'] ?? ''));
        $btnUrl  = trim((string) ($c['btn_url'] ?? '')) !== '' ? trim((string) $c['btn_url']) : $booking_url;
      ?>
      <article class="kn-lc__card<?php echo $main ? ' is-main' : ''; ?><?php echo $btn !== '' ? ' has-btn' : ''; ?>">
        <h3><?php echo htmlspecialchars($c['title']); ?></h3>
        <?php if (trim((string) ($c['text'] ?? '')) !== ''): ?><p class="kn-lc__text"><?php echo nl2br(htmlspecialchars(trim($c['text']))); ?></p><?php endif; ?>
        <?php if ($lines): ?>
        <ul class="kn-lc__ticks">
          <?php foreach ($lines as $l): ?><li><?php echo knIcon('check', array('size' => 17)); ?><span><?php echo htmlspecialchars($l); ?></span></li><?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($foot): ?>
        <div class="kn-lc__foot">
          <?php if (trim((string) ($c['foot_title'] ?? '')) !== ''): ?><b><?php echo htmlspecialchars($c['foot_title']); ?></b><?php endif; ?>
          <ul>
            <?php foreach ($foot as $l):
              $p = array_map('trim', explode('|', $l, 2));
              if (count($p) < 2) array_unshift($p, '');
              if ($p[1] === '') continue;
            ?><li><?php echo knIcon($p[0], array('size' => 18)); ?><span><?php echo htmlspecialchars($p[1]); ?></span></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
        <?php if ($btn !== ''): ?>
        <a class="kn-btn kn-lc__btn<?php echo knCtaClass($btnUrl, $booking_url); ?>" href="<?php echo htmlspecialchars($btnUrl); ?>"<?php echo knPickAttr($c['pick'] ?? ''); ?>><?php echo knCtaIco($btnUrl, $booking_url, 17); ?><span><?php echo htmlspecialchars($btn); ?></span></a>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
