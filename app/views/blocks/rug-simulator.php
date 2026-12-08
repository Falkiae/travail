<?php
require_once __DIR__ . '/_block_helpers.php';
require_once __DIR__ . '/_rug_config.php';

$cfg   = knRugLoad();
$uid   = 'rug-' . (isset($__block_index) ? (int) $__block_index : 0);
$t     = function ($k, $def) use ($block) { return isset($block[$k]) && trim((string) $block[$k]) !== '' ? (string) $block[$k] : $def; };
$e     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$eur   = function ($n) { return number_format((float) $n, 0, ',', ' ') . ' €'; };
$m2fmt = function ($w, $l) { return rtrim(rtrim(number_format($w * $l / 10000, 1, ',', ''), '0'), ','); };

$dates   = knRugDates($cfg);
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
$rugMaxL = 1; foreach ($cfg['sizes'] as $s) $rugMaxL = max($rugMaxL, $s['l'], $s['w']);
$rugBox = function ($w, $l, $max, $ref = 0) { $s = $max / ($ref > 0 ? $ref : max($w, $l)); return '<span class="kn-rug__mat" aria-hidden="true" style="width:' . max(18, round($w * $s)) . 'px;height:' . max(18, round($l * $s)) . 'px"></span>'; };
?>
<?php if ($cfg['sizes'] && $t('show_sizes', '1') !== '0'): ?>
<section class="<?php echo blockClasses(array_merge($block, array('bg' => 'white')), 'white', 'kn-rug-sizes'); ?>" id="<?php echo $e($t('sizes_anchor', 'prix')); ?>">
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
        <span class="kn-rug__pick">Choisir cette taille</span>
      </button>
      <?php endforeach; ?>
      <a class="kn-rug__other" href="#simulateur" data-rug-other>
        <span class="kn-rug__other-ico" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.4 2.4 0 0 1 0-3.4l2.6-2.6a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2M11.5 9.5l2-2M8.5 6.5l2-2M17.5 15.5l2-2"/></svg></span>
        <span class="kn-rug__other-txt"><strong>Votre tapis a une autre taille&nbsp;?</strong><small>Rond, couloir, petit ou très grand tapis : prix exact en 10&nbsp;secondes.</small></span>
        <span class="kn-rug__other-btn">Calculer mon prix <span aria-hidden="true">→</span></span>
      </a>
    </div>
    <p class="kn-rug__degr"><?php echo $e($cfg['txt']['degressive']); ?> Petit tapis ? Forfait <strong>dès <?php echo $eur($minOrd); ?></strong>, enlèvement et retour compris.</p>
  </div>
</section>
<?php endif; ?>

<section class="<?php echo blockClasses(array_merge($block, array('bg' => 'cream')), 'cream', 'kn-rug-sim'); ?>" id="simulateur" data-rug="<?php echo $uid; ?>">
  <div class="container">
    <header class="kn-rug__head">
      <span class="kn-eyebrow"><?php echo $e($t('sim_eyebrow', "SIMULATEUR · DEMANDE D'ENLÈVEMENT")); ?></span>
      <h2 class="kn-section__title"><?php echo $e($t('sim_h2', 'Votre prix exact, puis on passe le chercher')); ?></h2>
      <p class="kn-rug__intro"><?php echo $e($t('sim_intro', "Entrez les dimensions de vos tapis, choisissez le jour de l'enlèvement : c'est fait en 2 minutes.")); ?></p>
    </header>

    <form class="kn-rug__grid" action="/contact/send" method="POST" novalidate data-rug-form>
      <input type="hidden" name="form" value="rug">
      <input type="hidden" name="_token" value="<?php echo $e($token); ?>">
      <input type="hidden" name="ts" value="<?php echo $e($stamp['ts']); ?>">
      <input type="hidden" name="sig" value="<?php echo $e($stamp['sig']); ?>">
      <input type="hidden" name="page" value="">
      <input type="hidden" name="rugs" value="" data-rug-field>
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
        <div class="kn-rug__min" data-rug-min hidden>Forfait minimum de <?php echo $eur($minOrd); ?> par passage : il couvre l'enlèvement et le retour à domicile.</div>
        <ul class="kn-rug__incl"><?php foreach ($incl as $li): ?><li><?php echo $e($li); ?></li><?php endforeach; ?></ul>
        <a class="kn-btn kn-rdv kn-rdv--on-dark kn-rug__go" href="#rug-step2-<?php echo $uid; ?>"><?php echo knRdvIco(16); ?>Je réserve l'enlèvement</a>
        <p class="kn-rug__sum-note">Aucun paiement en ligne · prix fixe, sans surprise</p>
        <?php if ($reserve): ?>
        <details class="kn-rug__reserves"><summary>Bon à savoir</summary><ul><?php foreach ($reserve as $li): ?><li><?php echo $e($li); ?></li><?php endforeach; ?></ul></details>
        <?php endif; ?>
      </aside>

      <div class="kn-rug__card kn-rug__card--form" id="rug-step2-<?php echo $uid; ?>">
        <p class="kn-rug__step"><b>2</b>Enlèvement à domicile</p>
        <div class="kn-rug__cols">
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-name">Prénom et nom</label><input id="<?php echo $uid; ?>-name" name="name" autocomplete="name" required maxlength="100"><p class="kn-rug__err" data-error-for="name"></p></div>
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-phone">Téléphone</label><input id="<?php echo $uid; ?>-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30"><p class="kn-rug__err" data-error-for="phone"></p></div>
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-email">E-mail</label><input id="<?php echo $uid; ?>-email" name="email" type="email" autocomplete="email" required maxlength="190"><p class="kn-rug__err" data-error-for="email"></p></div>
          <div class="kn-rug__field"><label for="<?php echo $uid; ?>-addr">Adresse d'enlèvement</label><input id="<?php echo $uid; ?>-addr" name="address" autocomplete="street-address" required maxlength="200" placeholder="Rue, numéro, code postal, commune"><p class="kn-rug__err" data-error-for="address"></p></div>
        </div>

        <fieldset class="kn-rug__fs">
          <legend class="kn-rug__label">Jour de passage</legend>
          <?php if ($dates): ?>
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

        <div class="kn-rug__field"><label for="<?php echo $uid; ?>-msg">Matière, taches, animaux… <small>(facultatif)</small></label><textarea id="<?php echo $uid; ?>-msg" name="notes" rows="2" maxlength="1500" placeholder="Ex. : tapis en laine, tache de café, un chat à la maison"></textarea></div>

        <div class="kn-rug__checks">
          <label class="kn-rug__check kn-rug__check--key"><input type="checkbox" name="engagement" value="1" required><span><?php echo $engHtml; ?></span></label>
          <p class="kn-rug__err" data-error-for="engagement"></p>
          <label class="kn-rug__check"><input type="checkbox" name="consent" value="1" required><span>J'accepte que Keepnew utilise mes coordonnées pour traiter ma demande.</span></label>
          <p class="kn-rug__err" data-error-for="consent"></p>
        </div>

        <button class="kn-btn kn-rdv kn-rug__submit" type="submit"><?php echo knRdvIco(16); ?><?php echo $e($cfg['txt']['cta']); ?></button>
        <p class="kn-rug__status" data-rug-status role="alert" hidden></p>
        <div class="kn-rug__trust"><span>✓ Sans paiement en ligne</span><span>✓ Passage confirmé par téléphone</span><span>✓ Prix fixe, sans surprise</span></div>
      </div>

      <div class="kn-rug__card kn-rug__ok" data-rug-ok tabindex="-1" hidden>
        <p class="kn-rug__ok-ico" aria-hidden="true">✓</p>
        <p class="kn-rug__ok-title">Demande envoyée</p>
        <p><?php echo $e($cfg['txt']['success']); ?></p>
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
  var MIN = <?php echo $minOrd; ?>;
  function fr(n) { return n.toLocaleString('fr-BE', { maximumFractionDigits: 1 }); }
  function eur(n) { return n.toLocaleString('fr-BE') + ' €'; }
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
      fetch('/tapis/prix?r=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); }).then(function (j) {
          if (id !== seq) return;
          var n = list.filter(valid).length;
          root.querySelector('[data-rug-total]').textContent = j.total ? eur(j.total) : '—';
          root.querySelector('[data-rug-sub]').textContent = n ? n + ' tapis · ' + fr(j.m2 || 0) + ' m²' : 'Entrez les dimensions de votre tapis';
          root.querySelector('[data-rug-min]').hidden = !j.min_applied;
          if (j.total) track('simulateur_tapis_prix', { tapis: n, total: j.total });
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
  document.querySelectorAll('[data-rug-size]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.dataset.rugSize.split('x');
      list = [[+p[0], +p[1]]]; render();
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      track('simulateur_tapis_taille', { taille: b.dataset.rugSize });
    });
  });
  document.querySelectorAll('[data-rug-other]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      ev.preventDefault(); ev.stopImmediatePropagation();
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(function () { var f = rowsBox.querySelector('input'); if (f) { f.focus({ preventScroll: true }); f.select(); } }, 500);
      track('simulateur_tapis_autre_taille', {});
    });
  });
  root.querySelector('.kn-rug__go').addEventListener('click', function (ev) {
    ev.preventDefault(); ev.stopImmediatePropagation();
    var f = root.querySelector('.kn-rug__card--form');
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(function () { var n = form.elements.name; if (n) n.focus({ preventScroll: true }); }, 450);
  });

  // Créneaux selon le jour choisi
  var slotBox = root.querySelector('[data-rug-slotbox]'), slots = root.querySelector('[data-rug-slots]');
  form.addEventListener('change', function (ev) {
    if (ev.target.name !== 'date') return;
    var keep = form.querySelector('input[name="slot"]:checked'); keep = keep ? keep.value : '';
    var arr = JSON.parse(ev.target.dataset.slots || '[]');
    slots.innerHTML = arr.map(function (s, i) {
      var id = '<?php echo $uid; ?>-s' + i;
      return '<label class="kn-rug__slot" for="' + id + '"><input type="radio" id="' + id + '" name="slot" value="' + s.replace(/"/g, '&quot;') + '"' + ((keep === s || arr.length === 1) ? ' checked' : '') + (i === 0 ? ' required' : '') + '><span>' + s.replace(/</g, '&lt;') + '</span></label>';
    }).join('');
    slotBox.hidden = false;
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
    if (form.elements.address.value.trim().length < 8) v('address', "Indiquez l'adresse d'enlèvement complète.");
    var dIn = form.querySelector('input[name="date"]');
    if (dIn && !form.querySelector('input[name="date"]:checked')) v('date', 'Choisissez un jour de passage.', dIn);
    else if (dIn && !form.querySelector('input[name="slot"]:checked')) v('slot', 'Choisissez un créneau.', slots.querySelector('input'));
    if (!form.elements.engagement.checked) v('engagement', 'Cette case est nécessaire pour confirmer l’enlèvement.');
    if (!form.elements.consent.checked) v('consent', 'Merci de cocher la case pour que nous puissions traiter votre demande.');
    if (bad.length) { if (bad[0]) bad[0].focus(); if (!list.some(valid)) { status.textContent = 'Indiquez les dimensions de votre tapis.'; status.hidden = false; } return; }
    form.elements.page.value = location.pathname;
    form.querySelector('[data-rug-field]').value = list.filter(valid).map(function (r) { return r[0] + 'x' + r[1]; }).join(',');
    btn.disabled = true; btn.classList.add('is-loading');
    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }, function () { return { s: r.status, j: {} }; }); })
      .then(function (res) {
        if (res.j && res.j.ok) {
          track('demande_tapis', { tapis: list.filter(valid).length, total: parseInt((root.querySelector('[data-rug-total]').textContent || '0').replace(/\D/g, ''), 10) || 0 });
          root.querySelector('.kn-rug__card--form').hidden = true;
          var ok = root.querySelector('[data-rug-ok]'); ok.hidden = false; ok.focus();
          ok.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return;
        }
        var errs = (res.j && res.j.errors) || {};
        Object.keys(errs).forEach(function (k) { setErr(k, errs[k]); });
        status.textContent = (res.j && res.j.error) || 'Une erreur est survenue. Réessayez ou appelez-nous.'; status.hidden = false;
      }).catch(function () { status.textContent = 'Connexion impossible pour le moment. Réessayez ou appelez-nous.'; status.hidden = false; })
      .then(function () { btn.disabled = false; btn.classList.remove('is-loading'); });
  });
  render();
})();
</script>
