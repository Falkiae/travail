<?php
require_once __DIR__ . '/_block_helpers.php';
/*
 * Fourchette de prix indicative (prestation sur devis) : montants, repère bas → haut,
 * mention avec astérisque et ce qui fait varier le prix.
 */
$prMin  = trim((string) ($block['price_min'] ?? ''));
$prMax  = trim((string) ($block['price_max'] ?? ''));
$prNote = trim((string) ($block['note'] ?? ''));
$prRows = array();
foreach (isset($block['factors']) && is_array($block['factors']) ? $block['factors'] : array() as $f) {
    if (is_array($f) && trim((string) ($f['title'] ?? '') . ($f['text'] ?? '')) !== '') $prRows[] = $f;
}
$prText = $prMin !== '' && $prMax !== '' ? $prMin . ' à ' . $prMax : ($prMin !== '' ? 'dès ' . $prMin : ($prMax !== '' ? 'jusqu\'à ' . $prMax : ''));
?>
<section class="<?php echo blockClasses($block, 'rose', 'kn-section--lg kn-range'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <div class="kn-range__grid<?php echo $prRows ? '' : ' kn-range__grid--solo'; ?>">
      <div>
        <?php if (!empty($block['eyebrow'])): ?><span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span><?php endif; ?>
        <?php if (!empty($block['h2'])): ?><h2 class="kn-section__title"><?php echo knTitle($block['h2']); ?></h2><?php endif; ?>
        <?php if ($prText !== ''): ?>
        <p class="kn-range__price"><?php echo htmlspecialchars($prText); ?>&nbsp;€<?php if ($prNote !== ''): ?><sup>*</sup><?php endif; ?></p>
        <?php endif; ?>
        <?php if (!empty($block['scale_min']) || !empty($block['scale_max'])): ?>
        <div class="kn-range__scale"><span><?php echo htmlspecialchars((string) ($block['scale_min'] ?? '')); ?></span><span><?php echo htmlspecialchars((string) ($block['scale_max'] ?? '')); ?></span></div>
        <?php endif; ?>
        <?php if ($prNote !== ''): ?><p class="kn-range__note">*&nbsp;<?php echo nl2br(htmlspecialchars($prNote)); ?></p><?php endif; ?>
        <?php if (!empty($block['strong'])): ?><p class="kn-range__strong"><?php echo htmlspecialchars($block['strong']); ?></p><?php endif; ?>
      </div>
      <?php if ($prRows): ?>
      <dl class="kn-range__rows">
        <?php foreach ($prRows as $f): ?>
        <div><dt><?php echo htmlspecialchars((string) ($f['title'] ?? '')); ?></dt><dd><?php echo htmlspecialchars((string) ($f['text'] ?? '')); ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>
    </div>
  </div>
</section>
