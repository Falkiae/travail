<?php
require_once __DIR__ . '/_block_helpers.php';
/* Texte court à gauche (zone desservie, contexte), liens vers d'autres pages à droite. */
$tlLinks = array();
foreach (isset($block['links']) && is_array($block['links']) ? $block['links'] : array() as $l) {
    if (is_array($l) && trim((string) ($l['label'] ?? '')) !== '' && trim((string) ($l['url'] ?? '')) !== '') $tlLinks[] = $l;
}
$tlParas = array_values(array_filter(array_map('trim', preg_split('/(?:\r\n|\r|\n)\s*(?:\r\n|\r|\n)/', (string) ($block['body'] ?? ''))), 'strlen'));
?>
<section class="<?php echo blockClasses($block, 'white', 'kn-section--lg kn-tl'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <div class="kn-tl__grid<?php echo $tlLinks ? '' : ' kn-tl__grid--solo'; ?>">
      <div>
        <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
        <?php if (!empty($block['h2'])): ?><h2 class="kn-section__title"><?php echo knTitle($block['h2']); ?></h2><?php endif; ?>
        <?php foreach ($tlParas as $p): ?><p><?php echo nl2br(htmlspecialchars($p)); ?></p><?php endforeach; ?>
      </div>
      <?php if ($tlLinks): ?>
      <nav class="kn-tl__links" aria-label="<?php echo htmlspecialchars(!empty($block['links_label']) ? $block['links_label'] : 'Voir aussi'); ?>">
        <?php foreach ($tlLinks as $l): ?><a href="<?php echo htmlspecialchars(trim($l['url'])); ?>"><span><?php echo htmlspecialchars($l['label']); ?></span><span aria-hidden="true">&#8594;</span></a><?php endforeach; ?>
      </nav>
      <?php endif; ?>
    </div>
  </div>
</section>
