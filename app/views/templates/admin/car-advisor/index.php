<?php
$cfg     = isset($config) && is_array($config) ? $config : array();
$sizes   = knCaSizes();
$places  = knCaPlaces();
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$fmt = function ($v) { return $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$formulaKeys = array_map(function ($f) { return array($f['key'], $f['name']); }, $cfg['formulas']);

$field = function ($name, $label, $value, $max, $hint = '', $attr = '') use ($h) { ?>
  <div class="form-group"><label><?= $h($label) ?><?php if ($hint !== ''): ?> <small>(<?= $h($hint) ?>)</small><?php endif; ?></label><input type="text" name="<?= $h($name) ?>" value="<?= $h($value) ?>" maxlength="<?= (int) $max ?>"<?= $attr ?>></div>
<?php };
$options = function ($current, $none = null) use ($h, $formulaKeys) {
    if ($none !== null) echo '<option value=""' . ($current === '' ? ' selected' : '') . '>' . $h($none) . '</option>';
    foreach ($formulaKeys as $fk) echo '<option value="' . $h($fk[0]) . '"' . ($fk[0] === $current ? ' selected' : '') . '>' . $h($fk[1]) . '</option>';
};

$formulaCard = function ($i, $f) use ($h) {
    ob_start(); ?>
    <div class="card ca-item" data-i="<?= $h($i) ?>">
      <div class="ca-item__bar">
        <strong class="ca-item__title" data-title><?= $h($f['name'] !== '' ? $f['name'] : 'Nouvelle formule') ?></strong>
        <span class="ca-item__tools">
          <button type="button" class="btn btn-secondary btn-sm" data-up title="Monter">↑</button>
          <button type="button" class="btn btn-secondary btn-sm" data-down title="Descendre">↓</button>
          <button type="button" class="btn btn-danger btn-sm" data-remove title="Supprimer">×</button>
        </span>
      </div>
      <input type="hidden" name="formulas[<?= $h($i) ?>][key]" value="<?= $h($f['key']) ?>">
      <div class="form-row">
        <div class="form-group"><label>Nom <small>(le même que dans la réservation)</small></label><input type="text" name="formulas[<?= $h($i) ?>][name]" value="<?= $h($f['name']) ?>" maxlength="80" required data-name></div>
        <div class="form-group"><label>Durée</label><input type="text" name="formulas[<?= $h($i) ?>][duration]" value="<?= $h($f['duration']) ?>" maxlength="40" placeholder="≈ 1 h 30"></div>
      </div>
      <div class="form-group"><label>Ce qu'elle comprend, en une phrase <small>(affichée quand le visiteur la choisit lui-même)</small></label><input type="text" name="formulas[<?= $h($i) ?>][tagline]" value="<?= $h($f['tagline']) ?>" maxlength="200"></div>
      <div class="form-group"><label>Lien du bouton <small>(vide = page de réservation des Réglages)</small></label><input type="text" name="formulas[<?= $h($i) ?>][cta_url]" value="<?= $h($f['cta_url']) ?>" maxlength="300" placeholder="https://…"></div>
    </div>
    <?php return ob_get_clean();
};
$priceRow = function ($i, $f) use ($h, $sizes, $places, $fmt) {
    ob_start(); ?>
    <tr data-i="<?= $h($i) ?>">
      <th data-title><?= $h($f['name'] !== '' ? $f['name'] : 'Nouvelle formule') ?></th>
      <?php foreach ($sizes as $sk => $sl): foreach ($places as $pk => $pl): $k = $sk . '_' . $pk; ?>
      <td><input type="text" inputmode="decimal" name="formulas[<?= $h($i) ?>][prices][<?= $h($k) ?>]" value="<?= $h($fmt(isset($f['prices'][$k]) ? $f['prices'][$k] : null)) ?>" placeholder="<?= $pk === 'atelier' ? '= dom.' : 'devis' ?>" aria-label="<?= $h($sl . ' ' . $pl) ?>"></td>
      <?php endforeach; endforeach; ?>
    </tr>
    <?php return ob_get_clean();
};
$emptyF = array('key' => '', 'name' => '', 'tagline' => '', 'duration' => '', 'cta_url' => '', 'prices' => array());
$oz = $cfg['ozone'];
$txtGroups = array();
foreach (knCaTexts() as $k => $d) $txtGroups[$d[2]][$k] = $d;
?>
<div class="page-header">
  <div>
    <h1>Simulateur auto</h1>
    <p class="page-sub">Deux questions, et le visiteur voit la formule qui lui convient avec son prix exact. Ces réglages valent pour tous les blocs « Simulateur auto » du site.</p>
  </div>
  <?php if (!empty($preview_url)): ?><div class="page-header__actions"><a class="btn btn-secondary" href="<?= $h($preview_url) ?>" target="_blank" rel="noopener">Tester sur le site ↗</a></div><?php endif; ?>
</div>
<?php if ($source === 'legacy'): ?>
<div class="flash-success">Les réglages d'un bloc existant ont été repris. Vérifiez-les puis cliquez sur « Enregistrer ».</div>
<?php elseif ($source === 'default'): ?>
<div class="flash-success">Valeurs par défaut chargées : vérifiez les prix puis enregistrez.</div>
<?php endif; ?>

<form method="POST" action="/admin/car-advisor" id="ca-form">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <input type="hidden" name="tab" value="formules" data-tabfield>

  <nav class="ca-tabs" role="tablist">
    <?php foreach (array('formules' => 'Formules', 'prix' => 'Prix', 'questions' => 'Questions', 'conseils' => 'Conseils', 'textes' => 'Textes') as $tk => $tl): ?>
    <button type="button" role="tab" class="ca-tab" data-tab="<?= $tk ?>"><?= $h($tl) ?></button>
    <?php endforeach; ?>
  </nav>

  <section class="ca-panel" data-panel="formules">
    <p class="ca-help">Le titre, le texte et le fond du bloc se modifient dans la page elle-même. La formule conseillée se règle dans l'onglet « Conseils ».</p>
    <div data-list="formulas"><?php foreach ($cfg['formulas'] as $i => $f) echo $formulaCard((string) $i, $f); ?></div>
    <button type="button" class="btn btn-secondary" data-add="formulas">+ Ajouter une formule</button>
  </section>

  <section class="ca-panel" data-panel="prix" hidden>
    <p class="ca-help">Prix exacts en euros, TVA comprise. Case vide = « Sur devis ». Un prix atelier vide reprend le prix à domicile. Le bloc de prix de la page a ses propres prix : pensez à modifier les deux.</p>
    <div class="ca-table-wrap"><table class="ca-table">
      <thead>
        <tr><th rowspan="2">Formule</th><?php foreach ($sizes as $sl): ?><th colspan="2"><?= $h($sl) ?></th><?php endforeach; ?></tr>
        <tr><?php foreach ($sizes as $sl): foreach ($places as $pl): ?><th class="ca-sub"><?= $h($pl) ?></th><?php endforeach; endforeach; ?></tr>
      </thead>
      <tbody data-list="prices"><?php foreach ($cfg['formulas'] as $i => $f) echo $priceRow((string) $i, $f); ?></tbody>
    </table></div>
    <div class="card" style="margin-top:18px">
      <div class="card-title">Deux formules ensemble</div>
      <div class="form-group" style="max-width:320px;margin-bottom:0"><label>Remise sur la 2e formule (%)</label><input type="number" name="addon_discount" min="0" max="90" step="1" value="<?= $h($cfg['addon_discount']) ?>"></div>
    </div>
    <div class="card">
      <div class="card-title">Option ozone</div>
      <div class="form-group ca-checks"><label><input type="checkbox" name="ozone[on]" value="1"<?= $oz['on'] ? ' checked' : '' ?>> Proposer la case « odeur »</label></div>
      <div class="form-row">
        <div class="form-group"><label>Prix €</label><input type="text" inputmode="decimal" name="ozone[price]" value="<?= $h($fmt($oz['price'])) ?>"></div>
        <?php $field('ozone[name]', 'Nom dans le détail du prix', $oz['name'], 60); ?>
      </div>
      <div class="form-row">
        <?php $field('ozone[label]', 'Texte de la case', $oz['label'], 80); $field('ozone[sub]', 'Précision', $oz['sub'], 160); ?>
      </div>
      <div class="form-row">
        <?php $field('ozone[booking]', "Nom de l'option dans la réservation", $oz['booking'], 60); $field('ozone[with]', "Après le prix de l'autre formule", $oz['with'], 40); ?>
      </div>
    </div>
  </section>

  <section class="ca-panel" data-panel="questions" hidden>
    <?php foreach (array('vehicles' => 'Véhicules', 'interior' => $cfg['txt']['q_int'], 'exterior' => $cfg['txt']['q_ext']) as $list => $title): ?>
    <div class="card">
      <div class="card-title"><?= $h($title) ?></div>
      <?php foreach ($cfg[$list] as $i => $s): ?>
      <div class="ca-sub-card">
        <input type="hidden" name="<?= $list ?>[<?= $i ?>][key]" value="<?= $h($s['key']) ?>">
        <div class="form-row<?= $list === 'vehicles' ? ' ca-row3' : '' ?>">
          <?php
          $field($list . '[' . $i . '][label]', $list === 'vehicles' ? 'Taille' : 'Réponse', $s['label'], $list === 'vehicles' ? 40 : 60);
          $field($list . '[' . $i . '][sub]', $list === 'vehicles' ? 'Exemples' : 'Précision', $s['sub'], $list === 'vehicles' ? 60 : 80);
          if ($list === 'vehicles') $field($list . '[' . $i . '][booking]', 'Nom de la taille dans la réservation', $s['booking'], 60);
          ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="ca-panel" data-panel="conseils" hidden>
    <p class="ca-help">Pour chaque combinaison de réponses : la formule conseillée, la phrase qui l'explique, et une autre formule proposée en dessous. Après l'ajout d'une formule, enregistrez pour pouvoir la choisir ici.</p>
    <?php foreach ($cfg['interior'] as $in): ?>
    <div class="card">
      <div class="card-title"><?= $h($in['label']) ?></div>
      <div class="ca-cases">
      <?php foreach ($cfg['exterior'] as $x): $cell = $cfg['grid'][$in['key']][$x['key']]; $n = 'grid[' . $in['key'] . '][' . $x['key'] . ']'; ?>
        <fieldset class="ca-case">
          <legend>Extérieur : <?= $h(mb_strtolower(mb_substr($x['label'], 0, 1)) . mb_substr($x['label'], 1)) ?></legend>
          <div class="form-group"><label>Formule conseillée</label><select name="<?= $h($n) ?>[rec]"><?php $options($cell['rec']); ?></select></div>
          <div class="form-group"><label>+ 2e formule</label><select name="<?= $h($n) ?>[rec_addon]"><?php $options($cell['rec_addon'], 'Aucune'); ?></select></div>
          <div class="form-group"><label>Pourquoi</label><textarea name="<?= $h($n) ?>[why]" rows="4" maxlength="300"><?= $h($cell['why']) ?></textarea></div>
          <?php $field($n . '[duration]', 'Durée', $cell['duration'], 40, 'vide = celle de la formule'); ?>
          <div class="form-group"><label>Autre formule proposée</label><select name="<?= $h($n) ?>[alt]"><?php $options($cell['alt'], 'Aucune'); ?></select></div>
          <?php $field($n . '[alt_label]', "Au-dessus de l'autre formule", $cell['alt_label'], 60, 'ex. Plus complet'); ?>
          <details class="ca-more"<?= $cell['alt_addon'] !== '' || $cell['url'] !== '' ? ' open' : '' ?>><summary>Plus de réglages</summary>
            <div class="form-group"><label>+ 2e formule pour l'autre formule</label><select name="<?= $h($n) ?>[alt_addon]"><?php $options($cell['alt_addon'], 'Aucune'); ?></select></div>
            <?php $field($n . '[url]', 'Lien du bouton', $cell['url'], 300, 'vide = celui de la formule'); ?>
          </details>
        </fieldset>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <section class="ca-panel" data-panel="textes" hidden>
    <p class="ca-help">Un champ vidé reprend son texte d'origine.</p>
    <?php foreach ($txtGroups as $gt => $rows): ?>
    <div class="card">
      <div class="card-title"><?= $h($gt) ?></div>
      <div class="ca-txt"><?php foreach ($rows as $k => $d) $field('txt[' . $k . ']', $d[0], $cfg['txt'][$k], 300, '', ' placeholder="' . $h($d[1]) . '"'); ?></div>
    </div>
    <?php endforeach; ?>
  </section>

  <div class="ca-savebar"><span class="ca-dirty" data-dirty hidden>Modifications non enregistrées</span><button type="button" class="btn btn-secondary" data-cancel hidden>Annuler</button><button type="submit" class="btn">Enregistrer</button></div>
</form>

<template id="ca-tpl-formulas"><?= $formulaCard('__I__', $emptyF) ?></template>
<template id="ca-tpl-prices"><?= $priceRow('__I__', $emptyF) ?></template>

<style>
.ca-tabs { display: inline-flex; flex-wrap: wrap; gap: 4px; background: #EFEAE0; padding: 4px; border-radius: 12px; margin-bottom: 18px; }
.ca-tab { appearance: none; border: 0; background: none; font: inherit; font-size: 14px; font-weight: 600; padding: 7px 14px; border-radius: 9px; cursor: pointer; color: var(--ink-2); }
.ca-tab.is-active { background: #fff; color: var(--navy); box-shadow: 0 1px 2px rgba(27,42,74,.12); }
.ca-help { color: var(--color-muted); font-size: .875rem; margin: 0 0 1rem; }
.ca-item__bar { display: flex; justify-content: space-between; align-items: center; gap: .5rem; margin-bottom: .75rem; }
.ca-item__tools { display: inline-flex; gap: .25rem; }
.ca-checks { display: flex; flex-wrap: wrap; gap: .35rem 1.1rem; }
.ca-checks label { display: inline-flex; align-items: center; gap: .35rem; font-weight: 400; margin: 0; }
.ca-table-wrap { overflow-x: auto; }
.ca-table { border-collapse: collapse; width: 100%; min-width: 760px; font-size: .875rem; }
.ca-table th, .ca-table td { border: 1px solid var(--color-border); padding: .4rem .5rem; text-align: left; }
.ca-table thead th { background: rgba(0,0,0,.03); white-space: nowrap; }
.ca-table .ca-sub { font-weight: 500; font-size: .78rem; }
.ca-table td input { width: 5.5rem; }
@media (min-width: 900px) { .form-row.ca-row3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.ca-cases { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; }
.ca-case { min-width: 0; margin: 0; padding: 4px 14px 12px; border: 1px solid var(--color-border); border-radius: 12px; }
.ca-case legend { padding: 0 6px; font-weight: 600; font-size: .9rem; }
.ca-case select, .ca-case textarea { width: 100%; }
.ca-case .form-group { margin-bottom: .75rem; }
.ca-more summary { cursor: pointer; font-size: .85rem; font-weight: 600; margin-bottom: .6rem; }
.ca-txt { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0 18px; }
.ca-sub-card { padding: .75rem 0; border-top: 1px solid var(--color-border); }
.ca-sub-card:first-of-type { border-top: 0; }
.ca-savebar { position: sticky; bottom: 0; display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding: 14px 0; background: var(--cream, #F7F4EC); border-top: 1px solid var(--line); margin-top: 18px; z-index: 5; }
.ca-dirty { margin-right: auto; font-size: 14px; font-weight: 600; color: #B45309; }
</style>
<script>
(function () {
  var form = document.getElementById('ca-form');
  var tabs = form.querySelectorAll('[data-tab]'), panels = form.querySelectorAll('[data-panel]'), tabField = form.querySelector('[data-tabfield]');
  function show(name) {
    var ok = false; tabs.forEach(function (t) { if (t.dataset.tab === name) ok = true; });
    if (!ok) name = 'formules';
    tabs.forEach(function (t) { var on = t.dataset.tab === name; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
    tabField.value = name;
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }); });
  show((location.hash || '').slice(1));

  var seq = Date.now();
  function wire(item, list) {
    var name = item.querySelector('[data-name]');
    if (name) name.addEventListener('input', function () {
      var label = name.value || (list === 'formulas' ? 'Nouvelle formule' : 'Nouvel élément');
      item.querySelector('[data-title]').textContent = label;
      if (list === 'formulas') { var row = form.querySelector('[data-list="prices"] [data-i="' + item.dataset.i + '"] [data-title]'); if (row) row.textContent = label; }
    });
    var up = item.querySelector('[data-up]'), down = item.querySelector('[data-down]'), rm = item.querySelector('[data-remove]');
    if (up) up.addEventListener('click', function () { var p = item.previousElementSibling; if (p) item.parentNode.insertBefore(item, p); syncPrices(); });
    if (down) down.addEventListener('click', function () { var n = item.nextElementSibling; if (n) item.parentNode.insertBefore(n, item); syncPrices(); });
    if (rm) rm.addEventListener('click', function () {
      if (list === 'formulas' && form.querySelectorAll('[data-list="formulas"] .ca-item').length <= 1) { alert('Il faut au moins une formule.'); return; }
      if (!confirm('Supprimer cet élément ?')) return;
      if (list === 'formulas') { var row = form.querySelector('[data-list="prices"] [data-i="' + item.dataset.i + '"]'); if (row) row.remove(); }
      item.remove();
    });
  }
  // La grille de prix suit l'ordre des formules
  function syncPrices() {
    var body = form.querySelector('[data-list="prices"]');
    form.querySelectorAll('[data-list="formulas"] .ca-item').forEach(function (it) { var r = body.querySelector('[data-i="' + it.dataset.i + '"]'); if (r) body.appendChild(r); });
  }
  ['formulas'].forEach(function (list) {
    form.querySelectorAll('[data-list="' + list + '"] .ca-item').forEach(function (it) { wire(it, list); });
    var add = form.querySelector('[data-add="' + list + '"]');
    add.addEventListener('click', function () {
      var i = 'n' + (seq++);
      var tpl = document.getElementById('ca-tpl-' + list).innerHTML.replace(/__I__/g, i);
      var box = form.querySelector('[data-list="' + list + '"]');
      box.insertAdjacentHTML('beforeend', tpl);
      var it = box.lastElementChild; wire(it, list);
      if (list === 'formulas') form.querySelector('[data-list="prices"]').insertAdjacentHTML('beforeend', document.getElementById('ca-tpl-prices').innerHTML.replace(/__I__/g, i));
      var first = it.querySelector('[data-name]'); if (first) first.focus();
    });
  });
})();
</script>
<script>
(function () {
  var f = document.getElementById('ca-form'); if (!f) return;
  var d = false, bar = f.querySelector('[data-dirty]'), c = f.querySelector('[data-cancel]');
  function on() { if (d) return; d = true; bar.hidden = false; c.hidden = false; }
  f.addEventListener('input', on); f.addEventListener('change', on);
  f.addEventListener('click', function (e) { if (e.target.closest('[data-add],[data-remove],[data-up],[data-down]')) on(); });
  c.addEventListener('click', function () { if (confirm('Annuler les modifications non enregistrées ?')) { d = false; location.reload(); } });
  f.addEventListener('submit', function () { d = false; });
  window.addEventListener('beforeunload', function (e) { if (d) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
