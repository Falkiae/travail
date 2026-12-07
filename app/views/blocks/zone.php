<?php
require_once __DIR__ . '/_block_helpers.php';
$zones = isset($block['zones']) && is_array($block['zones']) ? $block['zones'] : array('Liège','Namur','Bruxelles','Luxembourg','Visé','Herstal','Seraing','Huy');
$zoneCoords = array(); // libellé → [lat, lng] saisis dans l'admin
// Also support pills array from admin (each pill has 'label' key)
if (isset($block['pills']) && is_array($block['pills']) && !isset($block['zones'])) {
    $zones = array();
    foreach ($block['pills'] as $pill) {
        $label = isset($pill['label']) ? $pill['label'] : (is_string($pill) ? $pill : '');
        $zones[] = $label;
        $lat = is_array($pill) && isset($pill['lat']) ? str_replace(',', '.', trim((string) $pill['lat'])) : '';
        $lng = is_array($pill) && isset($pill['lng']) ? str_replace(',', '.', trim((string) $pill['lng'])) : '';
        if (is_numeric($lat) && is_numeric($lng)) $zoneCoords[knZoneNorm($label)] = array((float) $lat, (float) $lng);
    }
}
$zones = array_values(array_filter(array_map(function ($z) { return is_string($z) ? trim($z) : ''; }, $zones), 'strlen'));
$showMap = !isset($block['show_map']) || $block['show_map'] !== '0';
$zoneDark = in_array(isset($block['bg']) ? $block['bg'] : 'night', array('night', 'blue'), true);
$uid     = 'zn-' . (isset($__block_index) ? (int) $__block_index : 0) . '-' . substr(md5(json_encode($zones)), 0, 5);

// ── Carte illustrée (SVG maison, aucun service externe) ───────────
$mapSvg = '';
if ($showMap) {
    $cities = knZoneCities();
    $cosLat = cos(deg2rad(50.5));
    $proj = function ($lat, $lng) use ($cosLat) { return array(round(($lng - 2.45) * 150 * $cosLat, 1), round((51.6 - $lat) * 150, 1)); };
    $border = array(array(2.54,51.09),array(3.37,51.37),array(3.98,51.29),array(4.24,51.37),array(4.38,51.45),array(4.55,51.43),array(4.77,51.50),array(5.03,51.48),array(5.24,51.31),array(5.47,51.29),array(5.68,51.18),array(5.84,51.15),array(5.64,50.85),array(5.70,50.76),array(6.02,50.75),array(6.27,50.63),array(6.40,50.32),array(6.13,50.13),array(5.97,50.17),array(5.74,49.90),array(5.81,49.55),array(5.47,49.50),array(5.10,49.70),array(4.85,49.79),array(4.88,49.92),array(4.82,50.15),array(4.67,49.99),array(4.43,49.94),array(4.15,49.98),array(4.21,50.27),array(3.70,50.30),array(3.60,50.48),array(3.29,50.53),array(3.17,50.76),array(2.90,50.70),array(2.63,50.82));
    $pts = array(); foreach ($border as $b) { $p = $proj($b[1], $b[0]); $pts[] = $p[0] . ',' . $p[1]; }
    $pts = implode(' ', $pts);

    // Atelier : coordonnées des réglages, sinon Visé
    $atLat = 50.737; $atLng = 5.698;
    try {
        $st = \App\Core\Database::getInstance()->query("SELECT `key`, `value` FROM kn_settings WHERE `key` IN ('business_lat','business_lng')");
        $geo = array(); foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $r) $geo[$r['key']] = str_replace(',', '.', trim((string) $r['value']));
        if (isset($geo['business_lat'], $geo['business_lng']) && is_numeric($geo['business_lat']) && is_numeric($geo['business_lng'])) { $atLat = (float) $geo['business_lat']; $atLng = (float) $geo['business_lng']; }
    } catch (\Throwable $e) {}

    // Médaillon « région liégeoise » : villes à moins de ~15 km de Liège
    $hubLat = 50.633; $hubLng = 5.567;
    $km = function ($lat, $lng) use ($hubLat, $hubLng) { return sqrt(pow(($lat - $hubLat) * 111, 2) + pow(($lng - $hubLng) * 71, 2)); };
    $main = array(); $near = array();
    foreach ($zones as $z) {
        $key = knZoneNorm($z);
        if (isset($zoneCoords[$key])) { $c = array($zoneCoords[$key][0], $zoneCoords[$key][1], 0); }
        elseif (isset($cities[$key])) { $c = $cities[$key]; }
        else continue;
        // La ville de l'atelier est déjà représentée par la pastille atelier
        if (sqrt(pow(($c[0] - $atLat) * 111, 2) + pow(($c[1] - $atLng) * 71, 2)) < 1.5) continue;
        $item = array('key' => $key, 'label' => $z, 'lat' => $c[0], 'lng' => $c[1], 'major' => !empty($c[2]));
        if ($km($c[0], $c[1]) <= 15) $near[$key] = $item; else $main[$key] = $item;
    }
    $atelierNear = $km($atLat, $atLng) <= 15;
    $useInset = count($near) + ($atelierNear ? 1 : 0) >= 2;
    if (!$useInset) { $main = array_merge($main, $near); $near = array(); }

    $esc = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $dot = function ($it, $x, $y, $lx, $ly, $anchor, $r, $showLabel, $cls = '') use ($esc) {
        return '<g class="kn-zmap__city' . ($showLabel ? ' is-labelled' : '') . $cls . '" data-city="' . $esc($it['key']) . '" transform="translate(' . $x . ' ' . $y . ')" tabindex="0" role="img" aria-label="' . $esc($it['label']) . '">'
             . '<circle class="kn-zmap__pulse" r="' . ($r + 3) . '"/><circle class="kn-zmap__dot" r="' . $r . '"/>'
             . '<text x="' . $lx . '" y="' . $ly . '" text-anchor="' . $anchor . '">' . $esc($it['label']) . '</text></g>';
    };
    $atName = (abs($atLat - 50.737) < .02 && abs($atLng - 5.698) < .02) ? 'Visé' : 'Keepnew';
    $atelierPin = function ($x, $y, $scale, $labelLeft) use ($atName) {
        $lx = $labelLeft ? -13 * $scale : 13 * $scale;
        return '<g class="kn-zmap__atelier" data-city="' . knZoneNorm($atName) . '" transform="translate(' . $x . ' ' . $y . ')"><circle r="' . (11 * $scale) . '" class="kn-zmap__ring"/><circle r="' . (7 * $scale) . '" class="kn-zmap__pin"/>'
             . '<path d="M-3 2v-3.4l3-2.2 3 2.2v3.4z" class="kn-zmap__house" transform="scale(' . $scale . ')"/>'
             . '<text x="' . $lx . '" y="4" text-anchor="' . ($labelLeft ? 'end' : 'start') . '" class="kn-zmap__atelier-t">Atelier · ' . $atName . '</text></g>';
    };

    // Carte principale
    $labelPos = array('namur' => array(-10, 4, 'end'), 'huy' => array(0, 17, 'middle'), 'jambes' => array(0, 17, 'middle'));
    $dots = '';
    foreach ($main as $it) {
        list($x, $y) = $proj($it['lat'], $it['lng']);
        $lp = isset($labelPos[$it['key']]) ? $labelPos[$it['key']] : array(10, 4, 'start');
        $dots .= $dot($it, $x, $y, $lp[0], $lp[1], $lp[2], $it['major'] ? 6 : 4.5, $it['major']);
    }
    if (!$useInset || !$atelierNear) { list($ax, $ay) = $proj($atLat, $atLng); $dots .= $atelierPin($ax, $ay, 1.2, false); }
    list($hx, $hy) = $proj(50.4, 5.15);

    $inset = '';
    if ($useInset) {
        list($lx, $ly) = $proj($hubLat, $hubLng);
        $IX = 345; $IY = 72; $IR = 58; $k = 400;
        $q = function ($lat, $lng) use ($IX, $IY, $k, $cosLat) { return array(round($IX + ($lng - 5.6) * $k * $cosLat, 1), round($IY + (50.68 - $lat) * $k, 1)); };
        $meuse = array(array(50.57, 5.36), array(50.60, 5.50), array(50.635, 5.575), array(50.665, 5.625), array(50.70, 5.67), array(50.74, 5.70), array(50.82, 5.69));
        $path = ''; foreach ($meuse as $i => $m) { $p = $q($m[0], $m[1]); $path .= ($i ? ' L' : 'M') . $p[0] . ' ' . $p[1]; }
        $inset .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="13" class="kn-zmap__focus"/>'
                . '<line x1="' . $lx . '" y1="' . ($ly - 13) . '" x2="' . ($IX - $IR * .5) . '" y2="' . ($IY + $IR * .86) . '" class="kn-zmap__leader"/>'
                . '<circle cx="' . $lx . '" cy="' . $ly . '" r="5" class="kn-zmap__hub"/>'
                . '<circle cx="' . $IX . '" cy="' . $IY . '" r="' . $IR . '" class="kn-zmap__inset"/>'
                . '<clipPath id="kn-zmap-clip-' . $uid . '"><circle cx="' . $IX . '" cy="' . $IY . '" r="' . ($IR - 1) . '"/></clipPath>'
                . '<path d="' . $path . '" class="kn-zmap__river" clip-path="url(#kn-zmap-clip-' . $uid . ')"/>';
        foreach ($near as $it) {
            list($x, $y) = $q($it['lat'], $it['lng']);
            $right = $x <= $IX + 20 && $it['key'] !== 'liege';
            $inset .= $dot($it, $x, $y, $right ? 9 : -9, $it['key'] === 'seraing' ? 12 : 4, $right ? 'start' : 'end', 4.5, true, ' kn-zmap__city--inset');
        }
        if ($atelierNear) { list($ax, $ay) = $q($atLat, $atLng); $inset .= $atelierPin($ax, $ay, 1, true); }
        $inset .= '<text x="' . $IX . '" y="' . ($IY - $IR - 8) . '" text-anchor="middle" class="kn-zmap__cap">Région liégeoise</text>';
    }

    $mapSvg = '<svg class="kn-zmap__svg" viewBox="0 -8 410 340" role="img" aria-label="Carte de la zone d\'intervention : ' . $esc(implode(', ', $zones)) . '">'
        . '<defs><radialGradient id="kn-zmap-halo-' . $uid . '" cx="50%" cy="50%" r="50%"><stop offset="0" class="kn-zmap__halo-in"/><stop offset="1" class="kn-zmap__halo-out"/></radialGradient>'
        . '<pattern id="kn-zmap-grid-' . $uid . '" width="10" height="10" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r=".8" class="kn-zmap__grid"/></pattern></defs>'
        . '<polygon points="' . $pts . '" fill="url(#kn-zmap-grid-' . $uid . ')"/>'
        . '<polygon points="' . $pts . '" class="kn-zmap__land"/>'
        . '<ellipse cx="' . $hx . '" cy="' . $hy . '" rx="150" ry="110" fill="url(#kn-zmap-halo-' . $uid . ')"/>'
        . $dots . $inset . '</svg>';
}
?>
<section class="<?php echo blockClasses($block, 'night'); ?>"<?php echo blockAnchor($block); ?> data-zone="<?php echo $uid; ?>">
  <div class="container">
    <div class="kn-zone__inner">
      <div class="kn-zone__content">
        <span class="kn-eyebrow"><?php echo htmlspecialchars(isset($block['eyebrow']) ? $block['eyebrow'] : 'ZONE D\'INTERVENTION'); ?></span>
        <?php if (!empty($block['title'])): ?>
        <h2 class="kn-section__title"><?php echo htmlspecialchars($block['title']); ?></h2>
        <?php elseif (!empty($block['h2'])): ?>
        <h2 class="kn-section__title"><?php echo htmlspecialchars($block['h2']); ?></h2>
        <?php else: ?>
        <h2 class="kn-section__title">On vient <span class="hl-inverse">chez vous</span>.</h2>
        <?php endif; ?>
        <p><?php echo htmlspecialchars(isset($block['desc']) ? $block['desc'] : (isset($block['body']) ? $block['body'] : 'Liège, Namur, Bruxelles, Luxembourg et toutes les communes alentours. Atelier à Visé pour les dépôts.')); ?></p>
        <div class="kn-zone__pills">
          <?php foreach ($zones as $zone): ?>
          <span class="kn-pill <?php echo $zoneDark ? 'kn-pill--white' : 'kn-pill--blue'; ?>" data-city="<?php echo htmlspecialchars(knZoneNorm($zone)); ?>"><?php echo htmlspecialchars($zone); ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ($showMap): ?>
      <div class="kn-zone__map kn-zmap">
        <?php echo $mapSvg; ?>
        <p class="kn-zmap__legend"><span><i class="kn-zmap__key"></i>Intervention à domicile</span><span><i class="kn-zmap__key kn-zmap__key--atelier"></i>Atelier de dépôt</span></p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if ($showMap): ?>
<script>
(function () {
  var root = document.querySelector('[data-zone="<?php echo $uid; ?>"]');
  if (!root) return;
  function set(key, on) {
    root.querySelectorAll('[data-city="' + key + '"]').forEach(function (el) { el.classList.toggle('is-on', on); });
  }
  root.querySelectorAll('[data-city]').forEach(function (el) {
    var key = el.getAttribute('data-city');
    ['mouseenter', 'focus'].forEach(function (ev) { el.addEventListener(ev, function () { set(key, true); }); });
    ['mouseleave', 'blur'].forEach(function (ev) { el.addEventListener(ev, function () { set(key, false); }); });
  });
})();
</script>
<?php endif; ?>
