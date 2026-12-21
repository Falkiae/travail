<?php
/* Bloc « Réservation en ligne » : 3 étapes en téléphones, l'espace
   rendez-vous privé, des garanties et le bouton de réservation.
   Tous les champs sont facultatifs : les valeurs par défaut reprennent la
   maquette validée. Données structurées : voir StructuredData::howTo(). */
require_once __DIR__ . '/_block_helpers.php';

if (!function_exists('knBsIcon')) {
  function knBsIcon($name, $size = 18) {
    $p = array(
      'home'     => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
      'tag'      => '<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
      'sms'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
      'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
      'agenda'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M12 13v5M9.5 15.5h5"/>',
      'list'     => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
      'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
      'clock'    => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/>',
      'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
      'check'    => '<path d="M20 6L9 17l-5-5"/>',
      'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
      'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
      'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    );
    $d = isset($p[$name]) ? $p[$name] : $p['check'];
    return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
  }
  /** Image d'étape : les visuels livrés (assets) ont des dimensions connues ; les images de la médiathèque passent par knImage. */
  function knBsImage($src, $alt, $sizes) {
    $known = array(
      '/public/assets/img/reservation/lieu.webp'       => array(600, 1177),
      '/public/assets/img/reservation/prestation.webp' => array(600, 1298),
      '/public/assets/img/reservation/creneau.webp'    => array(600, 1298),
      '/public/assets/img/reservation/espace-rdv.webp' => array(600, 1054),
    );
    if (isset($known[$src])) {
      return '<img src="' . htmlspecialchars($src) . '" width="' . $known[$src][0] . '" height="' . $known[$src][1] . '" alt="' . htmlspecialchars($alt) . '" loading="lazy" decoding="async">';
    }
    return knImage($src, $alt, array('imgSizes' => $sizes));
  }
}

$bs = function ($k, $def = '') use ($block) {
  return isset($block[$k]) && trim((string) $block[$k]) !== '' ? (string) $block[$k] : $def;
};
$rows = function ($k, $def, $need) use ($block) {
  $out = array();
  if (isset($block[$k]) && is_array($block[$k])) {
    foreach ($block[$k] as $r) if (is_array($r) && trim((string) ($r[$need] ?? '')) !== '') $out[] = $r;
  }
  return $out ? $out : $def;
};

$steps = $rows('steps', array(
  array('title' => 'Où ?', 'desc' => "Chez vous ou à l'atelier de Visé : indiquez simplement votre code postal.", 'tag' => 'Déplacement offert', 'tag_icon' => 'home', 'image_url' => '/public/assets/img/reservation/lieu.webp', 'image_alt' => 'Formulaire Keepnew, étape 1 : choix du lieu et du code postal'),
  array('title' => 'Quoi ?', 'desc' => "Choisissez votre canapé, matelas, véhicule ou tapis. Le prix s'affiche aussitôt.", 'tag' => 'Prix ferme, sans surprise', 'tag_icon' => 'tag', 'image_url' => '/public/assets/img/reservation/prestation.webp', 'image_alt' => 'Formulaire Keepnew, étape 2 : modèle de canapé et prix ferme'),
  array('title' => 'Quand ?', 'desc' => "Les créneaux libres s'affichent en direct. Vous choisissez le jour et l'heure.", 'tag' => 'SMS quand le technicien part', 'tag_icon' => 'sms', 'image_url' => '/public/assets/img/reservation/creneau.webp', 'image_alt' => 'Formulaire Keepnew, étape 3 : calendrier et créneau disponible'),
), 'title');
$feats = $rows('space_feats', array(
  array('icon' => 'calendar', 'title' => 'Changer la date', 'sub' => 'Un autre créneau en quelques clics'),
  array('icon' => 'agenda', 'title' => 'Ajouter à votre agenda', 'sub' => 'Google, Apple ou Outlook'),
  array('icon' => 'sms', 'title' => 'Être prévenu', 'sub' => 'Rappel la veille, SMS au départ du technicien'),
  array('icon' => 'list', 'title' => 'Votre récapitulatif', 'sub' => 'Prestations, adresse et prix ferme'),
), 'title');
$trust = $rows('trust', array(
  array('icon' => 'clock', 'title' => '2 minutes', 'sub' => 'Sans compte à créer'),
  array('icon' => 'tag', 'title' => 'Prix ferme', 'sub' => 'Aucun supplément sur place'),
  array('icon' => 'card', 'title' => 'Payez après', 'sub' => 'Cash, QR code ou virement'),
  array('icon' => 'home', 'title' => 'Déplacement offert', 'sub' => 'Aucun frais kilométrique'),
), 'title');

static $knBsCount = 0;
$knBsCount++;
$uid     = 'kn-bs-' . $knBsCount;
$anchor  = blockAnchor($block);
$baseId  = $anchor !== '' ? trim(substr($anchor, 5), '"') : ($knBsCount > 1 ? $uid : 'reservation-en-ligne');
$booking = isset($booking_url) ? $booking_url : '#';
$ctaUrl  = $bs('cta_url', $booking);
$phone   = $bs('phone', isset($footer_phone) && $footer_phone !== '' ? $footer_phone : '+32 (0)4 55 13 84 19');
$phoneHref = 'tel:' . preg_replace('/[^+0-9]/', '', $phone);
$showSpace = $bs('space_title', 'Ensuite, tout se passe dans votre espace rendez-vous') !== '-';
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-bsteps'); ?>" id="<?php echo $e($baseId); ?>" aria-labelledby="<?php echo $uid; ?>-t">
  <div class="container">
    <header class="kn-bsteps__head">
      <?php if ($bs('eyebrow', 'Réservation en ligne') !== '-'): ?><p class="kn-eyebrow"><?php echo $e($bs('eyebrow', 'Réservation en ligne')); ?></p><?php endif; ?>
      <h2 class="kn-section__title" id="<?php echo $uid; ?>-t"><?php echo $e($bs('h2', 'Réservez votre nettoyage en 2 minutes')); ?></h2>
      <p class="kn-bsteps__intro"><?php echo $e($bs('intro', 'Vous voyez le prix avant de réserver, vous choisissez votre créneau en direct, et vous suivez tout depuis votre espace rendez-vous.')); ?></p>
      <?php if ($bs('chrono', '3 étapes, environ 2 minutes, sans créer de compte') !== '-'): ?>
      <p class="kn-bsteps__chrono"><span><?php echo knBsIcon('clock', 16); ?></span><?php echo $e($bs('chrono', '3 étapes, environ 2 minutes, sans créer de compte')); ?></p>
      <?php endif; ?>
    </header>

    <ol class="kn-bsteps__steps kn-bsteps__steps--n<?php echo min(4, count($steps)); ?>">
      <?php foreach ($steps as $i => $s): ?>
      <li class="kn-bsteps__step" id="<?php echo $e($baseId . '-etape-' . ($i + 1)); ?>">
        <span class="kn-bsteps__num" aria-hidden="true"><?php echo $i + 1; ?></span>
        <h3><?php echo $e($s['title']); ?></h3>
        <?php if (!empty($s['desc'])): ?><p><?php echo $e($s['desc']); ?></p><?php endif; ?>
        <?php if (!empty($s['tag'])): ?><p class="kn-bsteps__tag"><?php echo knBsIcon($s['tag_icon'] ?? 'check', 15) . $e($s['tag']); ?></p><?php endif; ?>
        <?php if (!empty($s['image_url'])): ?>
        <figure class="kn-bsteps__phone"><div class="kn-bsteps__scr"><?php echo knBsImage($s['image_url'], $s['image_alt'] ?? $s['title'], '250px'); ?></div></figure>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ol>

    <?php if ($showSpace): $spaceImg = $bs('space_image', '/public/assets/img/reservation/espace-rdv.webp'); ?>
    <div class="kn-bsteps__space" id="<?php echo $e($baseId . '-espace'); ?>">
      <?php if ($spaceImg !== '-'): ?>
      <figure class="kn-bsteps__phone kn-bsteps__phone--big"><div class="kn-bsteps__scr"><?php echo knBsImage($spaceImg, $bs('space_image_alt', "Espace rendez-vous Keepnew : date, adresse, boutons Changer la date et Agenda, total à régler après l'intervention"), '300px'); ?></div></figure>
      <?php endif; ?>
      <div class="kn-bsteps__space-txt">
        <span class="kn-bsteps__num kn-bsteps__num--rose" aria-hidden="true"><?php echo count($steps) + 1; ?></span>
        <h3><?php echo $e($bs('space_title', 'Ensuite, tout se passe dans votre espace rendez-vous')); ?></h3>
        <p class="kn-bsteps__lead"><?php echo $e($bs('space_body', "Dès la confirmation, vous recevez par e-mail et par SMS un lien personnel vers votre rendez-vous. Il reste valable jusqu'au jour de la prestation.")); ?></p>
        <ul class="kn-bsteps__feats">
          <?php foreach ($feats as $f): ?>
          <li><span class="kn-bsteps__fi"><?php echo knBsIcon($f['icon'] ?? 'check', 20); ?></span><span><strong><?php echo $e($f['title']); ?></strong><?php if (!empty($f['sub'])): ?><span><?php echo $e($f['sub']); ?></span><?php endif; ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($bs('space_badge', 'Pas de compte, pas de mot de passe : un seul lien privé') !== '-'): ?>
        <p class="kn-bsteps__badge"><?php echo knBsIcon('lock', 16) . $e($bs('space_badge', 'Pas de compte, pas de mot de passe : un seul lien privé')); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($trust): ?>
    <ul class="kn-bsteps__trust">
      <?php foreach ($trust as $t): ?>
      <li><span class="kn-bsteps__ti"><?php echo knBsIcon($t['icon'] ?? 'check', 24); ?></span><span><strong><?php echo $e($t['title']); ?></strong><?php if (!empty($t['sub'])): ?><span><?php echo $e($t['sub']); ?></span><?php endif; ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <div class="kn-bsteps__ctas">
      <?php $__bg = isset($block['bg']) ? $block['bg'] : 'cream'; $__dark = ($__bg === 'blue' || $__bg === 'night'); $bsRdv = knIsRdv($ctaUrl, $booking); ?>
      <a class="kn-bsteps__cta<?php echo $bsRdv ? ' kn-btn kn-rdv' . ($__dark ? ' kn-rdv--on-dark' : '') : ''; ?>" href="<?php echo $e($ctaUrl); ?>"><?php if ($bsRdv) echo knRdvIco(18); ?><?php echo $e($bs('cta_label', 'Réserver mon nettoyage')); ?><?php if (!$bsRdv) echo knBsIcon('arrow', 18); ?></a>
      <?php if ($bs('phone_label', "Vous préférez parler à quelqu'un ?") !== '-'): ?>
      <p class="kn-bsteps__tel"><?php echo $e($bs('phone_label', "Vous préférez parler à quelqu'un ?")); ?> <a href="<?php echo $e($phoneHref); ?>"><?php echo $e($phone); ?></a></p>
      <?php endif; ?>
    </div>
  </div>
</section>
