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
    // Vue « zone » : la carte est agrandie sur les communes affichées (zoom, décalage x, décalage y)
    $zoneView = isset($block['map_view']) && $block['map_view'] === 'zone';
    $zm = array(1, 0, 0);
    $proj0 = function ($lat, $lng) use ($cosLat) { return array(($lng - 2.45) * 150 * $cosLat, (51.6 - $lat) * 150); };
    $proj = function ($lat, $lng) use ($proj0, &$zm) { list($x, $y) = $proj0($lat, $lng); return array(round($x * $zm[0] + $zm[1], 1), round($y * $zm[0] + $zm[2], 1)); };
    // Contours réels des provinces (pré-projetés) ; certaines sont mises en avant
    $provinces = require __DIR__ . '/_zone_map_paths.php';
    $hlRaw = isset($block['provinces']) && trim((string) $block['provinces']) !== '' ? (string) $block['provinces'] : 'liege,namur,luxembourg';
    $hl = array_filter(array_map('knZoneNorm', preg_split('/[,;
]+/', $hlRaw)));
    $hl = array_map(function ($k) { return preg_replace('/^province-(de-|du-|d-)?/', '', $k); }, $hl);
    $provLand = ''; $provHl = '';
    foreach ($provinces as $pv) {
        $isHl = $pv['key'] !== '' && in_array($pv['key'], $hl, true);
        $path = '<path d="' . $pv['d'] . '" fill-rule="evenodd"/>';
        if ($isHl) $provHl .= $path; else $provLand .= $path;
    }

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
    // En vue « zone », la carte est assez grande : pas de médaillon
    $useInset = !$zoneView && count($near) + ($atelierNear ? 1 : 0) >= 2;
    if (!$useInset) { $main = array_merge($main, $near); $near = array(); }
    if ($zoneView && count($main) + count($near) >= 2) {
        $pts = array($proj0($atLat, $atLng));
        foreach (array_merge($main, $near) as $it) $pts[] = $proj0($it['lat'], $it['lng']);
        $xs = array_column($pts, 0); $ys = array_column($pts, 1);
        $w = max(max($xs) - min($xs), 20); $h = max(max($ys) - min($ys), 20);
        $z = min(290 / $w, 280 / $h, 3);
        $zm = array($z, round(205 - (min($xs) + max($xs)) / 2 * $z, 2), round(162 - (min($ys) + max($ys)) / 2 * $z, 2));
    }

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

    // Placement des étiquettes : chaque nom essaie à droite, à gauche, au-dessus puis en dessous
    // de son point et ne s'affiche que s'il ne chevauche ni un autre nom ni un autre point.
    // Les communes sans place gardent leur point ; leur nom apparaît au survol (point ou pastille).
    $place = function (array $items, $fit, array $obstacles) {
        $boxes = $obstacles; $dotsBox = array();
        foreach ($items as $i => $it) $dotsBox[$i] = array($it['x'] - $it['r'] - 1, $it['y'] - $it['r'] - 1, $it['x'] + $it['r'] + 1, $it['y'] + $it['r'] + 1, !empty($it['major']) ? 2 : (!empty($it['tier']) ? 1 : 0));
        $over = function ($b, $o) { return $b[0] < $o[2] && $b[2] > $o[0] && $b[1] < $o[3] && $b[3] > $o[1]; };
        // Les noms prioritaires (grandes villes) peuvent passer sur le point d'une petite commune : leur contour les garde lisibles
        $hit = function ($b, $self, $strong) use (&$boxes, &$dotsBox, $over) {
            foreach ($boxes as $o) if ($over($b, $o)) return true;
            foreach ($dotsBox as $j => $o) if ($j !== $self && $o[4] >= $strong && $over($b, $o)) return true;
            return false;
        };
        foreach ($items as $i => $it) {
            $w = mb_strlen($it['label'], 'UTF-8') * $it['fs'] * .56; $h = $it['fs'] * .8; $g = $it['r'] + 3.5;
            $tries = array(
                array($g, $h / 2 - 1, 'start', array($g, -$h / 2, $g + $w, $h / 2)),
                array(-$g, $h / 2 - 1, 'end', array(-$g - $w, -$h / 2, -$g, $h / 2)),
                array(0, -$g - 1, 'middle', array(-$w / 2, -$g - $h - 1, $w / 2, -$g)),
                array(0, $g + $h, 'middle', array(-$w / 2, $g, $w / 2, $g + $h + 1)),
                array($g * .7, -$g * .7, 'start', array($g * .7, -$g * .7 - $h, $g * .7 + $w, -$g * .7)),
                array(-$g * .7, -$g * .7, 'end', array(-$g * .7 - $w, -$g * .7 - $h, -$g * .7, -$g * .7)),
                array($g * .7, $g * .7 + $h, 'start', array($g * .7, $g * .7, $g * .7 + $w, $g * .7 + $h)),
                array(-$g * .7, $g * .7 + $h, 'end', array(-$g * .7 - $w, $g * .7, -$g * .7, $g * .7 + $h)),
            );
            if (isset($it['prefer'])) array_unshift($tries, $tries[$it['prefer']]);
            $items[$i]['lab'] = array($g, $h / 2 - 1, 'start', false);
            $strong = !empty($it['major']) ? 2 : (!empty($it['tier']) ? 1 : 0);
            foreach ($tries as $t) {
                $b = array($it['x'] + $t[3][0] - 1, $it['y'] + $t[3][1] - 1, $it['x'] + $t[3][2] + 1, $it['y'] + $t[3][3] + 1);
                if ($fit($b) && !$hit($b, $i, $strong)) { $boxes[] = $b; $items[$i]['lab'] = array($t[0], $t[1], $t[2], true); break; }
            }
        }
        return $items;
    };
    // Ordre d'importance : grandes villes d'abord, puis l'ordre des pastilles
    $rank = array_flip(array_map('knZoneNorm', $zones));
    $byRank = function ($a, $b) use ($rank) { return ($b['major'] - $a['major']) ?: ($rank[$a['key']] - $rank[$b['key']]); };

    // Carte principale
    $IX = 345; $IY = 72; $IR = 58;
    if ($zoneView && $useInset) {
        // Médaillon dans le coin le plus libre, le plus près possible de Liège
        list($hx, $hy) = $proj($hubLat, $hubLng);
        $best = null;
        foreach (array(array(345, 72), array(65, 72), array(345, 262), array(65, 262)) as $c) {
            $score = 0;
            foreach ($main as $it) { list($x, $y) = $proj($it['lat'], $it['lng']); if (hypot($x - $c[0], $y - $c[1]) < $IR + 16) $score++; }
            $score += hypot($hx - $c[0], $hy - $c[1]) / 1000;
            if ($best === null || $score < $best[0]) $best = array($score, $c);
        }
        list($IX, $IY) = $best[1];
    }
    $items = array();
    foreach ($main as $it) {
        list($x, $y) = $proj($it['lat'], $it['lng']);
        $items[] = $it + array('x' => $x, 'y' => $y, 'r' => $it['major'] ? 6 : 4.5, 'fs' => $it['major'] ? 12.5 : 10.5, 'tier' => $rank[$it['key']] < 4);
    }
    usort($items, $byRank);
    $obst = array();
    if ($useInset) $obst[] = array($IX - $IR - 2, $IY - $IR - 16, $IX + $IR + 2, $IY + $IR + 2);
    list($ax, $ay) = $proj($atLat, $atLng);
    if (!$useInset || !$atelierNear) $obst[] = array($ax - 14, $ay - 14, $ax + 14 + 70, $ay + 14);
    $items = $place($items, function ($b) { return $b[0] >= 0 && $b[2] <= 410 && $b[1] >= -8 && $b[3] <= 332; }, $obst);
    // Points d'abord, noms ensuite : un nom n'est jamais coupé par le point d'une autre commune
    $dots = ''; $labels = '';
    foreach ($items as $it) {
        $g = $dot($it, $it['x'], $it['y'], round($it['lab'][0], 1), round($it['lab'][1], 1), $it['lab'][2], $it['r'], $it['lab'][3], $it['major'] ? '' : ' is-small');
        $cut = strpos($g, '<text');
        $dots .= substr($g, 0, $cut) . '</g>';
        $labels .= preg_replace('/ tabindex="0" role="img" aria-label="[^"]*"/', ' aria-hidden="true"', substr($g, 0, strpos($g, '><circle'))) . '>' . substr($g, $cut);
    }
    $dots .= $labels;
    if (!$useInset || !$atelierNear) $dots .= $atelierPin($ax, $ay, 1.2, false);

    $inset = '';
    if ($useInset) {
        list($lx, $ly) = $proj($hubLat, $hubLng);
        $k = 400;
        $dl = max(hypot($IX - $lx, $IY - $ly), 1); $ux = ($IX - $lx) / $dl; $uy = ($IY - $ly) / $dl;
        $q = function ($lat, $lng) use ($IX, $IY, $k, $cosLat) { return array(round($IX + ($lng - 5.6) * $k * $cosLat, 1), round($IY + (50.68 - $lat) * $k, 1)); };
        $meuse = array(array(50.57, 5.36), array(50.60, 5.50), array(50.635, 5.575), array(50.665, 5.625), array(50.70, 5.67), array(50.74, 5.70), array(50.82, 5.69));
        $path = ''; foreach ($meuse as $i => $m) { $p = $q($m[0], $m[1]); $path .= ($i ? ' L' : 'M') . $p[0] . ' ' . $p[1]; }
        $inset .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="13" class="kn-zmap__focus"/>'
                . ($zoneView
                    ? '<line x1="' . round($lx + 13 * $ux, 1) . '" y1="' . round($ly + 13 * $uy, 1) . '" x2="' . round($IX - $IR * $ux, 1) . '" y2="' . round($IY - $IR * $uy, 1) . '" class="kn-zmap__leader"/>'
                    : '<line x1="' . $lx . '" y1="' . ($ly - 13) . '" x2="' . ($IX - $IR * .5) . '" y2="' . ($IY + $IR * .86) . '" class="kn-zmap__leader"/>')
                . '<circle cx="' . $lx . '" cy="' . $ly . '" r="5" class="kn-zmap__hub"/>'
                . '<circle cx="' . $IX . '" cy="' . $IY . '" r="' . $IR . '" class="kn-zmap__inset"/>'
                . '<clipPath id="kn-zmap-clip-' . $uid . '"><circle cx="' . $IX . '" cy="' . $IY . '" r="' . ($IR - 1) . '"/></clipPath>'
                . '<path d="' . $path . '" class="kn-zmap__river" clip-path="url(#kn-zmap-clip-' . $uid . ')"/>';
        $items = array();
        foreach ($near as $it) {
            list($x, $y) = $q($it['lat'], $it['lng']);
            $items[] = $it + array('x' => $x, 'y' => $y, 'r' => 4.5, 'fs' => 10.5, 'major' => 0) + ($it['key'] === 'liege' ? array('prefer' => 1) : array());
        }
        usort($items, $byRank);
        $obst = array();
        if ($atelierNear) { list($ax, $ay) = $q($atLat, $atLng); $obst[] = array($ax - 70, $ay - 12, $ax + 12, $ay + 12); }
        $items = $place($items, function ($b) use ($IX, $IY, $IR) {
            foreach (array(array($b[0], $b[1]), array($b[2], $b[1]), array($b[0], $b[3]), array($b[2], $b[3])) as $c)
                if (pow($c[0] - $IX, 2) + pow($c[1] - $IY, 2) > pow($IR - 3, 2)) return false;
            return true;
        }, $obst);
        foreach ($items as $it) {
            $inset .= $dot($it, $it['x'], $it['y'], round($it['lab'][0], 1), round($it['lab'][1], 1), $it['lab'][2], 4.5, $it['lab'][3], ' kn-zmap__city--inset');
        }
        if ($atelierNear) { list($ax, $ay) = $q($atLat, $atLng); $inset .= $atelierPin($ax, $ay, 1, true); }
        $inset .= '<text x="' . $IX . '" y="' . ($IY - $IR - 8) . '" text-anchor="middle" class="kn-zmap__cap">Région liégeoise</text>';
    }

    $mapSvg = '<svg class="kn-zmap__svg" viewBox="0 -8 410 340" role="img" aria-label="Carte de la zone d\'intervention : ' . $esc(implode(', ', $zones)) . '">'
        . '<defs><pattern id="kn-zmap-grid-' . $uid . '" width="10" height="10" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r=".8" class="kn-zmap__grid"/></pattern></defs>'
        . ($zm[0] != 1 ? '<clipPath id="kn-zmap-frame-' . $uid . '"><rect x="0" y="-8" width="410" height="340" rx="14"/></clipPath><g clip-path="url(#kn-zmap-frame-' . $uid . ')"><g class="kn-zmap__zoom" transform="matrix(' . round($zm[0], 4) . ' 0 0 ' . round($zm[0], 4) . ' ' . $zm[1] . ' ' . $zm[2] . ')">' : '')
        . '<g class="kn-zmap__land">' . $provLand . '</g>'
        . ($zm[0] != 1 ? '' : '<g fill="url(#kn-zmap-grid-' . $uid . ')">' . $provLand . '</g>')
        . ($provHl !== '' ? '<g class="kn-zmap__prov">' . $provHl . '</g>' : '')
        . ($zm[0] != 1 ? '</g></g>' : '')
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
        <p class="kn-zmap__legend"><?php if ($provHl !== ''): ?><span><i class="kn-zmap__key kn-zmap__key--prov"></i><?php echo htmlspecialchars(!empty($block['legend_prov']) ? $block['legend_prov'] : 'Intervention à domicile dans toute la province'); ?></span><?php endif; ?><span><i class="kn-zmap__key kn-zmap__key--city"></i><?php echo htmlspecialchars(!empty($block['legend_city']) ? $block['legend_city'] : 'Villes repères'); ?></span><span><i class="kn-zmap__key kn-zmap__key--atelier"></i>Atelier de dépôt</span></p>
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
