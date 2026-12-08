<?php
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$tabs = array(
    'todo'  => array('À traiter', 'Pages introuvables vues ces 30 derniers jours. Créez une redirection vers la bonne page : la ligne passera dans « Redirigées ». Les liens cassés venant de votre propre site sont signalés en premier.'),
    'done'  => array('Redirigées', 'Une redirection existe déjà pour ces adresses : plus rien à faire. Vous pouvez les effacer.'),
    'old'   => array('Anciennes', 'Plus vues depuis plus de 30 jours : probablement réglées ou sans importance.'),
    'noise' => array('Robots & scans', 'Requêtes automatiques de robots qui cherchent des failles (wp-login.php, .env, xmlrpc.php…). Elles n\'ont rien à voir avec vos visiteurs ni votre référencement : ne pas les rediriger.'),
);
$fmtDate = function ($d) { $t = strtotime((string) $d); return $t ? date('d/m/Y H:i', $t) : '—'; };
?>
<div class="page-header">
  <h1>Erreurs 404</h1>
</div>
<p style="color:var(--color-muted);margin:-.5rem 0 1rem;max-width:820px">Adresses demandées sur le site qui n'existent pas. Une ligne par adresse, avec le nombre de visites. Le chiffre du tableau de bord ne compte que l'onglet « À traiter ».</p>

<form method="post" action="/admin/error-logs/clear" id="el-form">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <input type="hidden" name="what" value="">
  <input type="hidden" name="id" value="">
  <input type="hidden" name="tab" value="todo">
</form>

<nav class="ca-tabs" role="tablist">
  <?php foreach ($tabs as $k => $t): ?>
  <button type="button" role="tab" class="ca-tab" data-tab="<?= $k ?>"><?= $h($t[0]) ?> <span class="el-count<?= $k === 'todo' && count($groups[$k]) ? ' el-count--hot' : '' ?>"><?= count($groups[$k]) ?></span></button>
  <?php endforeach; ?>
</nav>

<?php foreach ($tabs as $k => $t): $list = $groups[$k]; ?>
<section class="card" data-panel="<?= $k ?>" hidden>
  <div class="el-bar">
    <p class="ca-help" style="margin:0"><?= $h($t[1]) ?></p>
    <?php if ($list && $k !== 'todo'): ?>
    <button type="button" class="btn btn-secondary btn-sm" data-clear="<?= $k ?>">Tout effacer dans cet onglet</button>
    <?php endif; ?>
  </div>
  <?php if (!$list): ?>
    <p class="text-muted" style="margin:1rem 0 0"><?= $k === 'todo' ? 'Rien à traiter : aucune page introuvable ces 30 derniers jours.' : 'Aucune entrée.' ?></p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Adresse</th><th>Visites</th><th>Dernière visite</th><th>Provenance</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr>
          <td><code><?= $h($r['url']) ?></code><?php if ($r['internal']): ?> <span class="el-tag">lien cassé sur le site</span><?php endif; ?></td>
          <td><?= (int) $r['count'] ?></td>
          <td style="white-space:nowrap"><?= $h($fmtDate($r['last_seen'])) ?></td>
          <td><?= $r['referer'] ? '<small style="word-break:break-all">' . $h($r['referer']) . '</small>' : '<small class="text-muted">direct / inconnue</small>' ?></td>
          <td style="white-space:nowrap">
            <?php if ($k === 'todo' || $k === 'old'): ?><a href="/admin/redirections?from=<?= urlencode($r['url']) ?>" class="btn btn-secondary btn-sm">Rediriger</a><?php endif; ?>
            <button type="button" class="btn btn-danger btn-sm" data-del="<?= (int) $r['id'] ?>" title="Effacer cette ligne">×</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<p style="margin-top:1rem"><button type="button" class="btn btn-secondary btn-sm" data-clear="all">Vider tout le journal</button></p>

<style>
.ca-tabs { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); }
.ca-tab { appearance: none; border: 0; background: none; font: inherit; font-weight: 600; padding: .6rem .9rem; border-bottom: 3px solid transparent; cursor: pointer; color: var(--color-muted); }
.ca-tab.is-active { color: inherit; border-bottom-color: currentColor; }
.ca-help { color: var(--color-muted); font-size: .875rem; }
.el-count { display: inline-block; min-width: 1.4em; padding: .05em .45em; border-radius: 999px; background: rgba(0,0,0,.07); font-size: .78rem; text-align: center; }
.el-count--hot { background: var(--color-danger, #B3453E); color: #fff; }
.el-bar { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; margin-bottom: .75rem; }
.el-tag { display: inline-block; margin-left: .35rem; padding: .1em .5em; border-radius: 999px; background: #F7E4E2; color: #B3453E; font-size: .72rem; font-weight: 700; white-space: nowrap; }
</style>
<script>
(function () {
  var tabs = document.querySelectorAll('[data-tab]'), panels = document.querySelectorAll('[data-panel]'), f = document.getElementById('el-form');
  function show(n) {
    var ok = false; tabs.forEach(function (t) { if (t.dataset.tab === n) ok = true; }); if (!ok) n = 'todo';
    tabs.forEach(function (t) { t.classList.toggle('is-active', t.dataset.tab === n); });
    panels.forEach(function (p) { p.hidden = p.dataset.panel !== n; });
    f.elements.tab.value = n;
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); history.replaceState(null, '', '#' + t.dataset.tab); }); });
  show((location.hash || '').slice(1));
  document.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', function () { f.elements.what.value = 'one'; f.elements.id.value = b.dataset.del; f.submit(); }); });
  document.querySelectorAll('[data-clear]').forEach(function (b) { b.addEventListener('click', function () {
    var w = b.dataset.clear; if (!confirm(w === 'all' ? 'Vider tout le journal des 404 ?' : 'Effacer toutes les lignes de cet onglet ?')) return;
    f.elements.what.value = w; f.submit();
  }); });
})();
</script>
