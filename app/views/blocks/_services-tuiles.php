<?php
/* Bloc « Nos services » en vignettes photo compactes (disposition « tuiles »).
   Inclus par services.php quand $block['layout'] === 'tuiles'.
   Tout est modifiable dans l'admin : titres, phrase, lien, photo, étiquettes,
   texte et bouton du bas. Sans photo, la vignette affiche l'icône du service
   sur un fond bleu nuit (ou rose si « Fond rose » est choisi). */
require_once __DIR__ . '/_block_helpers.php';

$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$bv = function ($k, $def = '') use ($block) {
  return isset($block[$k]) && trim((string) $block[$k]) !== '' ? trim((string) $block[$k]) : $def;
};

$items = isset($block['items']) && is_array($block['items']) ? $block['items'] : array(
  array('icon' => 'canape',     'title' => 'Canapés & fauteuils', 'desc' => 'Tissu, cuir, velours : taches et odeurs.', 'url' => '#'),
  array('icon' => 'matelas',    'title' => 'Matelas', 'desc' => 'Acariens, auréoles, désinfection.', 'url' => '#'),
  array('icon' => 'voiture',    'title' => 'Voitures', 'desc' => 'Intérieur, extérieur ou les deux.', 'url' => '/nettoyage-voiture-interieur-exterieur', 'tag' => 'Aussi en atelier'),
  array('icon' => 'tapis',      'title' => 'Tapis', 'desc' => 'Lavés à l\'atelier, enlevés et ramenés.', 'url' => '/nettoyage-tapis', 'tag' => 'Enlevé & ramené', 'ph' => 'rose'),
);

$h2      = $bv('h2', $bv('title', "Tout ce qu'on nettoie, chez vous ou à l'atelier"));
$eyebrow = $bv('eyebrow', 'NOS SERVICES');
$intro   = $bv('intro');
$link    = $bv('link_label');
$linkUrl = $bv('link_url', '/tarifs');
$foot    = $bv('foot_text');
$phone   = isset($footer_phone) && $footer_phone !== '' ? $footer_phone : '+32 (0)4 55 13 84 19';
$ctaLbl  = $bv('cta_label', 'Prendre RDV en 2 min');
$ctaUrl  = $bv('cta_url', isset($booking_url) ? $booking_url : '#');
$arrow   = '<svg class="kn-svc-tile__arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
?>
<section class="<?php echo blockClasses($block, 'white', 'kn-svc-tiles'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <div class="kn-svc-tiles__head">
      <div>
        <?php if ($eyebrow !== '-'): ?><span class="kn-eyebrow"><?php echo $e($eyebrow); ?></span><?php endif; ?>
        <h2 class="kn-section__title"><?php echo $e($h2); ?></h2>
      </div>
      <?php if ($intro !== '' || $link !== ''): ?>
      <p class="kn-svc-tiles__intro"><?php echo $intro; ?><?php if ($link !== ''): ?> <a href="<?php echo $e($linkUrl); ?>"><?php echo $e($link); ?></a><?php endif; ?></p>
      <?php endif; ?>
    </div>

    <ul class="kn-svc-tiles__grid" role="list">
      <?php foreach ($items as $svc):
        if (!is_array($svc)) continue;
        $title = trim((string) ($svc['title'] ?? ($svc['name'] ?? '')));
        if ($title === '') continue;
        $img   = trim((string) ($svc['image_url'] ?? ''));
        $url   = trim((string) ($svc['url'] ?? '')) ?: (isset($booking_url) && $booking_url ? $booking_url : '#');
        $desc  = trim((string) ($svc['desc'] ?? ''));
        $tags  = array();
        if (trim((string) ($svc['tag'] ?? '')) !== '')     $tags[] = array(trim($svc['tag']), '');
        if (trim((string) ($svc['tag_alt'] ?? '')) !== '') $tags[] = array(trim($svc['tag_alt']), ' kn-svc-tile__tag--rose');
        $alt   = trim((string) ($svc['image_alt'] ?? ''));
        if (strcasecmp($alt, $title) === 0) $alt = ''; // le titre est déjà lu dans la tuile
      ?>
      <li>
        <a class="kn-svc-tile<?php echo $img === '' ? ' kn-svc-tile--noimg' : ''; ?>" href="<?php echo $e($url); ?>">
          <?php if ($img !== ''): ?>
          <?php echo knImage($img, $alt, array('class' => 'kn-svc-tile__img', 'imgSizes' => '(max-width:767px) 50vw, 300px')); ?>
          <?php else: ?>
          <span class="kn-svc-tile__ph<?php echo ($svc['ph'] ?? '') === 'rose' ? ' kn-svc-tile__ph--rose' : ''; ?>" aria-hidden="true"><?php echo knIcon(trim((string) ($svc['icon'] ?? '')) ?: 'sparkles', array('size' => 56, 'fallback' => 'sparkle')); ?></span>
          <?php endif; ?>
          <?php if ($tags): ?>
          <span class="kn-svc-tile__tags"><?php foreach ($tags as $t): ?><span class="kn-svc-tile__tag<?php echo $t[1]; ?>"><?php echo $e($t[0]); ?></span><?php endforeach; ?></span>
          <?php endif; ?>
          <span class="kn-svc-tile__txt">
            <h3 class="kn-svc-tile__title"><span><?php echo $e($title); ?></span><?php echo $arrow; ?></h3>
            <?php if ($desc !== ''): ?><span class="kn-svc-tile__desc"><?php echo $e($desc); ?></span><?php endif; ?>
          </span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($foot !== '-' || $ctaLbl !== '-'): ?>
    <div class="kn-svc-tiles__foot">
      <?php if ($foot !== '-'): ?>
      <p><?php echo $foot !== '' ? $foot : 'Un doute sur le service qu\'il vous faut ? Appelez-nous au <a href="tel:' . $e(preg_replace('/[^+0-9]/', '', $phone)) . '"><strong>' . $e($phone) . '</strong></a>.'; ?></p>
      <?php endif; ?>
      <?php if ($ctaLbl !== '-'): ?>
      <?php $__bg = isset($block['bg']) ? $block['bg'] : 'white'; $__dark = ($__bg === 'blue' || $__bg === 'night'); $stRdv = knIsRdv($ctaUrl, isset($booking_url) ? $booking_url : ''); ?>
      <a class="kn-btn kn-svc-tiles__cta<?php echo $stRdv ? ' kn-rdv' . ($__dark ? ' kn-rdv--on-dark' : '') : ''; ?>" href="<?php echo $e($ctaUrl); ?>"><?php if ($stRdv) echo knRdvIco(18); ?><?php echo $e($ctaLbl); ?><?php if (!$stRdv) echo ' ' . str_replace('kn-svc-tile__arrow', '', $arrow); ?></a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
