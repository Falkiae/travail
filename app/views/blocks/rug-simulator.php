<?php
require_once __DIR__ . '/_block_helpers.php';
require_once __DIR__ . '/_rug_config.php';

$cfg   = knRugLoad();
$live  = \App\Core\BookingApi::enabled(\App\Core\Database::getInstance()); // prix et passages fournis par la plateforme de réservation
$uid   = 'rug-' . (isset($__block_index) ? (int) $__block_index : 0);
$t     = function ($k, $def) use ($block) { return isset($block[$k]) && trim((string) $block[$k]) !== '' ? (string) $block[$k] : $def; };
$e     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$eur   = function ($n) { return number_format((float) $n, 0, ',', ' ') . ' €'; };
// Texte libre du bloc : échappé, **gras**, {champs} remplacés, espaces insécables avant ? ! : et unités.
$rich  = function ($txt, array $vars = array()) {
    $h = htmlspecialchars((string) $txt, ENT_QUOTES, 'UTF-8');
    $h = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $h);
    $h = strtr($h, $vars);
    $h = preg_replace('/ ([?!:;»])/u', '&nbsp;$1', $h);
    return preg_replace('/(\d) (secondes?|minutes?|jours?|€)/u', '$1&nbsp;$2', $h);
};
$m2fmt = function ($w, $l) { return rtrim(rtrim(number_format($w * $l / 10000, 1, ',', ''), '0'), ','); };

$dates   = knRugDates($cfg);
$dropDates = knRugDropDates($cfg);
$incl    = knRugLines($cfg['txt']['included']);
$reserve = knRugLines($cfg['txt']['reserves']);
$stamp   = \App\Controllers\ContactController::stamp();
$token   = \App\Controllers\ContactController::token();
$minOrd  = (int) round((float) $cfg['min_order']);
$first   = $cfg['sizes'] ? $cfg['sizes'][min(1, count($cfg['sizes']) - 1)] : array('w' => 200, 'l' => 290);
$cgvUrl  = $cfg['txt']['cgv_url'];
$engHtml = $e($cfg['txt']['engagement']);
if ($cgvUrl !== '') $engHtml = preg_replace('/conditions générales/u', '<a href="' . $e($cgvUrl) . '" target="_blank" rel="noopener">conditions générales</a>', $engHtml, 1);
$engHtml = preg_replace("/^(Je m(?:'|&#039;)engage à être présent)/u", '<strong>$1</strong>', $engHtml, 1);
$cal = '<svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M9 14.5l2 2 4-4"/></svg>';
$disc    = (int) $cfg['dropoff_discount'];
$zoneTxt = $cfg['txt']['zone'];
$pin = '<svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
$clock = '<svg class="kn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>';
$rugMaxL = 1; foreach ($cfg['sizes'] as $s) $rugMaxL = max($rugMaxL, $s['l'], $s['w']);
$rugBox = function ($w, $l, $max, $ref = 0) { $s = $max / ($ref > 0 ? $ref : max($w, $l)); return '<span class="kn-rug__mat" aria-hidden="true" style="width:' . max(18, round($w * $s)) . 'px;height:' . max(18, round($l * $s)) . 'px"></span>'; };
?>
<?php
$__rugSizesBlock = false;
if (isset($blocks) && is_array($blocks)) foreach ($blocks as $__b) if (is_array($__b) && ($__b['type'] ?? '') === 'rug-sizes') { $__rugSizesBlock = true; break; }
$__rugSizesHere = !$__rugSizesBlock && $cfg['sizes'] && $t('show_sizes', '1') !== '0';
if ($__rugSizesHere) { $__simBlock = $block; $block = array_merge($block, array('bg' => 'alt')); include __DIR__ . '/_rug_sizes.php'; $block = $__simBlock; }
?>

<section class="<?php echo blockClasses(array_merge(array('bg' => 'white'), array_filter($block, function ($v) { return $v !== ''; })), 'white', 'kn-rug-sim'); ?>" id="simulateur" data-rug="<?php echo $uid; ?>">
  <div class="container">
    <header class="kn-rug__head">
      <span class="kn-eyebrow"><?php echo $e($t('sim_eyebrow', "SIMULATEUR · DEMANDE D'ENLÈVEMENT")); ?></span>
      <h2 class="kn-section__title"><?php echo $e($t('sim_h2', 'Votre prix exact, puis on passe le chercher')); ?></h2>
      <p class="kn-rug__intro"><?php echo $e($t('sim_intro', "Entrez les dimensions de vos tapis, choisissez le jour de l'enlèvement : c'est fait en 2 minutes.")); ?></p>
      <?php if ($zoneTxt !== '' && !$__rugSizesHere && !$__rugSizesBlock): ?><p class="kn-rug__zone"><?php echo $pin; ?><span><?php echo $e($zoneTxt); ?></span></p><?php endif; ?>
    </header>

    <form class="kn-rug__grid" action="/contact/send" method="POST" novalidate data-rug-form>
      <input type="hidden" name="form" value="rug">
      <input type="hidden" name="_token" value="<?php echo $e($token); ?>">
      <input type="hidden" name="ts" value="<?php echo $e($stamp['ts']); ?>">
      <input type="hidden" name="sig" value="<?php echo $e($stamp['sig']); ?>">
      <input type="hidden" name="page" value="">
      <input type="hidden" name="rugs" value="" data-rug-field>
      <input type="hidden" name="slot_label" value="">
      <?php if ($disc <= 0): ?><input type="hidden" name="mode" value="home"><?php endif; ?>
      <div class="kn-contact__trap" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

      <div class="kn-rug__card kn-rug__card--rugs">
        <p class="kn-rug__step"><b>1</b>Vos tapis</p>
        <div data-rug-rows></div>
        <div class="kn-rug__preview" data-rug-preview aria-hidden="true"></div>
        <button type="button" class="kn-rug__add" data-rug-add>+ Ajouter un autre tapis</button>
        <p class="kn-rug__hint">Mesurez sans les franges. Tapis rond : indiquez le diamètre dans les deux champs.</p>
      </div>

      <aside class="kn-rug__sum" aria-live="polite">
        <span class="kn-rug__sum-lab">Votre prix tout compris</span>
        <div class="kn-rug__total" data-rug-total>—</div>
        <div class="kn-rug__sub" data-rug-sub></div>
        <div class="kn-rug__min" data-rug-min hidden>Forfait minimum de <?php echo $eur($minOrd); ?> par demande : il couvre l'enlèvement et le retour à domicile.</div>
        <div class="kn-rug__disc" data-rug-multi hidden>−<?php echo (int) round(($cfg['multi_bp'] ?? 1000) / 100); ?> % dès le 2<sup>e</sup> tapis : <b data-rug-multi-v></b> déduits</div>
        <div class="kn-rug__disc" data-rug-disc hidden>Dépôt et retrait à l'atelier : −<?php echo $disc; ?> € déduits</div>
        <?php if ($cfg['txt']['return'] !== ''): ?><p class="kn-rug__delay"><?php echo $clock; ?><span><?php echo $e($cfg['txt']['return']); ?></span></p><?php endif; ?>
        <ul class="kn-rug__incl"><?php foreach ($incl as $li): ?><li<?php echo preg_match('/enl[eè]vement|domicile/iu', $li) ? ' data-home-only' : ''; ?>><?php echo $e($li); ?></li><?php endforeach; ?></ul>
        <a class="kn-btn kn-rdv kn-rdv--on-dark kn-rug__go" href="#rug-step2-<?php echo $uid; ?>"><?php echo knRdvIco(16); ?><span data-rug-golab>Je réserve l'enlèvement</span></a>
        <p class="kn-rug__sum-note">Aucun paiement en ligne · prix fixe, sans surprise</p>
        <?php if ($reserve): ?>
        <details class="kn-rug__reserves"><summary>Bon à savoir</summary><ul><?php foreach ($reserve as $li): ?><li><?php echo $e($li); ?></li><?php endforeach; ?></ul></details>
        <?php endif; ?>
      </aside>

      <div class="kn-rug__card kn-rug__card--form" id="rug-step2-<?php echo $uid; ?>">
        <p class="kn-rug__step"><b>2</b><span data-rug-steplab>Enlèvement à domicile</span></p>
        <?php if ($disc > 0): ?>
        <fieldset class="kn-rug__fs kn-rug__modes">
          <legend class="kn-rug__label" style="margin-top:0">Comment nous confiez-vous votre tapis ?</legend>
          <label class="kn-rug__mode"><input type="radio" name="mode" value="home" checked><span><strong>Enlèvement et retour à domicile</strong><small><?php echo $e($zoneTxt !== '' ? 'Province de Liège' : 'On vient le chercher chez vous'); ?> · prix affiché</small></span></label>
          <label class="kn-rug__mode"><input type="radio" name="mode" value="atelier"><span><strong><?php echo $e($cfg['txt']['dropoff_label']); ?></strong><small>Atelier de Visé · <b>−<?php echo $disc; ?> €</b></small></span></label>
        </fieldset>
        <p class="kn-rug__dropinfo" data-rug-dropinfo hidden><?php echo $pin; ?><span><?php echo $e($cfg['txt']['dropoff_info']); ?> <a href="<?php echo $e($cfg['txt']['dropoff_maps']); ?>" target="_blank" rel="noopener">Itinéraire Google Maps ↗</a></span></p>
        <?php endif; ?>
        <div class="kn-rug__cols">
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-name">Prénom et nom</label><input id="<?php echo $uid; ?>-name" name="name" autocomplete="name" required maxlength="100"><p class="kn-rug__err" data-error-for="name"></p></div>
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-phone">Téléphone</label><input id="<?php echo $uid; ?>-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30"><p class="kn-rug__err" data-error-for="phone"></p></div>
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-email">E-mail</label><input id="<?php echo $uid; ?>-email" name="email" type="email" autocomplete="email" required maxlength="190"><p class="kn-rug__err" data-error-for="email"></p></div>
          <div class="kn-rug__field kn-rug__addr" data-home-only>
            <label for="<?php echo $uid; ?>-street">Adresse d'enlèvement</label>
            <div class="kn-rug__addr-row">
              <input id="<?php echo $uid; ?>-street" name="street" autocomplete="address-line1" maxlength="150" placeholder="Rue" aria-label="Rue">
              <input id="<?php echo $uid; ?>-number" name="number" autocomplete="off" maxlength="20" placeholder="N°" aria-label="Numéro">
            </div>
            <div class="kn-rug__addr-row kn-rug__addr-row--city">
              <input id="<?php echo $uid; ?>-postal" name="postal_code" autocomplete="postal-code" inputmode="numeric" maxlength="4" placeholder="Code postal" aria-label="Code postal">
              <input id="<?php echo $uid; ?>-city" name="city" autocomplete="address-level2" maxlength="100" placeholder="Commune" aria-label="Commune">
            </div>
            <p class="kn-rug__err" data-error-for="address"></p><p class="kn-rug__err" data-error-for="street"></p><p class="kn-rug__err" data-error-for="postal_code"></p>
            <p class="kn-rug__out" data-rug-out hidden><span><?php echo $e($cfg['txt']['zone_out']); ?></span><?php if ($disc > 0): ?> <button type="button" data-rug-toatelier>Choisir le dépôt à l'atelier (−<?php echo $disc; ?> €)</button><?php endif; ?></p>
          </div>
        </div>

        <div data-home-only>
        <fieldset class="kn-rug__fs">
          <legend class="kn-rug__label">Jour de passage</legend>
          <?php if ($live): ?>
          <div class="kn-rug__days" role="radiogroup" data-rug-livedays="date"></div>
          <p class="kn-rug__hint" data-rug-livehint="date">Indiquez votre adresse : les jours où notre tournée passe près de chez vous s'affichent ici.</p>
          <?php elseif ($dates): ?>
          <div class="kn-rug__days" role="radiogroup">
            <?php foreach ($dates as $i => $d): $ts = strtotime($d['date']); ?>
            <label class="kn-rug__day"><input type="radio" name="date" value="<?php echo $e($d['date']); ?>" data-slots="<?php echo $e(json_encode($d['slots'], JSON_UNESCAPED_UNICODE)); ?>"<?php echo $i === 0 ? ' required' : ''; ?>>
              <span><small><?php echo $e(knRugDayName($d['dow'], true)); ?></small><strong><?php echo (int) date('j', $ts); ?></strong><small><?php echo $e(knRugMonth((int) date('n', $ts), true)); ?></small></span></label>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p class="kn-rug__hint">Aucune date disponible en ligne pour le moment : laissez vos coordonnées, nous vous appelons pour convenir d'un passage.</p>
          <?php endif; ?>
          <p class="kn-rug__err" data-error-for="date"></p>
        </fieldset>
        <fieldset class="kn-rug__fs" data-rug-slotbox hidden>
          <legend class="kn-rug__label">Créneau horaire</legend>
          <div class="kn-rug__slots" data-rug-slots role="radiogroup"></div>
          <p class="kn-rug__err" data-error-for="slot"></p>
        </fieldset>
        <?php if ($cfg['txt']['return'] !== ''): ?><p class="kn-rug__hint"><?php echo $e($cfg['txt']['return']); ?></p><?php endif; ?>
        </div>

        <?php if ($disc > 0): ?>
        <div data-atelier-only hidden>
        <fieldset class="kn-rug__fs">
          <legend class="kn-rug__label">Jour de dépôt à l'atelier</legend>
          <?php if ($live): ?>
          <div class="kn-rug__days" role="radiogroup" data-rug-livedays="drop_date"></div>
          <p class="kn-rug__hint" data-rug-livehint="drop_date">Chargement des créneaux de dépôt…</p>
          <?php elseif ($dropDates): ?>
          <div class="kn-rug__days" role="radiogroup">
            <?php foreach ($dropDates as $d): $ts = strtotime($d['date']); ?>
            <label class="kn-rug__day"><input type="radio" name="drop_date" value="<?php echo $e($d['date']); ?>" data-slots="<?php echo $e(json_encode($d['slots'], JSON_UNESCAPED_UNICODE)); ?>">
              <span><small><?php echo $e(knRugDayName($d['dow'], true)); ?></small><strong><?php echo (int) date('j', $ts); ?></strong><small><?php echo $e(knRugMonth((int) date('n', $ts), true)); ?></small></span></label>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p class="kn-rug__hint">Aucun créneau de dépôt disponible en ligne pour le moment : laissez vos coordonnées, nous vous appelons pour convenir du dépôt.</p>
          <?php endif; ?>
          <p class="kn-rug__err" data-error-for="drop_date"></p>
        </fieldset>
        <fieldset class="kn-rug__fs" data-rug-dropslotbox hidden>
          <legend class="kn-rug__label">Créneau de dépôt</legend>
          <div class="kn-rug__slots" data-rug-dropslots role="radiogroup"></div>
          <p class="kn-rug__err" data-error-for="drop_slot"></p>
        </fieldset>
        <?php if ($cfg['txt']['return'] !== ''): ?><p class="kn-rug__hint"><?php echo $e($cfg['txt']['return']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="kn-rug__field"><label for="<?php echo $uid; ?>-msg">Matière, taches, animaux… <small>(facultatif)</small></label><textarea id="<?php echo $uid; ?>-msg" name="notes" rows="2" maxlength="1500" placeholder="Ex. : tapis en laine, tache de café, un chat à la maison"></textarea></div>

        <div class="kn-rug__checks">
          <label class="kn-rug__check kn-rug__check--key" data-home-only><input type="checkbox" name="engagement" value="1" required><span><?php echo $engHtml; ?></span></label>
          <p class="kn-rug__err" data-error-for="engagement" data-home-only></p>
          <label class="kn-rug__check"><input type="checkbox" name="consent" value="1" required><span>J'accepte que Keepnew utilise mes coordonnées pour traiter ma demande.</span></label>
          <p class="kn-rug__err" data-error-for="consent"></p>
        </div>

        <button class="kn-btn kn-rdv kn-rug__submit" type="submit"><?php echo knRdvIco(16); ?><span data-rug-cta><?php echo $e($cfg['txt']['cta']); ?></span></button>
        <p class="kn-rug__status" data-rug-status role="alert" hidden></p>
        <div class="kn-rug__trust"><span>✓ Sans paiement en ligne</span><span data-home-only>✓ Passage confirmé par téléphone</span><span>✓ Prix fixe, sans surprise</span></div>
      </div>

      <div class="kn-rug__card kn-rug__ok" data-rug-ok tabindex="-1" hidden>
        <p class="kn-rug__ok-ico" aria-hidden="true">✓</p>
        <p class="kn-rug__ok-title">Demande envoyée</p>
        <p><?php echo $e($cfg['txt']['success']); ?></p>
        <p data-rug-manage hidden><a class="kn-btn kn-btn-outline" href="#" target="_blank" rel="noopener">Suivre ma demande</a></p>
      </div>
    </form>
  </div>
</section>
<script>
(function () {
  var root = document.querySelector('[data-rug="<?php echo $uid; ?>"]');
  if (!root || root.dataset.init) return; root.dataset.init = '1';
  var form = root.querySelector('[data-rug-form]'), rowsBox = root.querySelector('[data-rug-rows]');
  var list = [[<?php echo (int) $first['l']; ?>, <?php echo (int) $first['w']; ?>]], timer = null, seq = 0;
  var CTA = <?php echo json_encode($cfg['txt']['cta'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>, MIN = <?php echo $minOrd; ?>, ZONES = <?php echo json_encode(knRugZoneRanges((string) $cfg['zone_postcodes'])); ?>;
  var LIVE = <?php echo $live ? 'true' : 'false'; ?>, lastZone = true;
  function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;'); }
  function fv(n) { var el = form.elements[n]; return el ? String(el.value).trim() : ''; }
  function addrText() { return [fv('street') + ' ' + fv('number'), fv('postal_code') + ' ' + fv('city')].map(function (x) { return x.trim(); }).filter(Boolean).join(', '); }
  function mode() { var m = form.querySelector('input[name="mode"]:checked') || form.querySelector('input[name="mode"]'); return m ? m.value : 'home'; }
  function inZone(a) { var m = String(a).match(/(^|\D)(\d{4})(?!\d)/g); if (!ZONES.length || !m) return true; var pc = parseInt(m[m.length - 1].replace(/\D/g, ''), 10); return ZONES.some(function (z) { return pc >= z[0] && pc <= z[1]; }); }
  function fr(n) { return n.toLocaleString('fr-BE', { maximumFractionDigits: 1 }); }
  function eur(n) { return n.toLocaleString('fr-BE', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }) + ' €'; }
  function track(ev, data) { window.dataLayer = window.dataLayer || []; var o = { event: ev }; for (var k in data) o[k] = data[k]; window.dataLayer.push(o); }
  function valid(r) { return r[0] >= 20 && r[1] >= 20 && r[0] <= 2000 && r[1] <= 2000; }

  function render() {
    rowsBox.innerHTML = list.map(function (r, i) {
      return '<div class="kn-rug__row"><div class="kn-rug__field"><label>Longueur</label><div class="kn-rug__in"><input inputmode="numeric" maxlength="4" value="' + (r[0] || '') + '" data-i="' + i + '" data-k="0" aria-label="Longueur du tapis ' + (i + 1) + ' en cm"><span>cm</span></div></div>'
        + '<div class="kn-rug__field"><label>Largeur</label><div class="kn-rug__in"><input inputmode="numeric" maxlength="4" value="' + (r[1] || '') + '" data-i="' + i + '" data-k="1" aria-label="Largeur du tapis ' + (i + 1) + ' en cm"><span>cm</span></div></div>'
        + (list.length > 1 ? '<button type="button" class="kn-rug__del" data-del="' + i + '" aria-label="Retirer ce tapis">×</button>' : '') + '</div>';
    }).join('');
    quote();
  }
  function preview() {
    var r = list[list.length - 1], box = root.querySelector('[data-rug-preview]');
    if (!valid(r)) { box.innerHTML = ''; return; }
    var s = 100 / Math.max(r[0], r[1]);
    box.innerHTML = '<span class="kn-rug__mat" style="width:' + Math.max(18, Math.round(r[1] * s)) + 'px;height:' + Math.max(18, Math.round(r[0] * s)) + 'px"></span><span>' + r[1] + ' × ' + r[0] + ' cm · ' + fr(r[0] * r[1] / 10000) + ' m²</span>';
  }
  function quote() {
    preview();
    clearTimeout(timer);
    timer = setTimeout(function () {
      var id = ++seq, q = list.map(function (r) { return (r[0] || 0) + 'x' + (r[1] || 0); }).join(',');
      form.querySelector('[data-rug-field]').value = q;
      var url = '/tapis/prix?r=' + encodeURIComponent(q) + '&mode=' + mode();
      if (LIVE && mode() !== 'atelier') ['street', 'number', 'postal_code', 'city'].forEach(function (k) { url += '&' + k + '=' + encodeURIComponent(fv(k)); });
      fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); }).then(function (j) {
          if (id !== seq) return;
          var n = list.filter(valid).length;
          root.querySelector('[data-rug-total]').textContent = j.total ? eur(j.total) : '—';
          root.querySelector('[data-rug-sub]').textContent = n ? n + ' tapis · ' + fr(j.m2 || 0) + ' m²' : 'Entrez les dimensions de votre tapis';
          root.querySelector('[data-rug-min]').hidden = !j.min_applied || mode() === 'atelier';
          var dd = root.querySelector('[data-rug-disc]'); if (dd) dd.hidden = !j.discount;
          var mu = root.querySelector('[data-rug-multi]'); if (mu) { mu.hidden = !(j.multi > 0); if (j.multi > 0) mu.querySelector('[data-rug-multi-v]').textContent = '−' + eur(j.multi); }
          if (j.total) track('simulateur_tapis_prix', { tapis: n, total: j.total });
          if (LIVE) renderLive(j);
        }).catch(function () {});
    }, 220);
  }
  rowsBox.addEventListener('input', function (ev) {
    var t = ev.target; if (!t.dataset.i) return;
    t.value = t.value.replace(/[^0-9]/g, '');
    list[+t.dataset.i][+t.dataset.k] = parseInt(t.value, 10) || 0;
    quote();
  });
  rowsBox.addEventListener('click', function (ev) {
    var d = ev.target.closest('[data-del]'); if (!d) return;
    list.splice(+d.dataset.del, 1); render();
  });
  root.querySelector('[data-rug-add]').addEventListener('click', function () {
    if (list.length >= 10) return;
    list.push([0, 0]); render();
    var ins = rowsBox.querySelectorAll('input'); ins[ins.length - 2].focus();
  });
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-rug-size]');
    if (b) {
      var p = b.dataset.rugSize.split('x');
      list = [[+p[0], +p[1]]]; render();
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      track('simulateur_tapis_taille', { taille: b.dataset.rugSize });
      return;
    }
    var a = ev.target.closest('[data-rug-other]');
    if (a) {
      ev.preventDefault(); ev.stopImmediatePropagation();
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(function () { var f = rowsBox.querySelector('input'); if (f) { f.focus({ preventScroll: true }); f.select(); } }, 500);
      track('simulateur_tapis_autre_taille', {});
    }
  }, true);
  root.querySelector('.kn-rug__go').addEventListener('click', function (ev) {
    ev.preventDefault(); ev.stopImmediatePropagation();
    var f = root.querySelector('.kn-rug__card--form');
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(function () { var n = form.elements.name; if (n) n.focus({ preventScroll: true }); }, 450);
  });

  // Passages fournis par la plateforme de réservation
  function renderDays(name, days, hint) {
    var box = root.querySelector('[data-rug-livedays="' + name + '"]'), h = root.querySelector('[data-rug-livehint="' + name + '"]');
    if (!box) return;
    var cur = form.querySelector('input[name="' + name + '"]:checked'), keep = cur ? cur.value : '';
    box.innerHTML = days.map(function (d) {
      return '<label class="kn-rug__day"><input type="radio" name="' + name + '" value="' + esc(d.date) + '" data-long="' + esc(d.long) + '" data-slots="' + esc(JSON.stringify(d.slots)) + '">'
        + '<span><small>' + esc(d.dow) + '</small><strong>' + (+d.d) + '</strong><small>' + esc(d.m) + '</small></span></label>';
    }).join('');
    if (h) { h.textContent = hint; h.hidden = !hint; }
    var sBox = name === 'date' ? slotBox : dropBox, sEl = name === 'date' ? slots : dropSlots;
    var again = keep ? box.querySelector('input[value="' + keep + '"]') : null;
    if (again) { again.checked = true; again.dispatchEvent(new Event('change', { bubbles: true })); }
    else if (sBox) { sBox.hidden = true; sEl.innerHTML = ''; }
  }
  function renderLive(j) {
    var home = mode() !== 'atelier', none = home ? "Aucun passage disponible en ligne pour le moment : envoyez votre demande, nous vous appelons pour convenir d'un passage."
      : 'Aucun créneau de dépôt en ligne pour le moment : envoyez votre demande, nous vous appelons pour convenir du dépôt.';
    if (j.offline) { renderDays(home ? 'date' : 'drop_date', [], "Les passages ne peuvent pas être affichés pour l'instant : envoyez votre demande, nous vous appelons pour convenir d'un créneau."); return; }
    if (!j.live) return;
    if (!home) { renderDays('drop_date', j.days || [], (j.days || []).length ? '' : (list.some(valid) ? none : 'Indiquez les dimensions de votre tapis.')); return; }
    lastZone = j.in_zone !== false;
    if (!lastZone && !j.need_address) outBox.hidden = false;
    var hint = !list.some(valid) ? 'Indiquez les dimensions de votre tapis.' : (j.need_address ? "Indiquez votre adresse : les jours où notre tournée passe près de chez vous s'affichent ici." : (!lastZone ? '' : ((j.days || []).length ? '' : none)));
    renderDays('date', lastZone ? (j.days || []) : [], hint);
  }

  // Mode : enlèvement à domicile ou dépôt à l'atelier
  var outBox = root.querySelector('[data-rug-out]');
  function applyMode() {
    var home = mode() !== 'atelier';
    root.querySelectorAll('[data-home-only]').forEach(function (el) { el.hidden = !home; });
    root.querySelectorAll('[data-atelier-only]').forEach(function (el) { el.hidden = home; });
    var di = root.querySelector('[data-rug-dropinfo]'); if (di) di.hidden = home;
    root.querySelector('[data-rug-steplab]').textContent = home ? 'Enlèvement à domicile' : "Dépôt à l'atelier";
    root.querySelector('[data-rug-golab]').textContent = home ? "Je réserve l'enlèvement" : 'Je dépose mon tapis';
    root.querySelector('[data-rug-cta]').textContent = home ? CTA : 'Envoyer ma demande de dépôt';
    if (!home) outBox.hidden = true;
    quote();
  }
  form.addEventListener('change', function (ev) { if (ev.target.name === 'mode') { applyMode(); track('simulateur_tapis_mode', { mode: mode() }); } });
  ['street', 'number', 'postal_code', 'city'].forEach(function (k) {
    var el = form.elements[k]; if (!el) return;
    el.addEventListener('change', function () {
      if (mode() !== 'atelier' && fv('postal_code').length === 4) outBox.hidden = inZone(addrText());
      setErr('address', ''); setErr(k, '');
      if (LIVE) quote();
    });
    el.addEventListener('input', function () {
      if (k === 'postal_code') el.value = el.value.replace(/[^0-9]/g, '');
      if (!outBox.hidden && inZone(addrText())) outBox.hidden = true;
      if (LIVE && k === 'postal_code' && el.value.length === 4) quote();
    });
  });
  var toA = root.querySelector('[data-rug-toatelier]');
  if (toA) toA.addEventListener('click', function () { var r = form.querySelector('input[name="mode"][value="atelier"]'); r.checked = true; applyMode(); setErr('address', ''); r.focus(); });

  // Créneaux selon le jour choisi
  var slotBox = root.querySelector('[data-rug-slotbox]'), slots = root.querySelector('[data-rug-slots]');
  var dropBox = root.querySelector('[data-rug-dropslotbox]'), dropSlots = root.querySelector('[data-rug-dropslots]');
  form.addEventListener('change', function (ev) {
    var n = ev.target.name;
    if (n !== 'date' && n !== 'drop_date') return;
    var sName = n === 'date' ? 'slot' : 'drop_slot', box = n === 'date' ? slotBox : dropBox, el = n === 'date' ? slots : dropSlots;
    if (!box) return;
    var keep = form.querySelector('input[name="' + sName + '"]:checked'); keep = keep ? keep.value : '';
    var arr = JSON.parse(ev.target.dataset.slots || '[]');
    el.innerHTML = arr.map(function (s, i) {
      var id = '<?php echo $uid; ?>-' + sName + i, val = typeof s === 'string' ? s : s.v, lab = typeof s === 'string' ? s : s.l;
      return '<label class="kn-rug__slot" for="' + id + '"><input type="radio" id="' + id + '" name="' + sName + '" value="' + esc(val) + '" data-label="' + esc(lab) + '"' + ((keep === val || arr.length === 1) ? ' checked' : '') + '><span>' + esc(lab) + '</span></label>';
    }).join('');
    box.hidden = false;
    setErr(n, ''); setErr(sName, '');
  });

  // Envoi
  var status = root.querySelector('[data-rug-status]'), btn = form.querySelector('.kn-rug__submit');
  function setErr(n, m) { var p = form.querySelector('[data-error-for="' + n + '"]'); if (p) p.textContent = m; }
  function clear() { form.querySelectorAll('[data-error-for]').forEach(function (p) { p.textContent = ''; }); status.hidden = true; }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault(); clear();
    var bad = [];
    function v(n, m, el) { setErr(n, m); bad.push(el || form.elements[n]); }
    if (!list.some(valid)) v('rugs', '', rowsBox.querySelector('input'));
    if (form.elements.name.value.trim().length < 2) v('name', 'Indiquez votre nom.');
    if (!/^[0-9 +().\-]{6,30}$/.test(form.elements.phone.value.trim())) v('phone', 'Indiquez un numéro de téléphone.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.elements.email.value.trim())) v('email', 'Indiquez une adresse e-mail valide.');
    if (mode() !== 'atelier') {
      if (fv('street').length < 3) v('address', "Indiquez la rue de l'adresse d'enlèvement.", form.elements.street);
      else if (!/^\d{4}$/.test(fv('postal_code')) || fv('city').length < 2) v('address', 'Indiquez le code postal et la commune.', fv('postal_code').length === 4 ? form.elements.city : form.elements.postal_code);
      else if (!inZone(addrText()) || (LIVE && !lastZone)) { outBox.hidden = false; bad.push(form.elements.postal_code); }
      var dIn = form.querySelector('input[name="date"]');
      if (dIn && !form.querySelector('input[name="date"]:checked')) v('date', 'Choisissez un jour de passage.', dIn);
      else if (dIn && !form.querySelector('input[name="slot"]:checked')) v('slot', 'Choisissez un créneau.', slots.querySelector('input'));
      if (!form.elements.engagement.checked) v('engagement', 'Cette case est nécessaire pour confirmer l’enlèvement.');
    } else {
      var ddIn = form.querySelector('input[name="drop_date"]');
      if (ddIn && !form.querySelector('input[name="drop_date"]:checked')) v('drop_date', 'Choisissez votre jour de dépôt.', ddIn);
      else if (ddIn && !form.querySelector('input[name="drop_slot"]:checked')) v('drop_slot', 'Choisissez un créneau de dépôt.', dropSlots.querySelector('input'));
    }
    if (!form.elements.consent.checked) v('consent', 'Merci de cocher la case pour que nous puissions traiter votre demande.');
    if (bad.length) { if (bad[0]) bad[0].focus(); if (!list.some(valid)) { status.textContent = 'Indiquez les dimensions de votre tapis.'; status.hidden = false; } return; }
    form.elements.page.value = location.pathname;
    var dSel = form.querySelector('input[name="' + (mode() === 'atelier' ? 'drop_date' : 'date') + '"]:checked'), sSel = form.querySelector('input[name="' + (mode() === 'atelier' ? 'drop_slot' : 'slot') + '"]:checked');
    form.elements.slot_label.value = dSel && sSel ? (dSel.dataset.long || dSel.value) + ', ' + (sSel.dataset.label || sSel.value) : '';
    form.querySelector('[data-rug-field]').value = list.filter(valid).map(function (r) { return r[0] + 'x' + r[1]; }).join(',');
    btn.disabled = true; btn.classList.add('is-loading');
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }, function () { return { s: r.status, j: {} }; }); })
      .then(function (res) {
        if (res.j && res.j.ok) {
          track('demande_tapis', { mode: mode(), tapis: list.filter(valid).length, total: parseInt((root.querySelector('[data-rug-total]').textContent || '0').replace(/\D/g, ''), 10) || 0 });
          root.querySelector('.kn-rug__card--form').hidden = true;
          var ok = root.querySelector('[data-rug-ok]'); ok.hidden = false; ok.focus();
          if (res.j.manage_url) { var mg = root.querySelector('[data-rug-manage]'); mg.querySelector('a').href = res.j.manage_url; mg.hidden = false; }
          ok.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return;
        }
        var errs = (res.j && res.j.errors) || {};
        Object.keys(errs).forEach(function (k) { if (k === 'zone') outBox.hidden = false; else setErr(k, errs[k]); });
        if (res.s === 409) quote();
        status.textContent = (res.j && res.j.error) || 'Une erreur est survenue. Réessayez ou appelez-nous.'; status.hidden = false;
      }).catch(function () { status.textContent = 'Connexion impossible pour le moment. Réessayez ou appelez-nous.'; status.hidden = false; })
      .then(function () { btn.disabled = false; btn.classList.remove('is-loading'); });
  });
  render();
  applyMode();
})();
</script>
