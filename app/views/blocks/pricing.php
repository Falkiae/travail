<?php
require_once __DIR__ . '/_block_helpers.php';

$bg     = isset($block['bg']) ? $block['bg'] : 'white';
$isDark = ($bg === 'blue' || $bg === 'night');
$isRose = ($bg === 'rose');

$sectionClass  = blockClasses($block, 'white', 'kn-pricing');
$eyebrowColor  = $isDark ? 'var(--kn-rose-mid)' : ($isRose ? 'var(--kn-rose-600)' : 'var(--kn-blue-600)');
$headingColor  = $isDark ? 'var(--kn-white)'  : 'var(--kn-night)';

$defaultItems = [
    ['image_url' => '', 'label' => '1 à 3 places', 'price' => '99€', 'cta_url' => '#', 'cta_text' => 'Réserver'],
    ['image_url' => '', 'label' => '4 à 5 places', 'price' => '140€', 'cta_url' => '#', 'cta_text' => 'Réserver'],
    ['image_url' => '', 'label' => '6 à 8 places', 'price' => '170€', 'cta_url' => '#', 'cta_text' => 'Réserver'],
    ['image_url' => '', 'label' => '8 places et +', 'price' => '200€', 'cta_url' => '#', 'cta_text' => 'Réserver'],
];
$items = isset($block['items']) && is_array($block['items']) && count($block['items']) ? $block['items'] : $defaultItems;

// Mise en page « détaillée » (option du bloc) : titre et intro côte à côte, durée et carte mise en avant,
// bande « compris / séchage / après le clic », garanties + bouton ; sur mobile, offres en lignes compactes.
$detail = isset($block['layout']) && $block['layout'] === 'detail';
if ($detail) $sectionClass .= ' kn-pricing--detail';
$prLines = function ($v) {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $v)), 'strlen'));
};
$prRich = function ($v) { // texte court : gras et retours à la ligne autorisés
    return nl2br(strip_tags((string) $v, '<b><strong><em>'));
};
$included = $detail ? $prLines(isset($block['included']) ? $block['included'] : '') : array();
$trust    = $detail ? $prLines(isset($block['trust']) ? $block['trust'] : '') : array();
$hasFacts = $detail && ($included || !empty($block['drying']) || !empty($block['after_text']));
$ctaUrl   = $detail && !empty($block['cta_url']) ? $block['cta_url'] : '';
$clockIco = '<svg class="kn-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
$tickIco  = '<svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
?>
<section class="<?php echo $sectionClass; ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <?php if ($detail): ?><div class="kn-pricing__head"><div><?php endif; ?>
    <?php if (!empty($block['eyebrow'])): ?>
    <span class="kn-eyebrow" style="color:<?php echo $eyebrowColor; ?>;"><?php echo $block['eyebrow']; ?></span>
    <?php endif; ?>
    <?php if (!empty($block['h2'])): ?>
    <h2 class="kn-section__title" style="color:<?php echo $headingColor; ?>;"><?php echo $block['h2']; ?></h2>
    <?php endif; ?>
    <?php if ($detail): ?></div><?php endif; ?>
    <?php if (!empty($block['intro'])): ?>
    <p class="kn-pricing__intro" style="<?php echo $isDark ? 'color:rgba(255,255,255,.75);' : ''; ?>"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p>
    <?php endif; ?>
    <?php if ($detail): ?></div><?php endif; ?>
    <div class="kn-pricing__grid">
      <?php foreach ($items as $item): ?>
      <div class="kn-pricing-card <?php echo $isDark ? 'kn-pricing-card--dark' : ''; ?><?php echo !empty($item['featured']) ? ' kn-pricing-card--featured' : ''; ?>">
        <?php if (!empty($item['image_url'])): ?>
        <div class="kn-pricing-card__img">
          <?php echo knImage($item['image_url'], isset($item['label']) ? $item['label'] : '', ['imgSizes' => '(max-width:768px) 100vw, 33vw']); ?>
        </div>
        <?php endif; ?>
        <div class="kn-pricing-card__body">
          <p class="kn-pricing-card__label"><?php echo htmlspecialchars(isset($item['label']) ? $item['label'] : ''); ?></p>
          <p class="kn-pricing-card__price"><?php echo htmlspecialchars(isset($item['price']) ? $item['price'] : ''); ?></p>
          <?php if (!empty($item['duration'])): ?>
          <p class="kn-pricing-card__dur"><?php echo $clockIco; ?><span><?php echo htmlspecialchars($item['duration']); ?></span></p>
          <?php endif; ?>
          <?php if (!empty($item['cta_url'])): ?>
          <?php $prRdv = knIsRdv($item['cta_url'], (isset($booking_url) ? $booking_url : '#')); ?>
          <a href="<?php echo htmlspecialchars($item['cta_url']); ?>" class="kn-btn<?php echo $prRdv ? ' kn-rdv' : ''; ?>"<?php if ($detail): ?> aria-label="<?php echo htmlspecialchars(trim((isset($item['cta_text']) && $item['cta_text'] ? $item['cta_text'] : 'Réserver') . ' : ' . (isset($item['label']) ? trim($item['label']) : '') . (isset($item['price']) && $item['price'] !== '' ? ', ' . $item['price'] : ''))); ?>"<?php endif; ?>>
            <?php if ($prRdv) echo knRdvIco(16); ?>
            <?php echo htmlspecialchars(isset($item['cta_text']) && $item['cta_text'] ? $item['cta_text'] : 'Réserver'); ?>
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($hasFacts): ?>
    <div class="kn-pricing__facts">
      <?php if ($included): ?>
      <div class="kn-pricing__fact">
        <span class="kn-pricing__fact-title"><?php echo htmlspecialchars(!empty($block['included_title']) ? $block['included_title'] : 'Compris dans chaque nettoyage'); ?></span>
        <ul class="kn-pricing__ticks">
          <?php foreach ($included as $line): ?><li><?php echo $tickIco; ?><span><?php echo htmlspecialchars($line); ?></span></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?php if (!empty($block['drying'])): ?>
      <div class="kn-pricing__fact">
        <span class="kn-pricing__fact-title"><?php echo htmlspecialchars(!empty($block['drying_title']) ? $block['drying_title'] : 'Séchage'); ?></span>
        <span class="kn-pricing__fact-big"><?php echo htmlspecialchars($block['drying']); ?></span>
        <?php if (!empty($block['drying_sub'])): ?><span class="kn-pricing__fact-sub"><?php echo htmlspecialchars($block['drying_sub']); ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if (!empty($block['after_text'])): ?>
      <div class="kn-pricing__fact">
        <span class="kn-pricing__fact-title"><?php echo htmlspecialchars(!empty($block['after_title']) ? $block['after_title'] : 'Après votre clic'); ?></span>
        <p class="kn-pricing__fact-text"><?php echo $prRich($block['after_text']); ?></p>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($trust || $ctaUrl): ?>
    <div class="kn-pricing__foot">
      <?php if ($trust): ?>
      <ul class="kn-pricing__trust">
        <?php foreach ($trust as $line): ?><li><?php echo $tickIco; ?><span><?php echo htmlspecialchars($line); ?></span></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($ctaUrl): ?>
      <?php $prFootRdv = knIsRdv($ctaUrl, (isset($booking_url) ? $booking_url : '#')); ?>
      <a href="<?php echo htmlspecialchars($ctaUrl); ?>" class="kn-btn kn-pricing__cta<?php echo $prFootRdv ? ' kn-rdv' : ''; ?>">
        <?php if ($prFootRdv) echo knRdvIco(16); ?>
        <?php echo htmlspecialchars(!empty($block['cta_label']) ? $block['cta_label'] : 'Prendre RDV en 2 min'); ?>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($block['note'])): ?>
    <p class="kn-pricing__note" style="<?php echo $isDark ? 'color:rgba(255,255,255,.5);' : ''; ?>"><?php echo nl2br(htmlspecialchars($block['note'])); ?></p>
    <?php endif; ?>
  </div>
</section>
