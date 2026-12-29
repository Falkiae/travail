<?php
require_once __DIR__ . '/_block_helpers.php';
$booking_url = isset($booking_url) ? $booking_url : '#';

$bg = isset($block['bg']) ? $block['bg'] : 'cream';
if (!in_array($bg, ['white','alt','blue','night','cream','rose'], true)) $bg = 'cream';
$visualType   = isset($block['visual_type']) ? $block['visual_type'] : 'photo';
$isVideoBg    = ($visualType === 'video_bg');
$isDark = ($bg === 'blue' || $bg === 'night' || $isVideoBg);
$isFirstBlock = (isset($__block_index) && $__block_index === 0);
$heroExtra    = 'kn-hero' . ($isVideoBg ? ' kn-hero--video-bg' : '') . ($isFirstBlock ? ' kn-hero--under-nav' : '');
$sectionClass = blockClasses($block, 'cream', $heroExtra);
$gridClass    = gridClasses($block, '1-1');

$isRose = ($bg === 'rose');
$eyebrowColor = $isDark ? 'var(--kn-rose-mid)' : ($isRose ? 'var(--kn-rose-600)' : 'var(--kn-blue-600)');
$h1Color      = $isDark ? 'var(--kn-white)'  : 'var(--kn-night)';
$proofColor   = $isDark ? 'rgba(255,255,255,.7)' : 'var(--kn-muted)';

$pillClassMap = [
    'white'  => $isDark ? 'kn-pill--white' : 'kn-pill--blue',
    'night'  => 'kn-pill--night',
    'blue'   => 'kn-pill--blue',
    'cream'  => 'kn-pill--cream',
    'rose'   => 'kn-pill--rose',
    // Alias hérité : du contenu déjà enregistré référence encore "yellow",
    // qui a toujours rendu du rose (jamais du jaune) — conservé pour ne
    // pas casser ces pastilles existantes.
    'yellow' => 'kn-pill--rose',
];
$defaultPills = [
    ['icon' => 'check',  'text' => 'À domicile',     'style' => 'white'],
    ['icon' => 'shield', 'text' => 'Garantie',       'style' => 'yellow'],
    ['icon' => 'zap',    'text' => 'Devis en 2 min', 'style' => 'night'],
];
$rawPills = isset($block['pills']) && is_array($block['pills']) ? $block['pills'] : $defaultPills;

// Question à choix (page de devis) : le choix est repris dans le formulaire plus bas
$heroChoices = array();
foreach (isset($block['choices']) && is_array($block['choices']) ? $block['choices'] : array() as $c) {
    if (is_array($c) && trim((string) ($c['label'] ?? '')) !== '' && knPickAttr($c['pick'] ?? '') !== '') $heroChoices[] = $c;
}
if ($heroChoices) $sectionClass .= ' kn-hero--pick';
$heroPosMap = array('top' => 'center top', 'bottom' => 'center bottom', 'left' => 'left center', 'right' => 'right center', 'bottom-left' => 'left bottom', 'bottom-right' => 'right bottom');
$heroImgPos = isset($block['image_pos'], $heroPosMap[$block['image_pos']]) ? 'object-position:' . $heroPosMap[$block['image_pos']] : '';
if ($heroChoices) $heroImgPos = 'height:100%' . ($heroImgPos !== '' ? ';' . $heroImgPos : '');
?>
<section class="<?php echo $sectionClass; ?>">
  <?php if ($isVideoBg && !empty($block['video_bg_url'])): ?>
  <?php echo knVideo(array('src' => $block['video_bg_url'], 'webm' => $block['video_bg_webm_url'] ?? '', 'poster' => $block['video_bg_poster_url'] ?? '', 'class' => 'kn-hero__bg-video', 'autoplay' => true, 'muted' => true, 'loop' => true, 'hidden' => true)); ?>
  <?php endif; ?>
  <div class="container">
    <div class="<?php echo $gridClass; ?>">
      <div class="kn-hero__content">
        <span class="kn-eyebrow" style="color:<?php echo $eyebrowColor; ?>;">
          <?php echo isset($block['eyebrow']) ? $block['eyebrow'] : 'CANAPÉ · VOITURE · MATELAS — À DOMICILE'; ?>
        </span>
        <h1 class="kn-hero__heading" style="color:<?php echo $h1Color; ?>;">
          <?php echo isset($block['h1']) ? $block['h1'] : 'Nettoyage à domicile de canapé, matelas et voitures.'; ?>
        </h1>
        <?php if (!empty($block['body'])): ?>
        <p class="kn-hero__body"><?php echo knReviewText($block['body'], isset($reviews) ? $reviews : null); ?></p>
        <?php endif; ?>
        <?php if ($rawPills || !$heroChoices): ?>
        <div class="kn-hero__pills">
          <?php foreach ($rawPills as $pill):
            $pillText  = is_array($pill) ? (isset($pill['text'])  ? $pill['text']  : '') : $pill;
            $pillStyle = is_array($pill) ? (isset($pill['style']) ? $pill['style'] : 'white') : 'white';
            $pillCls   = isset($pillClassMap[$pillStyle]) ? $pillClassMap[$pillStyle] : 'kn-pill--blue';
            $pillIcon  = is_array($pill) && isset($pill['icon']) ? $pill['icon'] : '';
            // Contenu ancien : l'icône était collée au début du libellé
            if ($pillIcon === '' && preg_match('/^(\S+)\s+(.+)$/u', $pillText, $pm) && knIconName($pm[1]) !== '') {
                $pillIcon = $pm[1];
                $pillText = $pm[2];
            }
          ?>
          <span class="kn-pill <?php echo $pillCls; ?>"><?php echo knIcon($pillIcon, array('size' => 15, 'class' => 'kn-icon--pill')); ?><?php echo htmlspecialchars(knReviewText($pillText, isset($reviews) ? $reviews : null)); ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($heroChoices): ?>
        <div class="kn-hero__pick" role="group"<?php echo !empty($block['choices_title']) ? ' aria-label="' . htmlspecialchars($block['choices_title']) . '"' : ''; ?>>
          <?php if (!empty($block['choices_title'])): ?><p class="kn-hero__ask"><?php echo htmlspecialchars($block['choices_title']); ?></p><?php endif; ?>
          <div class="kn-hero__choices">
            <?php foreach ($heroChoices as $c): ?><button type="button" class="kn-hero__choice" aria-pressed="false"<?php echo knPickAttr($c['pick']); ?>><?php echo knIcon((string) ($c['icon'] ?? ''), array('size' => 28)); ?><span><?php echo htmlspecialchars($c['label']); ?></span></button><?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php $heroCtaUrl = !empty($block['cta_url']) ? $block['cta_url'] : $booking_url; ?>
        <a href="<?php echo htmlspecialchars($heroCtaUrl); ?>" class="kn-cta-card <?php echo $isDark ? 'kn-cta-card--glass' : 'kn-cta-card--navy'; ?><?php echo knCtaClass($heroCtaUrl, $booking_url, $isDark); ?>">
          <?php echo knCtaIco($heroCtaUrl, $booking_url, 24); ?>
          <div class="kn-cta-card__content">
            <span class="kn-eyebrow"><?php echo knIcon('calendar', array('size' => 14, 'class' => 'kn-icon--eyebrow')); ?><?php echo htmlspecialchars(isset($block['cta_eyebrow']) ? $block['cta_eyebrow'] : 'RÉSERVATION EN LIGNE'); ?></span>
            <p class="kn-cta-card__title"><?php echo htmlspecialchars(isset($block['cta_title']) ? $block['cta_title'] : 'Prendre RDV en 2 min'); ?></p>
          </div>
          <span class="kn-cta-card__arrow" aria-hidden="true">&#8594;</span>
        </a>
        <?php if (!empty($block['social_proof'])): ?>
        <p class="kn-hero__proof" style="color:<?php echo $proofColor; ?>;">
          <?php echo htmlspecialchars(knReviewText($block['social_proof'], isset($reviews) ? $reviews : null)); ?>
        </p>
        <?php endif; ?>
      </div>
      <?php if (!$isVideoBg): ?>
      <div class="kn-hero__visual">
        <?php if ($visualType === 'video' && !empty($block['video_url'])): ?>
          <?php echo knVideo(array('src' => $block['video_url'], 'webm' => $block['video_webm_url'] ?? '', 'poster' => $block['video_poster_url'] ?? '', 'autoplay' => !empty($block['video_autoplay']), 'loop' => !empty($block['video_loop']), 'muted' => !empty($block['video_muted']), 'controls' => !empty($block['video_controls']), 'light' => true)); ?>
        <?php elseif (!empty($block['image_url'])): ?>
          <?php echo knImage($block['image_url'], isset($block['image_alt']) ? $block['image_alt'] : '', ['loading' => 'eager', 'imgSizes' => $heroChoices ? '(max-width: 768px) 100vw, 520px' : '50vw', 'style' => $heroImgPos]); ?>
        <?php else: ?>
          <div class="kn-placeholder kn-placeholder--hero">Photo / illustration héro</div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
