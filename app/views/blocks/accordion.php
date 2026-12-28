<?php
require_once __DIR__ . '/_block_helpers.php';
$items = array();
if (isset($block['items']) && is_array($block['items'])) {
    $items = $block['items'];
}
// Map old 'question'/'answer' keys to 'q'/'a'
$normalized = array();
foreach ($items as $item) {
    $q = isset($item['q']) ? $item['q'] : (isset($item['question']) ? $item['question'] : '');
    $a = isset($item['a']) ? $item['a'] : (isset($item['answer']) ? $item['answer'] : '');
    $normalized[] = array('q' => $q, 'a' => $a);
}
// Présentation « titre à gauche, questions à droite »
$faqSplit = isset($block['layout']) && $block['layout'] === 'split';
?>
<section class="<?php echo blockClasses($block, 'white', $faqSplit ? 'kn-section--lg kn-faq2' : ''); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <?php if ($faqSplit): ?><div class="kn-faq2__grid"><div><?php endif; ?>
    <?php if (!empty($block['eyebrow'])): ?>
    <span class="kn-eyebrow"><?php echo htmlspecialchars($block['eyebrow']); ?></span>
    <?php endif; ?>
    <?php if (!empty($block['h2'])): ?>
    <h2 class="kn-section__title"><?php echo htmlspecialchars($block['h2']); ?></h2>
    <?php elseif (!empty($block['title'])): ?>
    <h2 class="kn-section__title"><?php echo htmlspecialchars($block['title']); ?></h2>
    <?php endif; ?>
    <?php if (!empty($block['intro'])): ?>
    <p class="kn-section__intro"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p>
    <?php endif; ?>
    <?php if ($faqSplit): ?></div><?php endif; ?>
    <div class="kn-accordion">
      <?php foreach ($normalized as $faqI => $faq): ?>
      <details class="kn-accordion__item"<?php echo $faqSplit && $faqI === 0 ? ' open' : ''; ?>>
        <summary class="kn-accordion__q"><?php echo $faqSplit ? '<span>' . knTitle($faq['q']) . '</span>' : htmlspecialchars($faq['q']); ?></summary>
        <div class="kn-accordion__a"><p><?php echo htmlspecialchars($faq['a']); ?></p></div>
      </details>
      <?php endforeach; ?>
    </div>
    <?php if ($faqSplit): ?></div><?php endif; ?>
  </div>
</section>
<?php /* FAQPage : générée une seule fois par page (toutes les FAQ fusionnées) par App\Core\StructuredData. */ ?>
