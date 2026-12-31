<?php
/**
 * Formulaire tapis en 4 étapes : taille des tapis, lieu, jour, coordonnées.
 * Le prix s'affiche dès la première étape : carte à gauche sur ordinateur, ligne au-dessus du bouton sur téléphone.
 * Prix, zone, passages et créneaux viennent de GET /tapis/prix (plateforme de réservation, ou réglages du site) ;
 * la demande part vers POST /contact/send (ContactController::sendRug). Styles communs : .kn-qs (devis en étapes).
 */
require_once __DIR__ . '/_block_helpers.php';
require_once __DIR__ . '/_rug_config.php';

$cfg   = knRugLoad();
$live  = \App\Core\BookingApi::enabled(\App\Core\Database::getInstance()); // prix et passages fournis par la plateforme de réservation
$uid   = 'rug-' . (isset($__block_index) ? (int) $__block_index : 0);
$e     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$eur   = function ($n) { return number_format((float) $n, 0, ',', "\u{202F}") . "\u{00A0}€"; };
// Texte du bloc ; un ancien texte par défaut resté enregistré laisse la place au nouveau.
$t     = function ($k, $def, $old = '') use ($block) {
    $v = isset($block[$k]) ? trim((string) $block[$k]) : '';
    return $v === '' || $v === $old ? $def : $v;
};

$txt     = $cfg['txt'];
$disc    = (int) $cfg['dropoff_discount'];
$minOrd  = (int) round((float) $cfg['min_order']);
$multi   = (int) round((isset($cfg['multi_bp']) ? (int) $cfg['multi_bp'] : 1000) / 100);
$incl    = knRugLines($txt['included']);
$know    = array_merge($txt['zone'] !== '' ? array($txt['zone']) : array(), knRugLines($txt['reserves']));
$stamp   = \App\Controllers\ContactController::stamp();
$token   = \App\Controllers\ContactController::token();
$engHtml = $e($txt['engagement']);
if ($txt['cgv_url'] !== '') $engHtml = preg_replace('/conditions générales/u', '<a href="' . $e($txt['cgv_url']) . '" target="_blank" rel="noopener">conditions générales</a>', $engHtml, 1);
$engHtml = preg_replace("/^(Je m(?:'|&#039;)engage à être présent)/u", '<strong>$1</strong>', $engHtml, 1);

$svg = function ($size, $d, $w = '1.8') { return '<svg class="kn-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>'; };
$pin   = $svg(20, '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>');
$clock = $svg(20, '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>');
$plus  = $svg(18, '<path d="M12 5v14M5 12h14"/>', '2');
$tick  = $svg(17, '<path d="M5 12.5l4.5 4.5L19 7.5"/>', '2.2');

$maxL = 1; foreach ($cfg['sizes'] as $s) $maxL = max($maxL, $s['l'], $s['w']);
$mat  = function ($w, $l) use ($maxL) { return '<span class="kn-rug__mat" aria-hidden="true" style="width:' . max(18, round($w * 70 / $maxL)) . 'px;height:' . max(18, round($l * 70 / $maxL)) . 'px"></span>'; };
$field = function ($name, $label, $attrs, $type = 'text') use ($uid, $e) {
    return '<div class="kn-contact__field"><label for="' . $uid . '-' . $name . '">' . $e($label) . '</label><input type="' . $type . '" id="' . $uid . '-' . $name . '" name="' . $name . '" ' . $attrs . '>';
};
$err = function ($name) { return '<p class="kn-contact__error" data-error-for="' . $name . '"></p>'; };

// Sans liaison : dates calculées avec les réglages du site, au même format que celles de la plateforme.
$ownDays = function (array $list) {
    $out = array();
    foreach ($list as $d) {
        $ts = strtotime($d['date']);
        $out[] = array('date' => $d['date'], 'dow' => knRugDayName($d['dow'], true), 'd' => (int) date('j', $ts), 'm' => knRugMonth((int) date('n', $ts), true),
            'long' => ucfirst(knRugDayName($d['dow'])) . ' ' . (int) date('j', $ts) . ' ' . knRugMonth((int) date('n', $ts)), 'slots' => $d['slots']);
    }
    return $out;
};
$js = array(
    'sizes' => array_map(function ($s) use ($cfg) { return array((int) $s['w'], (int) $s['l'], knRugPrice($cfg, $s['l'], $s['w'])); }, $cfg['sizes']),
    'min' => $minOrd, 'disc' => $disc, 'multi' => $multi, 'zones' => knRugZoneRanges((string) $cfg['zone_postcodes']), 'live' => $live,
    'days' => $live ? null : array('home' => $ownDays(knRugDates($cfg)), 'atelier' => $ownDays(knRugDropDates($cfg))),
    'cta' => array('home' => $txt['cta'], 'atelier' => $txt['cta_atelier']),
    'ok'  => array('home' => $txt['success'], 'atelier' => $txt['success_atelier']),
    'place' => rtrim($txt['dropoff_info'], '. '),
);
?>
<section class="<?php echo blockClasses(array_merge(array('bg' => 'alt'), array_filter($block, function ($v) { return $v !== ''; })), 'alt', 'kn-rs'); ?>" id="simulateur" data-rug="<?php echo $uid; ?>">
  <div class="container kn-rs__grid">
    <header class="kn-rs__head">
      <span class="kn-eyebrow"><?php echo $e($t('sim_eyebrow', 'VOTRE PRIX, VOTRE RENDEZ-VOUS', "SIMULATEUR · DEMANDE D'ENLÈVEMENT")); ?></span>
      <h2 class="kn-section__title"><?php echo $e($t('sim_h2', 'Votre prix exact, puis on passe le chercher')); ?></h2>
      <p class="kn-rs__intro"><?php echo $e($t('sim_intro', 'Quatre petites étapes, sans paiement en ligne.', "Entrez les dimensions de vos tapis, choisissez le jour de l'enlèvement : c'est fait en 2 minutes.")); ?></p>
    </header>

    <div class="kn-rs__card" data-rug-card>
      <form class="kn-qs" action="/contact/send" method="POST" novalidate data-rug-form>
        <div class="kn-qs__head">
          <h3 class="kn-contact__form-title"><?php echo $e($t('form_title', 'Mon tapis')); ?></h3>
          <span class="kn-qs__count" data-rug-count aria-live="polite">Étape 1 sur 4</span>
        </div>
        <div class="kn-qs__bar" data-rug-bar aria-hidden="true"><i class="is-done"></i><i></i><i></i><i></i></div>

        <input type="hidden" name="form" value="rug">
        <input type="hidden" name="_token" value="<?php echo $e($token); ?>">
        <input type="hidden" name="ts" value="<?php echo $e($stamp['ts']); ?>">
        <input type="hidden" name="sig" value="<?php echo $e($stamp['sig']); ?>">
        <input type="hidden" name="page" value="">
        <input type="hidden" name="rugs" value="">
        <input type="hidden" name="slot_label" value="">
        <?php if ($disc <= 0): ?><input type="hidden" name="mode" value="home"><?php endif; ?>
        <div class="kn-contact__trap" aria-hidden="true"><label>Ne pas remplir<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <fieldset class="kn-qs__step" data-rug-step>
          <legend class="sr-only">Vos tapis</legend>
          <ul class="kn-rs__list" data-rug-list hidden></ul>
          <p class="kn-qs__q" tabindex="-1" data-rug-focus><span data-rug-q1>Quelle taille fait votre tapis&nbsp;?</span> <small>en cm</small></p>
          <div class="kn-rs__sizes" style="--n:<?php echo max(1, min(4, count($cfg['sizes']))); ?>">
            <?php foreach ($js['sizes'] as $i => $s): ?>
            <button type="button" class="kn-rs__o" data-rug-pick="<?php echo $i; ?>" aria-pressed="false"><?php echo $mat($s[0], $s[1]); ?><strong><?php echo $s[0]; ?> × <?php echo $s[1]; ?></strong><span data-rug-tile><?php echo $eur(max($s[2], $minOrd)); ?></span></button>
            <?php endforeach; ?>
            <button type="button" class="kn-rs__o kn-rs__o--wide" data-rug-pick="x" aria-pressed="false"><strong>Autre taille</strong><small>rond, couloir, petit ou très grand</small></button>
          </div>
          <div data-rug-own hidden>
            <div class="kn-rs__two">
              <?php foreach (array('w' => 'Largeur', 'l' => 'Longueur') as $k => $lab): ?>
              <div class="kn-contact__field"><label for="<?php echo $uid . '-' . $k; ?>"><?php echo $lab; ?></label><span class="kn-rs__cm"><input type="text" id="<?php echo $uid . '-' . $k; ?>" inputmode="numeric" maxlength="4" autocomplete="off" data-rug-dim="<?php echo $k; ?>"><i aria-hidden="true">cm</i></span></div>
              <?php endforeach; ?>
            </div>
            <p class="kn-rs__hint">Mesurez sans les franges. Tapis rond&nbsp;: le diamètre dans les deux cases.</p>
          </div>
          <?php echo $err('rugs'); ?>
          <button type="button" class="kn-rs__add" data-rug-add hidden><?php echo $plus; ?>Ajouter un autre tapis</button>
        </fieldset>

        <fieldset class="kn-qs__step" data-rug-step hidden>
          <legend class="sr-only">Le lieu</legend>
          <?php if ($disc > 0): ?>
          <p class="kn-qs__q" tabindex="-1" data-rug-focus data-rug-txt>Comment nous confiez-vous votre tapis&nbsp;?</p>
          <div class="kn-rs__modes" role="radiogroup" aria-label="Lieu">
            <label class="kn-rs__o is-on"><input type="radio" name="mode" value="home" checked><strong data-rug-txt><?php echo $e($txt['home_label']); ?></strong><small><?php echo $e($txt['home_info']); ?></small><b data-rug-phome></b></label>
            <label class="kn-rs__o"><input type="radio" name="mode" value="atelier"><strong data-rug-txt><?php echo $e($txt['dropoff_label']); ?></strong><small><?php echo $e($txt['dropoff_place']); ?></small><b data-rug-patelier></b></label>
          </div>
          <div class="kn-rs__note" data-atelier-only hidden><?php echo $pin; ?><span><?php echo $e(rtrim($txt['dropoff_info'], '. ')); ?>. <a href="<?php echo $e($txt['dropoff_maps']); ?>" target="_blank" rel="noopener">Voir sur la carte</a></span></div>
          <?php endif; ?>
          <div data-home-only>
            <p class="kn-qs__q"<?php echo $disc > 0 ? '' : ' tabindex="-1" data-rug-focus'; ?>>Votre adresse</p>
            <div class="kn-rs__addr"><?php echo $field('street', 'Rue', 'autocomplete="address-line1" maxlength="150"'); ?></div><?php echo $field('number', 'N°', 'autocomplete="off" maxlength="20"'); ?></div></div>
            <div class="kn-rs__addr kn-rs__addr--city"><?php echo $field('postal_code', 'Code postal', 'autocomplete="postal-code" inputmode="numeric" maxlength="4"'); ?></div><?php echo $field('city', 'Commune', 'autocomplete="address-level2" maxlength="100"'); ?></div></div>
            <?php echo $err('address'); ?>
            <div class="kn-rs__out" role="alert" data-rug-out hidden><?php echo $e($txt['zone_out']); ?><?php if ($disc > 0): ?><button type="button" class="kn-rs__add" data-rug-toatelier></button><?php endif; ?></div>
          </div>
        </fieldset>

        <fieldset class="kn-qs__step" data-rug-step hidden>
          <legend class="sr-only">Le jour et l'heure</legend>
          <p class="kn-qs__q" tabindex="-1" data-rug-focus data-rug-q3>Quel jour passons-nous&nbsp;?</p>
          <p class="kn-rs__hint" data-rug-near></p>
          <div class="kn-rs__days" role="radiogroup" aria-label="Jour" data-rug-days></div>
          <?php echo $err('date'); ?>
          <div data-rug-slotbox hidden>
            <p class="kn-qs__q">À quelle heure&nbsp;?</p>
            <div class="kn-rs__slots" role="radiogroup" aria-label="Heure" data-rug-slots></div>
            <?php echo $err('slot'); ?>
          </div>
          <p class="kn-rs__note kn-rs__phone"><?php echo $clock; ?><span><span data-home-only data-rug-txt><?php echo $e($txt['return']); ?></span><span data-atelier-only data-rug-txt hidden><?php echo $e($txt['return_atelier']); ?></span></span></p>
        </fieldset>

        <fieldset class="kn-qs__step" data-rug-step hidden>
          <legend class="sr-only">Vos coordonnées</legend>
          <div class="kn-rs__recap"><span data-rug-recap></span><button type="button" class="kn-rs__link" data-rug-edit>Modifier</button></div>
          <p class="kn-qs__q" tabindex="-1" data-rug-focus>Vos coordonnées</p>
          <?php echo $field('name', 'Prénom et nom', 'autocomplete="name" maxlength="100"') . $err('name'); ?></div>
          <div class="kn-rs__two kn-rs__two--stack">
            <?php echo $field('phone', 'Téléphone', 'autocomplete="tel" maxlength="30"', 'tel') . $err('phone'); ?></div>
            <?php echo $field('email', 'E-mail', 'autocomplete="email" maxlength="190"', 'email') . $err('email'); ?></div>
          </div>
          <div class="kn-contact__field"><label for="<?php echo $uid; ?>-notes">Une précision&nbsp;? <small>facultatif</small></label><textarea id="<?php echo $uid; ?>-notes" name="notes" rows="2" maxlength="1500" placeholder="Laine, tache de café, un chat à la maison…"></textarea></div>
          <div class="kn-contact__field kn-contact__field--check" data-home-only><label class="kn-contact__consent"><input type="checkbox" name="engagement" value="1"><span><?php echo $engHtml; ?></span></label><?php echo $err('engagement'); ?></div>
          <div class="kn-contact__field kn-contact__field--check"><label class="kn-contact__consent"><input type="checkbox" name="consent" value="1"><span>J'accepte que Keepnew utilise mes coordonnées pour traiter ma demande.</span></label><?php echo $err('consent'); ?></div>
        </fieldset>

        <p class="kn-contact__status" data-rug-status role="alert" hidden></p>
        <div class="kn-rs__pr" data-rug-price aria-live="polite" hidden><span>Prix tout compris<small data-rug-sub></small></span><b data-rug-total></b></div>
        <button type="submit" class="kn-qs__btn" data-rug-next><?php echo knRdvIco(19); ?><span data-rug-cta>Continuer</span></button>
        <p class="kn-qs__hint" data-rug-hint data-last="<?php echo $e($t('form_note', 'Sans paiement en ligne. Prix fixe, sans surprise.')); ?>">Ensuite&nbsp;: le lieu, le jour, puis vos coordonnées.</p>
        <button type="button" class="kn-qs__back" data-rug-back hidden></button>
      </form>

      <div class="kn-rs__ok" data-rug-ok tabindex="-1" role="status" hidden>
        <span class="kn-rs__ok-ico"><?php echo $svg(30, '<path d="M5 12.5l4.5 4.5L19 7.5"/>', '2.4'); ?></span>
        <h3 class="kn-contact__form-title">Demande envoyée</h3>
        <p data-rug-okmsg></p>
        <div class="kn-rs__recap"><span data-rug-recap></span></div>
        <div class="kn-rs__pr"><span>Prix tout compris<small data-rug-sub></small></span><b data-rug-total></b></div>
        <a class="kn-qs__btn kn-rs__follow" href="#" target="_blank" rel="noopener" data-rug-manage hidden><span class="kn-rdv__ico" aria-hidden="true"><?php echo $svg(19, '<path d="M5 12h14M13 6l6 6-6 6"/>'); ?></span><span>Suivre ma demande</span></a>
      </div>
    </div>

    <aside class="kn-rs__sum">
      <div class="kn-rs__sum-price" aria-live="polite">
        <span class="kn-rs__sum-lab">Votre prix tout compris</span>
        <div class="kn-rs__total" data-rug-total>dès <?php echo $eur($minOrd); ?></div>
        <div class="kn-rs__sum-sub" data-rug-sub>Choisissez la taille de votre tapis</div>
        <ul class="kn-rs__lines" data-rug-lines hidden></ul>
      </div>
      <span class="kn-rs__sum-lab kn-rs__phone">Compris dans le prix</span>
      <ul class="kn-rs__incl"><?php foreach ($incl as $li): ?><li<?php echo preg_match('/enl[eè]vement|domicile/iu', $li) ? ' data-home-only' : ''; ?>><?php echo $tick; ?><span><?php echo $e($li); ?></span></li><?php endforeach; ?></ul>
      <p class="kn-rs__delay"><?php echo $clock; ?><span><span data-home-only data-rug-txt><?php echo $e($txt['return']); ?></span><span data-atelier-only data-rug-txt hidden><?php echo $e($txt['return_atelier']); ?></span></span></p>
      <?php if ($know): ?><details><summary>Bon à savoir</summary><ul><?php foreach ($know as $li): ?><li><?php echo $e($li); ?></li><?php endforeach; ?></ul></details><?php endif; ?>
    </aside>
  </div>
</section>
<script>
(function () {
  var root = document.querySelector('[data-rug="<?php echo $uid; ?>"]');
  if (!root || root.dataset.init) return; root.dataset.init = '1';
  var C = <?php echo json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
  var UID = '<?php echo $uid; ?>', NB = '\u00a0';
  function one(s) { return root.querySelector(s); }
  function each(s, f) { Array.prototype.forEach.call(root.querySelectorAll(s), f); }
  var form = one('[data-rug-form]'), card = one('[data-rug-card]'), steps = root.querySelectorAll('[data-rug-step]');
  var btn = one('[data-rug-next]'), out = one('[data-rug-out]'), status = one('[data-rug-status]'), own = one('[data-rug-own]');
  var done = [], pick = null, last = null, step = 1, seq = 0, timer = null, drop = null, tracked = '', loading = false;

  function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;'); }
  function eur(n) { return n.toLocaleString('fr-BE', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }) + NB + '€'; }
  function track(ev, data) { window.dataLayer = window.dataLayer || []; var o = { event: ev }; for (var k in data) o[k] = data[k]; window.dataLayer.push(o); }
  function val(n) { var el = form.elements[n]; return el ? String(el.value).trim() : ''; }
  function mode() { var m = form.querySelector('input[name="mode"]:checked') || form.querySelector('input[name="mode"]'); return m ? m.value : 'home'; }
  function home() { return mode() !== 'atelier'; }
  function dim(k) { return parseInt(one('[data-rug-dim="' + k + '"]').value, 10) || 0; }
  function okRug(r) { return r[0] >= 20 && r[1] >= 20 && r[0] <= 2000 && r[1] <= 2000; }
  // Tapis en cours de choix : une taille courante ou des dimensions libres
  function current() { var r = pick === null ? null : (pick === 'x' ? [dim('w'), dim('l')] : C.sizes[pick]); return r && okRug(r) ? [r[0], r[1]] : null; }
  function rugs() { var c = current(); return c ? done.concat([c]) : done; }
  function inZone(pc) { pc = parseInt(pc, 10); return !C.zones.length || C.zones.some(function (z) { return pc >= z[0] && pc <= z[1]; }); }
  function setErr(n, m) { var p = form.querySelector('[data-error-for="' + n + '"]'); if (p) p.textContent = m; }
  function clear() { each('[data-error-for]', function (p) { p.textContent = ''; }); status.hidden = true; }

  // Textes au singulier ou au pluriel selon le nombre de tapis
  var WORDS = [['Votre tapis vous est rendu', 'Vos tapis vous sont rendus'], ['Il est prêt', 'Ils sont prêts'], ['quand le reprendre', 'quand les reprendre'],
    ['On vient le chercher', 'On vient les chercher'], ['Je le dépose', 'Je les dépose'], ['Le déposer', 'Les déposer'], ['votre tapis', 'vos tapis']];
  function say(t, many) { WORDS.forEach(function (w) { t = t.split(w[many ? 0 : 1]).join(w[many ? 1 : 0]); }); return t; }

  function paint() {
    var list = rugs(), n = list.length, many = n > 1, q = n && last && last.n === n ? last : null;
    var known = q ? q.total : (n === 1 && pick !== null && pick !== 'x' && home() ? Math.max(C.sizes[pick][2], C.min) : 0);
    var m2 = list.reduce(function (a, r) { return a + r[0] * r[1] / 10000; }, 0).toLocaleString('fr-BE', { maximumFractionDigits: 1 });
    each('[data-rug-total]', function (el) { el.textContent = n ? (known ? eur(known) : '…') : 'dès' + NB + eur(C.min); });
    each('[data-rug-sub]', function (el) { el.textContent = n ? n + ' tapis · ' + m2 + ' m²' : 'Choisissez la taille de votre tapis'; });
    one('[data-rug-price]').hidden = !n || !out.hidden;

    var rows = [], lines = q ? q.lines || [] : [];
    if (q && (many || !home() || q.min_applied)) {
      list.forEach(function (r, i) { rows.push([r[0] + ' × ' + r[1] + ' cm', lines[i] ? eur(lines[i]) : '']); });
      if (q.multi > 0) rows.push(['−' + C.multi + ' % dès le 2ᵉ tapis', '−' + eur(q.multi)]);
      if (q.min_applied) rows.push(['Forfait minimum', eur(q.total + (q.discount || 0))]);
      if (q.discount > 0) rows.push(['Dépôt à l’atelier', '−' + eur(q.discount)]);
    }
    var ul = one('[data-rug-lines]'); ul.hidden = !rows.length;
    ul.innerHTML = rows.map(function (r) { return '<li><span>' + esc(r[0]) + '</span><b>' + esc(r[1]) + '</b></li>'; }).join('');

    var dl = one('[data-rug-list]'); dl.hidden = !done.length;
    dl.innerHTML = done.map(function (r, i) { return '<li><strong>' + r[0] + ' × ' + r[1] + ' cm</strong><span>' + (lines[i] ? eur(lines[i]) : '') + '</span><button type="button" class="kn-rs__link" data-rug-del="' + i + '" aria-label="Retirer le tapis ' + r[0] + ' × ' + r[1] + '">Retirer</button></li>'; }).join('');
    one('[data-rug-q1]').textContent = done.length ? 'Et le tapis suivant' + NB + '?' : 'Quelle taille fait votre tapis' + NB + '?';
    each('[data-rug-pick]', function (b) {
      var k = b.dataset.rugPick, on = pick !== null && String(pick) === k, tile = b.querySelector('[data-rug-tile]');
      b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (tile) tile.textContent = eur(done.length ? C.sizes[k][2] : Math.max(C.sizes[k][2], C.min));
    });
    own.hidden = pick !== 'x';
    one('[data-rug-add]').hidden = !current() || n >= 10;

    var base = known ? known + (q ? q.discount || 0 : 0) : 0, ph = one('[data-rug-phome]'), pa = one('[data-rug-patelier]'), to = one('[data-rug-toatelier]');
    if (ph) { ph.textContent = base ? eur(base) : ''; pa.textContent = base ? eur(base - Math.min(C.disc, base)) : ''; }
    if (to) to.textContent = say("Le déposer à l'atelier", many) + (base ? ', ' + eur(base - Math.min(C.disc, base)) : '');
    each('[data-rug-txt]', function (el) { if (!el.dataset.txt) el.dataset.txt = el.textContent; el.textContent = say(el.dataset.txt, many); });
    each('[data-home-only]', function (el) { el.hidden = !home(); });
    each('[data-atelier-only]', function (el) { el.hidden = home(); });
  }

  // Prix (et passages si l'adresse est connue) : la réponse la plus récente gagne
  function quote(wait) {
    clearTimeout(timer); if (drop) drop(null);
    var id = ++seq, list = rugs();
    if (last && last.n !== list.length) last = null;
    paint();
    return new Promise(function (ok) {
      if (!list.length) { ok(null); return; }
      drop = ok;
      timer = setTimeout(function () {
        var url = '/tapis/prix?r=' + encodeURIComponent(list.map(function (r) { return r[1] + 'x' + r[0]; }).join(',')) + '&mode=' + mode();
        if (C.live && home()) ['street', 'number', 'postal_code', 'city'].forEach(function (k) { url += '&' + k + '=' + encodeURIComponent(val(k)); });
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
          if (id !== seq) return;
          j.n = list.length; last = j; paint();
          var key = j.n + '/' + j.total; if (j.total && key !== tracked) { tracked = key; track('simulateur_tapis_prix', { tapis: j.n, total: j.total }); }
          ok(j);
        }).catch(function () { if (id === seq) ok(null); });
      }, wait || 0);
    });
  }

  // Étape 3 : jours puis heures
  function renderDays() {
    var h = home(), name = h ? 'date' : 'drop_date', box = one('[data-rug-days]'), many = rugs().length > 1;
    var list = C.live ? (last && last.live ? last.days || [] : []) : C.days[mode()];
    var old = box.querySelector('input:checked'), keep = old && old.name === name ? old.value : '';
    one('[data-rug-q3]').textContent = h ? 'Quel jour passons-nous' + NB + '?' : (many ? 'Quel jour les déposez-vous' : 'Quel jour le déposez-vous') + NB + '?';
    one('[data-rug-near]').textContent = list.length ? (h ? 'Nos passages près de ' + (val('postal_code') + ' ' + val('city')).trim() + '.' : C.place + '.')
      : (C.live && !(last && last.live) ? "Les jours ne peuvent pas être affichés pour l'instant. Continuez : nous vous appelons pour convenir du rendez-vous."
        : (h ? "Aucun passage n'est proposé en ligne pour le moment. Continuez : nous vous appelons pour convenir du jour." : "Aucun jour de dépôt n'est proposé en ligne pour le moment. Continuez : nous vous appelons pour convenir du jour."));
    box.hidden = !list.length;
    box.innerHTML = list.map(function (d) {
      return '<label class="kn-rs__o"><input type="radio" name="' + name + '" value="' + esc(d.date) + '" data-long="' + esc(d.long) + '" data-slots="' + esc(JSON.stringify(d.slots)) + '" aria-label="' + esc(d.long) + '"><small>' + esc(d.dow) + '</small><strong>' + (+d.d) + '</strong><small>' + esc(d.m) + '</small></label>';
    }).join('');
    var again = keep ? box.querySelector('input[value="' + keep + '"]') : null;
    if (again) again.checked = true;
    renderSlots();
  }
  function renderSlots() {
    var day = one('[data-rug-days] input:checked'), box = one('[data-rug-slots]'), name = home() ? 'slot' : 'drop_slot';
    var old = box.querySelector('input:checked'), keep = old && old.name === name ? old.value : '', arr = day ? JSON.parse(day.dataset.slots || '[]') : [];
    one('[data-rug-slotbox]').hidden = !day;
    box.innerHTML = arr.map(function (s) {
      var v = typeof s === 'string' ? s : s.v, l = typeof s === 'string' ? s : s.l;
      return '<label class="kn-rs__o"><input type="radio" name="' + name + '" value="' + esc(v) + '" data-label="' + esc(l) + '"' + (arr.length === 1 || v === keep ? ' checked' : '') + '><strong>' + esc(l) + '</strong></label>';
    }).join('');
    marks();
  }
  function marks() { each('.kn-rs__o input', function (i) { i.parentNode.classList.toggle('is-on', i.checked); }); }
  function when() {
    var d = one('[data-rug-days] input:checked'), s = one('[data-rug-slots] input:checked');
    return d && s ? [d.dataset.long, s.dataset.label] : null;
  }
  function recap() {
    var w = when(), a = home() ? [(val('street') + ' ' + val('number')).trim(), (val('postal_code') + ' ' + val('city')).trim()].join(', ') : 'Dépôt à l’atelier de Visé';
    each('[data-rug-recap]', function (el) { el.innerHTML = '<strong>' + esc(w ? w[0] : 'Jour à convenir par téléphone') + '</strong>' + (w ? '<small>' + esc(w[1]) + '</small>' : '') + '<small>' + esc(a) + '</small>'; });
  }

  function show(n, move) {
    step = n;
    Array.prototype.forEach.call(steps, function (s, i) { s.hidden = i !== n - 1; });
    one('[data-rug-count]').textContent = 'Étape ' + n + ' sur ' + steps.length;
    Array.prototype.forEach.call(one('[data-rug-bar]').children, function (b, i) { b.classList.toggle('is-done', i < n); });
    var hint = one('[data-rug-hint]'), back = one('[data-rug-back]');
    if (!hint.dataset.first) hint.dataset.first = hint.textContent;
    hint.hidden = n !== 1 && n !== steps.length; hint.textContent = n === 1 ? hint.dataset.first : hint.dataset.last;
    back.hidden = n === 1; back.textContent = "Retour à l'étape " + (n - 1);
    one('[data-rug-cta]').textContent = n === steps.length ? C.cta[mode()] : 'Continuer';
    if (n === 3) renderDays();
    if (n === 4) recap();
    zoneState();
    if (!move) return;
    var f = steps[n - 1].querySelector('[data-rug-focus]'), top = card.getBoundingClientRect().top;
    if (f) f.focus({ preventScroll: true });
    if (top < 0 || top > window.innerHeight * .6) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  // Adresse hors zone : le message remplace le bouton « Continuer »
  function zoneState(force) {
    var pc = val('postal_code');
    out.hidden = !(home() && pc.length === 4 && (force || !inZone(pc)));
    var stop = step === 2 && !out.hidden;
    btn.hidden = stop; one('[data-rug-price]').hidden = stop || !rugs().length;
  }
  function busy(on) { loading = on; btn.disabled = on; btn.classList.toggle('is-loading', on); }

  function check(n) {
    var bad = null;
    function no(name, msg, el) { setErr(name, msg); if (!bad) bad = el || form.elements[name]; }
    if (n === 1) {
      var typed = pick === 'x' && (dim('w') || dim('l'));
      if (typed && !current()) no('rugs', 'Indiquez la largeur et la longueur, entre 20 et 2000 cm.', one('[data-rug-dim="' + (dim('w') >= 20 && dim('w') <= 2000 ? 'l' : 'w') + '"]'));
      else if (!rugs().length) no('rugs', pick === 'x' ? 'Indiquez la largeur et la longueur.' : 'Choisissez la taille de votre tapis.', one(pick === 'x' ? '[data-rug-dim="w"]' : '[data-rug-pick]'));
    } else if (n === 2 && home()) {
      if (val('street').length < 3) no('address', 'Indiquez votre rue.', form.elements.street);
      else if (!/^\d{4}$/.test(val('postal_code'))) no('address', 'Indiquez votre code postal.', form.elements.postal_code);
      else if (val('city').length < 2) no('address', 'Indiquez votre commune.', form.elements.city);
    } else if (n === 3) {
      var d = one('[data-rug-days] input');
      if (d && !one('[data-rug-days] input:checked')) no('date', 'Choisissez un jour.', d);
      else if (d && !one('[data-rug-slots] input:checked')) no('slot', 'Choisissez une heure.', one('[data-rug-slots] input'));
    } else if (n === 4) {
      if (val('name').length < 2) no('name', 'Indiquez votre nom.');
      if (!/^[0-9 +().\-]{6,30}$/.test(val('phone'))) no('phone', 'Indiquez un numéro de téléphone.');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('email'))) no('email', 'Indiquez une adresse e-mail valide.');
      if (home() && !form.elements.engagement.checked) no('engagement', 'Cette case est nécessaire pour confirmer l’enlèvement.');
      if (!form.elements.consent.checked) no('consent', 'Merci de cocher la case pour que nous puissions traiter votre demande.');
    }
    if (bad) bad.focus();
    return !bad;
  }
  function next() {
    if (step === 2 && !out.hidden) return;
    clear();
    if (!check(step)) return;
    if (step === 4) { send(); return; }
    if (step !== 2 || !C.live) { show(step + 1, true); return; }
    // Les jours proposés dépendent de l'adresse : on attend la réponse avant d'avancer
    busy(true);
    quote(0).then(function (j) {
      busy(false);
      if (step !== 2) return;
      if (!j && last) last.live = false; // connexion perdue : la demande reste possible, sans jour
      if (j && home() && j.in_zone === false && !j.need_address) { zoneState(true); return; }
      show(3, true);
    });
  }
  function send() {
    var w = when(), list = rugs();
    form.elements.page.value = location.pathname;
    form.elements.slot_label.value = w ? w.join(', ') : '';
    form.elements.rugs.value = list.map(function (r) { return r[1] + 'x' + r[0]; }).join(',');
    busy(true);
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j || {} }; }, function () { return { s: r.status, j: {} }; }); })
      .then(function (res) {
        busy(false);
        if (res.j.ok) { finish(res.j.manage_url, list.length); return; }
        // On revient à la première étape qui demande une correction
        var at = 4, errs = res.j.errors || {}, STEP = { rugs: 1, address: 2, street: 2, postal_code: 2, zone: 2, date: 3, slot: 3, drop_date: 3, drop_slot: 3 };
        Object.keys(errs).forEach(function (k) { at = Math.min(at, STEP[k] || 4); });
        var after = function () {
          if (at !== 4) show(at, true);
          Object.keys(errs).forEach(function (k) { if (k === 'zone') zoneState(true); else setErr({ street: 'address', postal_code: 'address', drop_date: 'date' }[k] || (at === 3 && k !== 'date' ? 'date' : k), errs[k]); });
          if (at === 4 || !Object.keys(errs).length) { status.textContent = res.j.error || 'Une erreur est survenue. Réessayez ou appelez-nous.'; status.hidden = false; }
        };
        if (res.s === 409) { busy(true); quote(0).then(function () { busy(false); after(); }); } else after();
      }).catch(function () { busy(false); status.textContent = 'Connexion impossible pour le moment. Réessayez ou appelez-nous.'; status.hidden = false; });
  }
  function finish(url, n) {
    track('demande_tapis', { mode: mode(), tapis: n, total: last ? last.total : 0 });
    recap(); one('[data-rug-okmsg]').textContent = C.ok[mode()];
    var a = one('[data-rug-manage]'); if (url) { a.href = url; a.hidden = false; }
    form.hidden = true;
    var ok = one('[data-rug-ok]'); ok.hidden = false; ok.focus({ preventScroll: true });
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  form.addEventListener('submit', function (ev) { ev.preventDefault(); if (!loading) next(); });
  root.addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b) return;
    if (b.dataset.rugPick !== undefined) {
      pick = b.dataset.rugPick === 'x' ? 'x' : +b.dataset.rugPick; clear(); quote(0);
      if (pick === 'x') { track('simulateur_tapis_autre_taille', {}); one('[data-rug-dim="w"]').focus(); } else track('simulateur_tapis_taille', { taille: C.sizes[pick][1] + 'x' + C.sizes[pick][0] });
    } else if (b.dataset.rugDel !== undefined) { done.splice(+b.dataset.rugDel, 1); quote(0); }
    else if (b.hasAttribute('data-rug-add')) {
      done.push(current()); pick = null; each('[data-rug-dim]', function (i) { i.value = ''; }); quote(0);
      var f = steps[0].querySelector('[data-rug-focus]'); f.focus({ preventScroll: true }); if (card.getBoundingClientRect().top < 0) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (b.hasAttribute('data-rug-toatelier')) { form.querySelector('input[name="mode"][value="atelier"]').click(); }
    else if (b.hasAttribute('data-rug-back')) { clear(); show(step - 1, true); }
    else if (b.hasAttribute('data-rug-edit')) { clear(); show(3, true); }
  });
  form.addEventListener('input', function (ev) {
    var t = ev.target;
    if (t.dataset.rugDim) { t.value = t.value.replace(/[^0-9]/g, ''); setErr('rugs', ''); quote(250); return; }
    if (t.name === 'postal_code') t.value = t.value.replace(/[^0-9]/g, '');
    if (['street', 'number', 'postal_code', 'city'].indexOf(t.name) >= 0) { setErr('address', ''); zoneState(); return; }
    if (t.name && t.type !== 'radio') setErr(t.name, '');
  });
  form.addEventListener('change', function (ev) {
    var n = ev.target.name;
    if (n === 'mode') { clear(); marks(); zoneState(); quote(0); track('simulateur_tapis_mode', { mode: mode() }); }
    else if (n === 'date' || n === 'drop_date') { setErr('date', ''); renderSlots(); }
    else if (n === 'slot' || n === 'drop_slot') { setErr('slot', ''); marks(); }
  });

  // Tailles cliquées ailleurs dans la page (bloc « Tapis : prix des tailles courantes »)
  document.addEventListener('click', function (ev) {
    var s = ev.target.closest('[data-rug-size]'), o = s ? null : ev.target.closest('[data-rug-other]');
    if ((!s && !o) || form.hidden) return;
    ev.preventDefault(); ev.stopImmediatePropagation();
    done = []; pick = 'x';
    if (s) {
      var p = s.dataset.rugSize.split('x').map(Number);
      C.sizes.forEach(function (z, i) { if (z[1] === p[0] && z[0] === p[1]) pick = i; });
      if (pick === 'x') { one('[data-rug-dim="l"]').value = p[0]; one('[data-rug-dim="w"]').value = p[1]; }
      track('simulateur_tapis_taille', { taille: s.dataset.rugSize });
    } else track('simulateur_tapis_autre_taille', {});
    clear(); show(1); quote(0);
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (o) setTimeout(function () { one('[data-rug-dim="w"]').focus({ preventScroll: true }); }, 500);
  }, true);
  if (!C.sizes.length) pick = 'x';
  marks(); show(1); paint();
})();
</script>
