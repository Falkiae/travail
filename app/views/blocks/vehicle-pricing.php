<?php
require_once __DIR__ . '/_block_helpers.php';

$booking_url = isset($booking_url) ? $booking_url : '#';

$bg     = isset($block['bg']) ? $block['bg'] : 'cream';
$isDark = ($bg === 'blue' || $bg === 'night');
$isRose = ($bg === 'rose');

$eyebrowColor = $isDark ? 'var(--kn-rose-mid)' : ($isRose ? 'var(--kn-rose-600)' : 'var(--kn-blue-600)');
$headingColor = $isDark ? 'var(--kn-white)' : 'var(--kn-night)';

$items = isset($block['items']) && is_array($block['items']) ? $block['items'] : array();
if (!$items) return;

$sizes = array(
    'citadine'    => 'Citadine',
    'berline'     => 'Berline / Break',
    'suv'         => 'SUV / 4x4',
    'utilitaire'  => 'Utilitaire',
);
$places = array(
    'domicile' => 'À domicile',
    'atelier'  => "À l'atelier",
);
// Petite mention sous chaque lieu (pastilles) ; « - » la masque.
$placeNotes = array(
    'domicile' => isset($block['place_note_domicile']) && $block['place_note_domicile'] !== '' ? $block['place_note_domicile'] : 'déplacement offert',
    'atelier'  => isset($block['place_note_atelier']) && $block['place_note_atelier'] !== '' ? $block['place_note_atelier'] : 'Visé, moins cher',
);
foreach ($placeNotes as $k => $v) if (trim($v) === '-') $placeNotes[$k] = '';

$zones = array(
    'sieges'    => array('Sièges & textiles', 'armchair'),
    'habitacle' => array('Habitacle', 'vitres'),
    'ext'       => array('Extérieur', 'voiture'),
    'finitions' => array('Finitions', 'sparkles'),
);
$detailLabel  = !empty($block['detail_label']) ? $block['detail_label'] : 'Voir le détail';
$openDesktop  = isset($block['details_default']) && $block['details_default'] === 'open_desktop';

$style       = (isset($block['selector_style']) && $block['selector_style'] === 'select') ? 'select' : 'pills';
$labelCar    = !empty($block['label_vehicle']) ? $block['label_vehicle'] : 'Mon véhicule';
$labelPlace  = !empty($block['label_place'])   ? $block['label_place']   : 'Lieu';
// Prix exact par défaut : la mention devant le prix n'apparaît que si elle est remplie.
$pricePrefix = isset($block['price_prefix']) ? trim((string) $block['price_prefix']) : '';
// Ligne « ou XX € … » sous le prix : texte selon le lieu proposé en alternative.
$altAtelier  = !empty($block['alt_atelier'])  ? $block['alt_atelier']  : "à l'atelier de Visé";
$altDomicile = !empty($block['alt_domicile']) ? $block['alt_domicile'] : 'chez vous, déplacement offert';
// Garanties sous la grille : une par ligne ; « - » les masque.
$trustRaw = isset($block['trust']) ? (string) $block['trust'] : "Prix ferme et sans surprise\nPaiement après la prestation\nDéplacement offert à domicile";


$defSize  = 'citadine';
$defPlace = 'domicile';

$uid = 'vp-' . (isset($__block_index) ? (int) $__block_index : 0);

if (!function_exists('knVpPrice')) {
    function knVpPrice(array $item, string $size, string $place): string
    {
        $k = 'price_' . $size . '_' . $place;
        return isset($item[$k]) ? trim((string) $item[$k]) : '';
    }
}

if (!function_exists('knVpLines')) {
    function knVpLines($text): array
    {
        $parts = preg_split('/\r\n|\r|\n/', (string) $text);
        return array_values(array_filter(array_map('trim', $parts), 'strlen'));
    }
}
if (!function_exists('knVpOwn')) {
    function knVpOwn(array $item, array $zones): array
    {
        $out = array();
        foreach ($zones as $zk => $_) $out[$zk] = knVpLines(isset($item['det_' . $zk]) ? $item['det_' . $zk] : '');
        return $out;
    }
}
if (!function_exists('knVpFindBase')) {
    function knVpFindBase(array $items, array $item, array $seen)
    {
        $want = mb_strtolower(trim(isset($item['base']) ? (string) $item['base'] : ''));
        if ($want === '' || in_array($want, $seen, true)) return null;
        foreach ($items as $cand) {
            if (mb_strtolower(trim(isset($cand['title']) ? (string) $cand['title'] : '')) === $want) return $cand;
        }
        return null;
    }
}
if (!function_exists('knVpInherited')) {
    // Prestations héritées des formules « de base » (chaînables), par zone.
    function knVpInherited(array $items, array $item, array $zones, array $seen = array()): array
    {
        $out = array();
        foreach ($zones as $zk => $_) $out[$zk] = array();
        $seen[] = mb_strtolower(trim(isset($item['title']) ? (string) $item['title'] : ''));
        $base = knVpFindBase($items, $item, $seen);
        if (!$base) return $out;
        $up  = knVpInherited($items, $base, $zones, $seen);
        $own = knVpOwn($base, $zones);
        $interiorOnly = isset($item['base_scope']) && $item['base_scope'] === 'interior';
        foreach ($zones as $zk => $_) {
            if ($interiorOnly && $zk === 'ext') continue; // on ne reprend pas la partie extérieure
            $merged = $up[$zk];
            foreach ($own[$zk] as $f) {
                $dup = false;
                foreach ($merged as $m) if (mb_strtolower($m) === mb_strtolower($f)) { $dup = true; break; }
                if (!$dup) $merged[] = $f;
            }
            $out[$zk] = $merged;
        }
        return $out;
    }
}
$trust = trim($trustRaw) === '-' ? array() : knVpLines($trustRaw);
$nItems   = count($items);
$featIdx  = 0;
foreach ($items as $i => $it) { if (!empty($it['featured']) && $it['featured'] === 'yes') { $featIdx = $i; break; } }
$ozoneTitle = isset($block['ozone_title']) && $block['ozone_title'] !== '' ? $block['ozone_title'] : 'Option ozone';
$ozoneText  = isset($block['ozone_text']) ? trim((string) $block['ozone_text']) : '';
$ozonePrice = isset($block['ozone_price']) ? trim((string) $block['ozone_price']) : '';
$vpIco = function ($id, $extra = '') {
    $p = array(
        'ok'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'no'    => '<path d="M7 12h10"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'star'  => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z" fill="currentColor" stroke="none"/>',
        'chev'  => '<path d="M6 9l6 6 6-6"/>',
        'cal'   => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'wind'  => '<path d="M3 8h11a3 3 0 1 0-3-3M3 12h16a3 3 0 1 1-3 3M3 16h7"/>',
        'shield'=> '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
    );
    $sw = ($id === 'ok' || $id === 'no') ? '3' : '2';
    return '<svg class="kn-vp-ico ' . $extra . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $sw . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[$id] . '</svg>';
};
?>
<?php $vpAnchor = blockAnchor($block); ?>
<section class="<?php echo blockClasses($block, 'cream', 'kn-vp'); ?>"<?php echo $vpAnchor !== '' ? $vpAnchor : ' id="' . $uid . '"'; ?> data-vp="<?php echo $uid; ?>">
  <div class="container">
    <div class="kn-vp__head">
      <div>
        <?php if (!empty($block['eyebrow'])): ?>
        <span class="kn-eyebrow" style="color:<?php echo $eyebrowColor; ?>;"><?php echo $block['eyebrow']; ?></span>
        <?php endif; ?>
        <?php if (!empty($block['h2'])): ?>
        <h2 class="kn-section__title" style="color:<?php echo $headingColor; ?>;"><?php echo $block['h2']; ?></h2>
        <?php endif; ?>
      </div>
      <?php if (!empty($block['intro'])): ?>
      <p class="kn-vp__intro"><?php echo nl2br(htmlspecialchars($block['intro'])); ?></p>
      <?php endif; ?>
    </div>

    <div class="kn-vp__controls kn-vp__controls--<?php echo $style; ?>">
      <?php if ($style === 'select'): ?>
      <label class="kn-vp__field">
        <span class="kn-vp__label"><?php echo htmlspecialchars($labelCar); ?></span>
        <select class="kn-vp__select" data-vp-size>
          <?php foreach ($sizes as $k => $label): ?>
          <option value="<?php echo $k; ?>"<?php echo $k === $defSize ? ' selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="kn-vp__field">
        <span class="kn-vp__label"><?php echo htmlspecialchars($labelPlace); ?></span>
        <select class="kn-vp__select" data-vp-place>
          <?php foreach ($places as $k => $label): ?>
          <option value="<?php echo $k; ?>"<?php echo $k === $defPlace ? ' selected' : ''; ?>><?php echo htmlspecialchars($label . ($placeNotes[$k] !== '' ? ' (' . $placeNotes[$k] . ')' : '')); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php else: ?>
      <div class="kn-vp__group">
        <span class="kn-vp__label" id="<?php echo $uid; ?>-l1"><?php echo htmlspecialchars($labelCar); ?></span>
        <div class="kn-vp__pills kn-vp__pills--size" role="radiogroup" aria-labelledby="<?php echo $uid; ?>-l1" data-vp-size>
          <?php foreach ($sizes as $k => $label): ?>
          <button type="button" class="kn-vp__pill<?php echo $k === $defSize ? ' is-active' : ''; ?>" role="radio" aria-checked="<?php echo $k === $defSize ? 'true' : 'false'; ?>" data-value="<?php echo $k; ?>"><?php echo htmlspecialchars($label); ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="kn-vp__group">
        <span class="kn-vp__label" id="<?php echo $uid; ?>-l2"><?php echo htmlspecialchars($labelPlace); ?></span>
        <div class="kn-vp__pills kn-vp__pills--place" role="radiogroup" aria-labelledby="<?php echo $uid; ?>-l2" data-vp-place>
          <?php foreach ($places as $k => $label): ?>
          <button type="button" class="kn-vp__pill<?php echo $k === $defPlace ? ' is-active' : ''; ?>" role="radio" aria-checked="<?php echo $k === $defPlace ? 'true' : 'false'; ?>" data-value="<?php echo $k; ?>"><?php echo htmlspecialchars($label); ?><?php if ($placeNotes[$k] !== ''): ?> <small><?php echo htmlspecialchars($placeNotes[$k]); ?></small><?php endif; ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($nItems > 1): ?>
    <p class="kn-vp__hint" aria-hidden="true"><span>Formule <b data-vp-pos><?php echo $featIdx + 1; ?></b> sur <?php echo $nItems; ?></span><span>Glissez pour comparer →</span></p>
    <?php endif; ?>
    <div class="kn-vp__grid" data-vp-track style="--vp-cols:<?php echo min(4, max(1, $nItems)); ?>">
      <?php foreach ($items as $idx => $item):
        $featured = !empty($item['featured']) && $item['featured'] === 'yes';
        $prices = array();
        foreach ($sizes as $sk => $_) {
            foreach ($places as $pk => $__) {
                $prices[$sk][$pk] = knVpPrice($item, $sk, $pk);
            }
        }
        $initial   = $prices[$defSize][$defPlace];
        $features  = isset($item['features']) ? preg_split('/\r\n|\r|\n/', (string) $item['features']) : array();
        $features  = array_values(array_filter(array_map('trim', $features), 'strlen'));
        $zoneSum   = array();
        $zoneDet   = knVpOwn($item, $zones);
        $inherited = knVpInherited($items, $item, $zones);
        $baseItem  = knVpFindBase($items, $item, array(mb_strtolower(trim(isset($item['title']) ? (string) $item['title'] : ''))));
        $hasBase   = $baseItem && array_filter($inherited);
        $extras    = array();
        $hasZones  = false;
        $scopeInt  = isset($item['base_scope']) && $item['base_scope'] === 'interior';
        $hasIn     = !empty($inherited['sieges']) || !empty($inherited['habitacle']);
        $hasOut    = !empty($inherited['ext']);
        $baseScope = ($hasIn && $hasOut) ? 'nettoyage intérieur et extérieur' : ($hasIn ? 'nettoyage intérieur' : ($hasOut ? 'nettoyage extérieur' : ''));
        foreach ($zones as $zk => $_z) {
            $zoneSum[$zk] = isset($item['sum_' . $zk]) ? trim((string) $item['sum_' . $zk]) : '';
            $extras[$zk]  = array();
            foreach ($zoneDet[$zk] as $f) {
                $dup = false;
                foreach ($inherited[$zk] as $m) if (mb_strtolower($m) === mb_strtolower($f)) { $dup = true; break; }
                if (!$dup) $extras[$zk][] = $f;
            }
            if ($zoneSum[$zk] === '' && ($inherited[$zk] || $zoneDet[$zk])) {
                $zoneSum[$zk] = implode(', ', array_slice(array_merge($inherited[$zk], $extras[$zk]), 0, 3));
            }
            if ($zoneSum[$zk] !== '' || $zoneDet[$zk] || $inherited[$zk]) $hasZones = true;
        }
        $title     = isset($item['title']) ? (string) $item['title'] : '';
        $badge     = isset($item['badge']) ? trim((string) $item['badge']) : '';
        $badgeCls  = isset($item['badge_color']) && $item['badge_color'] === 'rose' ? 'rose' : 'blue';
        $ideal     = isset($item['ideal']) ? trim((string) $item['ideal']) : '';
        $desc      = isset($item['desc']) ? trim((string) $item['desc']) : '';
        $duration  = isset($item['duration']) ? trim((string) $item['duration']) : '';
        $inhText   = '';
        if ($hasBase) {
            $bt = isset($baseItem['title']) ? (string) $baseItem['title'] : '';
            $inhText = $scopeInt ? "Tout l'intérieur de « " . $bt . ' », et plus' : 'Toute la formule « ' . $bt . ' », et plus';
        }
        $ctaUrl  = !empty($item['cta_url']) ? $item['cta_url'] : $booking_url;
        $ctaText = !empty($item['cta_text']) ? $item['cta_text'] : 'Prendre RDV';
      ?>
      <article class="kn-vp-card<?php echo $featured ? ' kn-vp-card--featured' : ''; ?>" id="<?php echo $uid . '-c' . $idx; ?>" data-prices="<?php echo htmlspecialchars(json_encode($prices, JSON_UNESCAPED_UNICODE)); ?>">
        <?php if ($featured && $badge !== ''): ?>
        <span class="kn-vp-card__ribbon"><?php echo $vpIco('star'); ?><?php echo htmlspecialchars($badge); ?></span>
        <span class="kn-vp-card__badge kn-vp-card__badge--none" aria-hidden="true"></span>
        <?php else: ?>
        <span class="kn-vp-card__badge kn-vp-card__badge--<?php echo $badge !== '' ? $badgeCls : 'none'; ?>"<?php echo $badge === '' ? ' aria-hidden="true"' : ''; ?>><?php echo htmlspecialchars($badge); ?></span>
        <?php endif; ?>
        <h3 class="kn-vp-card__title"><?php echo htmlspecialchars($title); ?></h3>
        <p class="kn-vp-card__ideal"><?php if ($ideal !== ''): ?>Idéal pour <b><?php echo htmlspecialchars($ideal); ?></b><?php else: echo htmlspecialchars($desc); endif; ?></p>
        <p class="kn-vp-card__price" aria-live="polite">
          <?php if ($pricePrefix !== ''): ?><span class="kn-vp-card__prefix"<?php echo $initial === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($pricePrefix); ?></span><?php endif; ?>
          <span class="kn-vp-card__amount<?php echo $initial === '' ? ' kn-vp-card__amount--quote' : ''; ?>" data-vp-amount><?php echo $initial === '' ? 'Sur devis' : htmlspecialchars($initial); ?></span><span class="kn-vp-card__cur" data-vp-cur<?php echo $initial === '' ? ' hidden' : ''; ?>>€</span>
          <?php if ($duration !== ''): ?><span class="kn-vp-card__dur"><?php echo $vpIco('clock'); ?><?php echo htmlspecialchars($duration); ?></span><?php endif; ?>
        </p>
        <p class="kn-vp-card__alt" data-vp-alt></p>
        <?php if ($hasZones): ?>
        <ul class="kn-vp-sum">
          <?php foreach ($zones as $zk => $z):
            $off = $zoneSum[$zk] === '' && !$zoneDet[$zk] && !$inherited[$zk];
          ?>
          <li<?php echo $off ? ' class="is-off"' : ''; ?>>
            <span class="kn-vp-sum__ico"><?php echo $vpIco($off ? 'no' : 'ok'); ?></span>
            <span class="kn-vp-sum__txt"><strong><?php echo htmlspecialchars($z[0]); ?></strong><?php echo $off ? 'Non inclus' : htmlspecialchars($zoneSum[$zk]); ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php elseif ($features): ?>
        <ul class="kn-vp-sum">
          <?php foreach (array_slice($features, 0, 5) as $f): ?>
          <li><span class="kn-vp-sum__ico"><?php echo $vpIco('ok'); ?></span><span class="kn-vp-sum__txt"><?php echo htmlspecialchars($f); ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <ul class="kn-vp-sum" hidden></ul>
        <?php endif; ?>
        <p class="kn-vp-card__inh"><?php echo htmlspecialchars($inhText); ?></p>
        <?php if ($hasZones && (array_filter($zoneDet) || array_filter($inherited))): ?>
        <details class="kn-vp-more">
          <summary><?php echo htmlspecialchars($detailLabel); ?> <?php echo $vpIco('chev'); ?></summary>
          <?php if ($hasBase): ?>
          <p class="kn-vp-more__inclall">
            <?php if ($scopeInt): ?>
            Tout le nettoyage intérieur de la formule « <?php echo htmlspecialchars($baseItem['title']); ?> » <small>(sans l'extérieur)</small>
            <?php else: ?>
            Tout ce qui est compris dans la formule « <?php echo htmlspecialchars($baseItem['title']); ?> »<?php if ($baseScope !== ''): ?> <small>(<?php echo htmlspecialchars($baseScope); ?>)</small><?php endif; ?>
            <?php endif; ?>
          </p>
          <?php foreach ($zones as $zk => $z): if (!$extras[$zk]) continue; ?>
          <h4><?php echo htmlspecialchars($z[0]); ?> · en plus</h4>
          <ul>
            <?php foreach ($extras[$zk] as $f): ?><li><?php echo htmlspecialchars($f); ?></li><?php endforeach; ?>
          </ul>
          <?php endforeach; ?>
          <?php else: ?>
          <?php foreach ($zones as $zk => $z): if (!$zoneDet[$zk]) continue; ?>
          <h4><?php echo htmlspecialchars($z[0]); ?></h4>
          <ul>
            <?php foreach ($zoneDet[$zk] as $f): ?><li><?php echo htmlspecialchars($f); ?></li><?php endforeach; ?>
          </ul>
          <?php endforeach; ?>
          <?php endif; ?>
        </details>
        <?php elseif (!$hasZones && count($features) > 5): ?>
        <details class="kn-vp-more">
          <summary><?php echo htmlspecialchars($detailLabel); ?> <?php echo $vpIco('chev'); ?></summary>
          <ul><?php foreach ($features as $f): ?><li><?php echo htmlspecialchars($f); ?></li><?php endforeach; ?></ul>
        </details>
        <?php else: ?>
        <div class="kn-vp-more kn-vp-more--empty"></div>
        <?php endif; ?>
        <?php $vpRdv = knIsRdv($ctaUrl, $booking_url); ?>
        <a href="<?php echo htmlspecialchars($ctaUrl); ?>" class="kn-vp-card__cta<?php echo $vpRdv ? ' kn-btn kn-rdv' : ''; ?>"><?php echo $vpRdv ? knRdvIco(16) : $vpIco('cal'); ?><?php echo htmlspecialchars($ctaText); ?></a>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if ($nItems > 1): ?>
    <div class="kn-vp__nav">
      <button type="button" class="kn-vp__arrow" data-vp-prev aria-label="Formule précédente"><?php echo $vpIco('chev', 'kn-vp-ico--left'); ?></button>
      <span class="kn-vp__dots" aria-hidden="true"><?php for ($i = 0; $i < $nItems; $i++): ?><i<?php echo $i === $featIdx ? ' class="is-on"' : ''; ?>></i><?php endfor; ?></span>
      <button type="button" class="kn-vp__arrow" data-vp-next aria-label="Formule suivante"><?php echo $vpIco('chev', 'kn-vp-ico--right'); ?></button>
    </div>
    <?php endif; ?>

    <?php if ($ozoneText !== ''): ?>
    <div class="kn-vp__addon">
      <span class="kn-vp__addon-ico"><?php echo $vpIco('wind'); ?></span>
      <p><strong><?php echo htmlspecialchars($ozoneTitle); ?></strong><?php echo htmlspecialchars($ozoneText); ?></p>
      <?php if ($ozonePrice !== ''): ?><span class="kn-vp__addon-price"><?php echo htmlspecialchars($ozonePrice); ?></span><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($trust): ?>
    <ul class="kn-vp__trust">
      <?php foreach ($trust as $t): ?><li><?php echo $vpIco('shield'); ?><?php echo htmlspecialchars($t); ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if (!empty($block['note'])): ?>
    <p class="kn-vp__note"><?php echo nl2br(htmlspecialchars($block['note'])); ?></p>
    <?php endif; ?>
  </div>
</section>
<script>
(function () {
  var root = document.querySelector('[data-vp="<?php echo $uid; ?>"]');
  if (!root || root.dataset.vpInit) return;
  root.dataset.vpInit = '1';

  var ALT   = { atelier: <?php echo json_encode($altAtelier, JSON_UNESCAPED_UNICODE); ?>, domicile: <?php echo json_encode($altDomicile, JSON_UNESCAPED_UNICODE); ?> };
  var state = { size: '<?php echo $defSize; ?>', place: '<?php echo $defPlace; ?>' };
  var track = root.querySelector('[data-vp-track]');
  var cards = root.querySelectorAll('.kn-vp-card');
  var wide  = window.matchMedia('(min-width: 1000px)');

  function priceOf(card, size, place) {
    var prices = {};
    try { prices = JSON.parse(card.dataset.prices); } catch (e) {}
    return (prices[size] || {})[place] || '';
  }
  function render() {
    var other = state.place === 'domicile' ? 'atelier' : 'domicile';
    cards.forEach(function (card) {
      var p = priceOf(card, state.size, state.place);
      var amount = card.querySelector('[data-vp-amount]');
      var cur = card.querySelector('[data-vp-cur]');
      var prefix = card.querySelector('.kn-vp-card__prefix');
      amount.textContent = p === '' ? 'Sur devis' : p;
      amount.classList.toggle('kn-vp-card__amount--quote', p === '');
      if (cur) cur.hidden = p === '';
      if (prefix) prefix.hidden = p === '';
      amount.classList.remove('is-swapped'); void amount.offsetWidth; amount.classList.add('is-swapped');
      var alt = card.querySelector('[data-vp-alt]');
      var po = priceOf(card, state.size, other);
      alt.textContent = '';
      if (po !== '' && p !== '') {
        alt.appendChild(document.createTextNode('ou '));
        var b = document.createElement('button');
        b.type = 'button';
        b.dataset.vpGo = other;
        b.textContent = po + ' € ' + ALT[other];
        alt.appendChild(b);
      }
    });
  }
  function setState(key, value, quiet) {
    state[key] = value;
    if (!quiet) document.dispatchEvent(new CustomEvent('kn:car', { detail: { size: state.size, place: state.place, from: root.dataset.vp } }));
    root.querySelectorAll('div[data-vp-' + key + '] .kn-vp__pill').forEach(function (b) {
      var on = b.dataset.value === value;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-checked', on ? 'true' : 'false');
    });
    var sel = root.querySelector('select[data-vp-' + key + ']');
    if (sel) sel.value = value;
    render();
  }
  function bindPills(group, key) {
    if (!group) return;
    group.addEventListener('click', function (e) {
      var btn = e.target.closest('.kn-vp__pill');
      if (btn) setState(key, btn.dataset.value);
    });
  }
  // Véhicule et lieu partagés avec le simulateur auto de la page
  document.addEventListener('kn:car', function (e) {
    var d = e.detail || {};
    if (d.from === root.dataset.vp) return;
    if (/^(citadine|berline|suv|utilitaire)$/.test(d.size) && d.size !== state.size) setState('size', d.size, true);
    if (/^(domicile|atelier)$/.test(d.place) && d.place !== state.place) setState('place', d.place, true);
  });
  bindPills(root.querySelector('div[data-vp-size]'), 'size');
  bindPills(root.querySelector('div[data-vp-place]'), 'place');
  var selSize  = root.querySelector('select[data-vp-size]');
  var selPlace = root.querySelector('select[data-vp-place]');
  if (selSize)  selSize.addEventListener('change',  function () { setState('size',  selSize.value); });
  if (selPlace) selPlace.addEventListener('change', function () { setState('place', selPlace.value); });
  track.addEventListener('click', function (e) {
    var b = e.target.closest('[data-vp-go]');
    if (b) setState('place', b.dataset.vpGo);
  });

  // Sur ordinateur, « Voir le détail » ouvre ou ferme le détail de toutes les formules (les lignes restent alignées).
  var syncing = false;
  var details = root.querySelectorAll('details.kn-vp-more');
  details.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (syncing || !wide.matches) return;
      syncing = true;
      details.forEach(function (o) { if (o !== d) o.open = d.open; });
      syncing = false;
    });
  });
<?php if ($openDesktop): ?>
  if (wide.matches) details.forEach(function (d) { d.open = true; });
<?php endif; ?>

  // Carrousel (mobile et tablette) : position, points, flèches.
  var pos = root.querySelector('[data-vp-pos]');
  var dots = root.querySelectorAll('.kn-vp__dots i');
  var prev = root.querySelector('[data-vp-prev]');
  var next = root.querySelector('[data-vp-next]');
  function activeIdx() {
    var r = track.getBoundingClientRect(), c = r.left + r.width / 2, best = 0, bd = Infinity;
    cards.forEach(function (el, i) {
      var b = el.getBoundingClientRect(), d = Math.abs(b.left + b.width / 2 - c);
      if (d < bd) { bd = d; best = i; }
    });
    return best;
  }
  function mark() {
    if (wide.matches || !pos) return;
    var i = activeIdx();
    pos.textContent = i + 1;
    dots.forEach(function (d, k) { d.classList.toggle('is-on', k === i); });
    if (prev) prev.disabled = i === 0;
    if (next) next.disabled = i === cards.length - 1;
  }
  function goTo(i, smooth) {
    var el = cards[Math.max(0, Math.min(cards.length - 1, i))];
    if (!el) return;
    var r = track.getBoundingClientRect(), b = el.getBoundingClientRect();
    var left = track.scrollLeft + (b.left - r.left) - (r.width - b.width) / 2;
    if (smooth && track.scrollTo) track.scrollTo({ left: left, behavior: 'smooth' }); else track.scrollLeft = left;
  }
  if (prev) prev.addEventListener('click', function () { goTo(activeIdx() - 1, true); });
  if (next) next.addEventListener('click', function () { goTo(activeIdx() + 1, true); });
  var ticking = false;
  track.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () { ticking = false; mark(); });
  }, { passive: true });
  if (!wide.matches) { goTo(<?php echo (int) $featIdx; ?>, false); mark(); }

  render();
})();
</script>
