<?php
require_once __DIR__ . '/_block_helpers.php';
if (!function_exists('knHowIcon')) {
  function knHowIcon($name) {
    $paths = array(
      'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
      'sms'  => '<path d="M4 5h16v11H9l-5 4z"/>',
      'both' => '<path d="M12 3a6 6 0 0 0-6 6v4l-2 3h16l-2-3V9a6 6 0 0 0-6-6zM10 19a2 2 0 0 0 4 0"/>',
      'ok'   => '<path d="m5 12 5 5 9-10"/>',
    );
    $d = isset($paths[$name]) ? $paths[$name] : $paths['mail'];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $d . '</svg>';
  }
}
$steps = isset($block['steps']) && is_array($block['steps']) ? $block['steps'] : array(
  array('num' => '01', 'title' => 'Réservez en ligne', 'desc' => 'Choisissez votre service et votre créneau en moins de 2 minutes.'),
  array('num' => '02', 'title' => 'On vient chez vous', 'desc' => 'Nos techniciens arrivent équipés. Vous n\'avez rien à préparer.'),
  array('num' => '03', 'title' => 'Résultat garanti', 'desc' => 'Votre bien est comme neuf. Sinon on revient — sans frais.'),
);
?>
<section class="<?php echo blockClasses($block, 'alt'); ?>"<?php echo blockAnchor($block); ?>>
  <div class="container">
    <span class="kn-eyebrow"><?php echo htmlspecialchars(isset($block['eyebrow']) ? $block['eyebrow'] : 'COMMENT ÇA MARCHE'); ?></span>
    <?php $howH2 = !empty($block['h2']) ? $block['h2'] : (!empty($block['title']) ? $block['title'] : ''); ?>
    <?php if ($howH2): ?>
    <h2 class="kn-section__title"><?php echo htmlspecialchars($howH2); ?></h2>
    <?php else: ?>
    <h2 class="kn-section__title">Trois étapes, <span class="kn-highlight">zéro stress</span>.</h2>
    <?php endif; ?>
    <?php if (!empty($block['intro'])): ?>
    <p class="kn-how__intro"><?php echo htmlspecialchars($block['intro']); ?></p>
    <?php endif; ?>
    <div class="kn-how__steps<?php echo isset($block['columns']) && $block['columns'] === '4' ? ' kn-how__steps--c4' : ''; ?>">
      <?php foreach ($steps as $i => $step):
        $stepNum  = !empty($step['num']) ? $step['num'] : sprintf('%02d', $i + 1);
        $hasPhoto = !empty($step['image_url']);
      ?>
      <div class="kn-how__step">
        <div class="kn-how__body">
          <?php if (!$hasPhoto): ?>
          <span class="kn-how__num kn-how__num--solo" aria-hidden="true"><?php echo htmlspecialchars($stepNum); ?></span>
          <?php endif; ?>
          <h3><?php echo htmlspecialchars(isset($step['title']) ? $step['title'] : ''); ?></h3>
          <p><?php echo htmlspecialchars(isset($step['desc']) ? $step['desc'] : (isset($step['body']) ? $step['body'] : '')); ?></p>
          <?php if (!empty($step['alt'])): ?>
          <p class="kn-how__alt"><?php echo htmlspecialchars($step['alt']); ?></p>
          <?php endif; ?>
          <?php if (!empty($step['tag'])): ?>
          <div class="kn-how__tagrow"><span class="kn-how__tag"><?php echo knHowIcon(isset($step['tag_icon']) ? $step['tag_icon'] : 'mail'); ?><?php echo htmlspecialchars($step['tag']); ?></span></div>
          <?php endif; ?>
          <?php if ($hasPhoto): ?>
          <div class="kn-how__visual">
            <div class="kn-how__photo">
              <?php echo knImage($step['image_url'], htmlspecialchars(isset($step['title']) ? $step['title'] : ''), array('imgSizes' => '220px', 'style' => 'width:100%;height:100%;object-fit:cover')); ?>
            </div>
            <span class="kn-how__num" aria-hidden="true"><?php echo htmlspecialchars($stepNum); ?></span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php
    $trackPoints = array();
    if (!empty($block['track_points']) && is_array($block['track_points'])) {
      foreach ($block['track_points'] as $pt) {
        if (is_array($pt) && trim(isset($pt['label']) ? $pt['label'] : '') !== '') $trackPoints[] = $pt;
      }
    }
    if (!empty($block['track_title'])):
      $current = max(1, (int) (isset($block['track_current']) ? $block['track_current'] : 1));
      $nPts = count($trackPoints);
      $fill = $nPts > 1 ? round(100 * (min($current, $nPts) - 1) / ($nPts - 1), 2) : 0;
    ?>
    <div class="kn-how__track">
      <div class="kn-how__track-text">
        <h3 class="kn-how__track-title"><?php echo htmlspecialchars($block['track_title']); ?></h3>
        <?php if (!empty($block['track_body'])): ?><p><?php echo htmlspecialchars($block['track_body']); ?></p><?php endif; ?>
      </div>
      <?php if ($nPts > 0): ?>
      <div class="kn-how__track-demo">
        <ol class="kn-how__bar" style="--kn-cols:<?php echo $nPts; ?>;--kn-fill:<?php echo $fill; ?>">
          <?php foreach ($trackPoints as $k => $pt):
            $state = ($k + 1) < $current ? 'is-done' : (($k + 1) === $current ? 'is-now' : '');
          ?>
          <li class="kn-how__pt <?php echo $state; ?>"<?php echo $state === 'is-now' ? ' aria-current="step"' : ''; ?>>
            <span class="kn-how__dot" aria-hidden="true"><?php echo $state === 'is-done' ? knHowIcon('ok') : ''; ?></span>
            <span class="kn-how__pt-text"><?php echo htmlspecialchars($pt['label']); ?><?php if (!empty($pt['sub'])): ?> <small><?php echo htmlspecialchars($pt['sub']); ?></small><?php endif; ?></span>
          </li>
          <?php endforeach; ?>
        </ol>
        <p class="kn-how__track-ex">Exemple d'affichage</p>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
