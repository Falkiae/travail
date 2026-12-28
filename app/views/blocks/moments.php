<?php
require_once __DIR__ . '/_block_helpers.php';
/* Les bons moments (saisons, occasions) : deux à quatre colonnes courtes. */
$moItems = array();
foreach (isset($block['items']) && is_array($block['items']) ? $block['items'] : array() as $it) {
    if (is_array($it) && trim((string) ($it['title'] ?? '')) !== '') $moItems[] = $it;
}
?>
<section class="<?php echo blockClasses($block, 'white', 'kn-section--lg kn-moments'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
    <?php if (!empty($block['h2'])): ?><h2 class="kn-section__title"><?php echo knTitle($block['h2']); ?></h2><?php endif; ?>
    <?php if (!empty($block['intro'])): ?><p class="kn-lg__lead"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p><?php endif; ?>
    <ul class="kn-moments__grid kn-moments__grid--<?php echo min(4, max(1, count($moItems))); ?>">
      <?php foreach ($moItems as $it): ?>
      <li>
        <?php if (trim((string) ($it['when'] ?? '')) !== ''): ?><span class="kn-moments__when"><?php echo htmlspecialchars($it['when']); ?></span><?php endif; ?>
        <h3><?php echo htmlspecialchars($it['title']); ?></h3>
        <?php if (trim((string) ($it['text'] ?? '')) !== ''): ?><p><?php echo htmlspecialchars($it['text']); ?></p><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
