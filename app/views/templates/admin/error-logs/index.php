<?php
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$help = array(
    'todo'  => 'Adresses demandées ces 30 derniers jours qui n\'existent pas. Choisissez la page où envoyer le visiteur puis « Rediriger ». Les liens cassés de votre propre site sont en premier.',
    'done'  => 'Une redirection existe déjà pour ces adresses : plus rien à faire. Vous pouvez les effacer.',
    'old'   => 'Page de nouveau en ligne, ou adresse plus demandée depuis plus de 30 jours : plus rien à faire.',
    'noise' => 'Robots qui cherchent des failles (wp-login.php, config.json…), souvent en faisant semblant de venir de votre site, et images de l\'ancien site. Aucun lien de votre site n\'y mène : rien à faire.',
);
$fmtDate = function ($d) {
    $t = strtotime((string) $d); if (!$t) return '—';
    $days = (int) floor((strtotime('today') - strtotime(date('Y-m-d', $t))) / 86400);
    if ($days <= 0) return 'aujourd\'hui';
    if ($days === 1) return 'hier';
    $m = array('', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.');
    return (int) date('j', $t) . ' ' . $m[(int) date('n', $t)] . (date('Y', $t) !== date('Y') ? ' ' . date('Y', $t) : '');
};
$source = function ($ref, $internal, $place, $noise) use ($h) {
    if ($internal) return '<span class="lk-src lk-src--int">' . ($place !== '' ? 'lien cassé dans ' . $h($place) : 'fichier manquant sur votre site') . '</span>';
    if ($noise) return '';
    if (!$ref) return '<span class="lk-src">accès direct</span>';
    $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
    foreach (array('google' => 'depuis Google', 'bing' => 'depuis Bing', 'facebook' => 'depuis Facebook', 'instagram' => 'depuis Instagram') as $k => $l) {
        if (strpos($host, $k) !== false) return '<span class="lk-src">' . $l . '</span>';
    }
    return '<span class="lk-src" title="' . $h($ref) . '">depuis ' . $h(preg_replace('/^www\./', '', $host) ?: 'un autre site') . '</span>';
};
$labelOf = array(); foreach ($targets as $t) { $labelOf[$t['url']] = $t['label']; }
$__on = 'todo';
?>
<div class="page-header">
  <div>
    <h1>Liens cassés</h1>
    <p class="page-sub">Les adresses que des visiteurs ont demandées et qui n'existent pas. Une redirection les envoie vers la bonne page.</p>
  </div>
  <div class="page-header__actions"><a href="/admin/redirections#new" class="btn btn-secondary">+ Nouvelle redirection</a></div>
</div>

<form method="post" action="/admin/error-logs/clear" id="el-form">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <input type="hidden" name="what" value="">
  <input type="hidden" name="id" value="">
  <input type="hidden" name="tab" value="todo">
</form>

<?php require __DIR__ . '/../_parts/links_tabs.php'; ?>

<?php foreach ($help as $k => $txt): $list = $groups[$k]; ?>
<section class="lk-panel" data-panel="<?= $k ?>" hidden>
  <div class="lk-bar">
    <p class="lk-help"><?= $h($txt) ?></p>
    <?php if ($list && $k !== 'todo'): ?><button type="button" class="btn btn-secondary btn-sm" data-clear="<?= $k ?>">Tout effacer</button><?php endif; ?>
  </div>
  <?php if (!$list): ?>
    <div class="card lk-empty"><?= $k === 'todo' ? '<strong>Rien à corriger.</strong> Aucune page introuvable ces 30 derniers jours.' : 'Aucune adresse ici.' ?></div>
  <?php else: ?>
  <div class="card lk-card">
    <div class="lk-head"><span>Adresse demandée</span><span>Visites</span><span>Dernière fois</span><span><?= ($k === 'todo' || $k === 'old') ? 'Rediriger vers' : '' ?></span></div>
    <?php foreach ($list as $r): $sug = isset($r['suggest']) ? $r['suggest'] : ''; ?>
    <div class="lk-row">
      <div class="lk-url"><code><?= $h($r['url']) ?></code><?= $source($r['referer'], $r['internal'], $r['place'], $k === 'noise') ?></div>
      <div class="lk-n"><span class="lk-lab">Visites</span><?= (int) $r['count'] ?></div>
      <div class="lk-d"><span class="lk-lab">Dernière fois</span><?= $h($fmtDate($r['last_seen'])) ?></div>
      <div class="lk-act">
        <?php if ($k === 'todo' || $k === 'old'): ?>
        <form method="post" action="/admin/redirections" class="lk-redir">
          <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
          <input type="hidden" name="from_url" value="<?= $h($r['url']) ?>">
          <input type="hidden" name="back" value="<?= $k ?>">
          <select name="to_url" aria-label="Rediriger <?= $h($r['url']) ?> vers" class="lk-sel<?= $sug ? ' lk-sel--sug' : '' ?>">
            <option value=""><?= $sug ? '' : 'Choisir une page…' ?></option>
            <?php if ($sug): ?><option value="<?= $h($sug) ?>" selected>Suggéré : <?= $h($labelOf[$sug]) ?></option><?php endif; ?>
            <?php $grp = ''; foreach ($targets as $t): if ($t['url'] === $sug) continue;
              if ($t['group'] !== $grp) { if ($grp !== '') echo '</optgroup>'; $grp = $t['group']; echo '<optgroup label="' . $h($grp) . '">'; } ?>
              <option value="<?= $h($t['url']) ?>"><?= $h($t['label']) ?></option>
            <?php endforeach; if ($grp !== '') echo '</optgroup>'; ?>
            <option value="__other">Autre adresse…</option>
          </select>
          <input type="text" class="lk-other" placeholder="/adresse ou https://…" hidden>
          <button type="submit" class="btn btn-sm">Rediriger</button>
        </form>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary btn-sm" data-del="<?= (int) $r['id'] ?>" title="Retirer cette adresse de la liste"><?= $k === 'todo' ? 'Ignorer' : 'Effacer' ?></button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<p class="lk-foot">La page suggérée est trouvée à partir des mots de l'adresse. Une redirection est permanente (301) : Google transfère le référencement vers la nouvelle page.
  <button type="button" class="lk-linkbtn" data-clear="all">Vider tout le journal</button></p>

<script>
(function () {
  var tabs = document.querySelectorAll('.lk-tabs [data-tab]'), panels = document.querySelectorAll('[data-panel]'), f = document.getElementById('el-form');
  function show(n) {
    if (!document.querySelector('[data-panel="' + n + '"]')) n = 'todo';
    tabs.forEach(function (t) { t.classList.toggle('on', t.dataset.tab === n); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== n; });
    f.elements.tab.value = n;
  }
  tabs.forEach(function (t) { if (t.dataset.tab === 'redir') return; t.addEventListener('click', function (e) { e.preventDefault(); show(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }); });
  show((location.hash || '').slice(1));
  document.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', function () { f.elements.what.value = 'one'; f.elements.id.value = b.dataset.del; f.submit(); }); });
  document.querySelectorAll('[data-clear]').forEach(function (b) { b.addEventListener('click', function () {
    var w = b.dataset.clear; if (!confirm(w === 'all' ? 'Vider tout le journal des liens cassés ?' : 'Effacer toutes les adresses de cet onglet ?')) return;
    f.elements.what.value = w; f.submit();
  }); });
  document.querySelectorAll('.lk-redir').forEach(function (form) {
    var sel = form.querySelector('select'), other = form.querySelector('.lk-other');
    sel.addEventListener('change', function () { var o = sel.value === '__other'; other.hidden = !o; if (o) other.focus(); sel.classList.remove('lk-sel--sug'); });
    form.addEventListener('submit', function (e) {
      if (sel.value === '__other') { if (!other.value.trim()) { e.preventDefault(); other.focus(); return; } sel.options[sel.selectedIndex].value = other.value.trim(); }
      else if (!sel.value) { e.preventDefault(); sel.focus(); }
    });
  });
})();
</script>
