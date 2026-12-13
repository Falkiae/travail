<?php
/* Section « prix des tailles courantes » du nettoyage de tapis.
   Utilisée par le bloc rug-sizes (placement libre) et, à défaut, par le bloc rug-simulator.
   Attend : $block (textes), $cfg (knRugLoad()). */
if (empty($cfg['sizes'])) return;
$t     = function ($k, $def) use ($block) { return isset($block[$k]) && trim((string) $block[$k]) !== '' ? (string) $block[$k] : $def; };
$e     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$eur   = function ($n) { return number_format((float) $n, 0, ',', ' ') . ' €'; };
$rich  = function ($txt, array $vars = array()) {
    $h = htmlspecialchars((string) $txt, ENT_QUOTES, 'UTF-8');
    $h = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $h);
    $h = strtr($h, $vars);
    $h = preg_replace('/ ([?!:;»])/u', '&nbsp;$1', $h);
    return preg_replace('/(\d) (secondes?|minutes?|jours?|€)/u', '$1&nbsp;$2', $h);
};
$m2fmt   = function ($w, $l) { return rtrim(rtrim(number_format($w * $l / 10000, 1, ',', ''), '0'), ','); };
$minOrd  = (int) round((float) $cfg['min_order']);
$disc    = (int) $cfg['dropoff_discount'];
$zoneTxt = $cfg['txt']['zone'];
$pin = '<svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
$rugMaxL = 1; foreach ($cfg['sizes'] as $s) $rugMaxL = max($rugMaxL, $s['l'], $s['w']);
$rugBox = function ($w, $l, $max, $ref = 0) { $s = $max / ($ref > 0 ? $ref : max($w, $l)); return '<span class="kn-rug__mat" aria-hidden="true" style="width:' . max(18, round($w * $s)) . 'px;height:' . max(18, round($l * $s)) . 'px"></span>'; };
$sizesBg = isset($block['bg']) && $block['bg'] !== '' ? $block['bg'] : 'white';
?>
<section class="<?php echo blockClasses(array_merge($block, array('bg' => $sizesBg)), 'white', 'kn-rug-sizes'); ?>" id="<?php echo $e($t('anchor', $t('sizes_anchor', 'prix'))); ?>">
  <div class="container">
    <header class="kn-rug__head">
      <span class="kn-eyebrow"><?php echo $e($t('sizes_eyebrow', 'PRIX FIXES · ENLÈVEMENT ET RETOUR INCLUS')); ?></span>
      <h2 class="kn-section__title"><?php echo $e($t('sizes_h2', "Le prix de votre tapis, en un coup d'œil")); ?></h2>
      <p class="kn-rug__intro"><?php echo $e($t('sizes_intro', "Repérez la taille de votre tapis (elle figure souvent sur l'étiquette). Le prix comprend l'enlèvement chez vous, le traitement complet, l'emballage et le retour.")); ?></p>
    </header>
    <div class="kn-rug__sizes" style="--n:<?php echo count($cfg['sizes']); ?>">
      <?php foreach ($cfg['sizes'] as $i => $s): $p = knRugPrice($cfg, $s['l'], $s['w']); ?>
      <button type="button" class="kn-rug__size<?php echo $s['badge'] !== '' ? ' has-badge' : ''; ?>" data-rug-size="<?php echo (int) $s['l']; ?>x<?php echo (int) $s['w']; ?>" style="--d:<?php echo $i * 60; ?>ms">
        <?php if ($s['badge'] !== ''): ?><span class="kn-rug__badge"><?php echo $e($s['badge']); ?></span><?php endif; ?>
        <?php echo $rugBox($s['w'], $s['l'], 104, $rugMaxL); ?>
        <span class="kn-rug__dim"><?php echo (int) $s['w']; ?> × <?php echo (int) $s['l']; ?> cm</span>
        <span class="kn-rug__price"><?php echo $eur(max($p, 0)); ?></span>
        <span class="kn-rug__m2"><?php echo $m2fmt($s['w'], $s['l']); ?> m²</span>
        <span class="kn-rug__pick"><?php echo $e($t('sizes_pick', 'Choisir cette taille')); ?></span>
      </button>
      <?php endforeach; ?>
      <a class="kn-rug__other" href="#simulateur" data-rug-other>
        <span class="kn-rug__other-ico" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2M11.5 9.5l2-2M8.5 6.5l2-2M17.5 15.5l2-2"/></svg></span>
        <span class="kn-rug__other-txt"><strong><?php echo $rich($t('other_title', 'Votre tapis a une autre taille ?')); ?></strong><small><?php echo $rich($t('other_text', 'Rond, couloir, petit ou très grand tapis : prix exact en 10 secondes.')); ?></small></span>
        <span class="kn-rug__other-btn"><?php echo $e($t('other_btn', 'Calculer mon prix')); ?> <span aria-hidden="true">→</span></span>
      </a>
    </div>
    <p class="kn-rug__degr"><?php echo $e($cfg['txt']['degressive']); ?> <?php echo $rich($t('sizes_forfait', 'Petit tapis ? Forfait **dès {minimum}**, enlèvement et retour compris.'), array('{minimum}' => $eur($minOrd))); ?><?php if ($disc > 0): ?> <?php echo $rich($t('sizes_atelier', "Vous déposez et reprenez votre tapis à l'atelier ? **{reduction} de réduction.**"), array('{reduction}' => $eur($disc))); ?><?php endif; ?></p>
    <?php if ($zoneTxt !== ''): ?><p class="kn-rug__zone"><?php echo $pin; ?><span><?php echo $e($zoneTxt); ?></span></p><?php endif; ?>
  </div>
</section>
