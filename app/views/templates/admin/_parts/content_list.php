<?php
/**
 * Liste commune Pages / Articles / Réalisations.
 * Attend $L = array(
 *   'kind' => 'pages'|'posts'|'projects', 'rows' => [...], 'csrf' => '...',
 *   'title' => 'Pages', 'sub' => '...', 'new_label' => 'Nouvelle page', 'singular' => 'page',
 *   'url' => callable(row) => adresse publique, 'col' => array('Libellé', callable(row) => html) | null,
 *   'duplicate' => bool, 'extra_actions' => html, 'empty_html' => html
 * )
 */
$e     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$base  = '/' . ADMIN_PATH . '/' . $L['kind'];
$rows  = $L['rows'];
$statut = isset($_GET['statut']) ? (string) $_GET['statut'] : '';
$q      = trim(isset($_GET['q']) ? (string) $_GET['q'] : '');
$sans   = isset($_GET['sans']) ? (string) $_GET['sans'] : '';
$host   = (isset($_SERVER['HTTP_HOST']) ? preg_replace('/^www\./', '', (string) $_SERVER['HTTP_HOST']) : 'keepnew.be');

$counts = array('' => count($rows), 'en-ligne' => 0, 'brouillon' => 0);
foreach ($rows as $r) { $counts[$r['status'] === 'published' ? 'en-ligne' : 'brouillon']++; }
$shown = array_values(array_filter($rows, function ($r) use ($statut, $q, $sans) {
    if ($statut === 'en-ligne' && $r['status'] !== 'published') return false;
    if ($statut === 'brouillon' && $r['status'] === 'published') return false;
    if ($sans === 'description' && ($r['status'] !== 'published' || trim((string) ($r['meta_description'] ?? '')) !== '')) return false;
    if ($q !== '') {
        $hay = mb_strtolower($r['title'] . ' ' . $r['slug'], 'UTF-8');
        if (mb_strpos($hay, mb_strtolower($q, 'UTF-8'), 0, 'UTF-8') === false) return false;
    }
    return true;
}));
usort($shown, function ($a, $b) { return strcmp((string) $b['updated_at'], (string) $a['updated_at']); });
$tab = function ($key, $label) use ($statut, $counts, $q, $e) {
    $href = '?' . http_build_query(array_filter(array('statut' => $key, 'q' => $q)));
    return '<a href="' . $e($href === '?' ? '?' : $href) . '"' . ($statut === $key ? ' class="on" aria-current="true"' : '') . '>' . $label . '<small>' . (int) $counts[$key] . '</small></a>';
};
$when = function ($dt) {
    $t = strtotime((string) $dt);
    if (!$t) return '—';
    if (date('Y-m-d', $t) === date('Y-m-d')) return "Aujourd'hui, " . date('H:i', $t);
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Hier, ' . date('H:i', $t);
    return date('d/m/Y', $t);
};
?>
<header class="page-header" style="justify-content:space-between">
  <div>
    <h1><?= $e($L['title']) ?></h1>
    <?php if (!empty($L['sub'])): ?><p class="page-sub"><?= $e($L['sub']) ?></p><?php endif; ?>
  </div>
  <div class="page-header__actions">
    <?= $L['extra_actions'] ?? '' ?>
    <a href="<?= $base ?>/new" class="btn">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      <?= $e($L['new_label']) ?>
    </a>
  </div>
</header>

<?php if ($sans === 'description'): ?>
<div class="kn-notice kn-notice--warn">
  <strong>Pages en ligne sans description Google</strong>
  <span>Ouvrez chaque page, onglet « Google et partage », pour écrire les deux lignes que Google affiche sous le titre. <a href="<?= $base ?>">Voir toutes les pages</a></span>
</div>
<?php endif; ?>

<div class="kn-filters">
  <nav class="kn-tabs" aria-label="Filtrer par statut">
    <?= $tab('', 'Toutes') ?><?= $tab('en-ligne', 'En ligne') ?><?= $tab('brouillon', 'Brouillons') ?>
  </nav>
  <form class="kn-search" method="get" role="search">
    <?php if ($statut !== ''): ?><input type="hidden" name="statut" value="<?= $e($statut) ?>"><?php endif; ?>
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
    <input type="search" name="q" value="<?= $e($q) ?>" placeholder="Rechercher <?= $e($L['search_label'] ?? ('une ' . $L['singular'])) ?>" aria-label="Rechercher">
  </form>
</div>

<div class="card" style="padding:8px 20px">
  <?php if (empty($rows)): ?>
    <div style="padding:20px 0"><?= $L['empty_html'] ?? '<p class="mut" style="margin:0">Rien pour l\'instant.</p>' ?></div>
  <?php elseif (empty($shown)): ?>
    <p class="mut" style="padding:20px 0;margin:0">Aucun résultat<?= $q !== '' ? ' pour « ' . $e($q) . ' »' : '' ?>. <a href="<?= $base ?>">Tout afficher</a></p>
  <?php else: ?>
  <div class="table-wrap table-wrap--menu">
    <table class="kn-table">
      <thead>
        <tr>
          <th><?= $e(ucfirst($L['singular'])) ?></th>
          <?php if (!empty($L['col'])): ?><th class="hide-sm"><?= $e($L['col'][0]) ?></th><?php endif; ?>
          <th>Statut</th>
          <th class="hide-sm">Dernière modification</th>
          <th><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($shown as $r):
        $id = (int) $r['id'];
        $on = $r['status'] === 'published';
        $pub = call_user_func($L['url'], $r);
        $edit = $base . '/' . $id . '/edit'; ?>
        <tr>
          <td>
            <a href="<?= $edit ?>" class="cell-title"><?= $e($r['title'] !== '' ? $r['title'] : 'Sans titre') ?></a>
            <span class="cell-sub"><?= $e($host . $pub) ?><?= ($r['lang'] ?? 'fr') !== 'fr' ? ' · ' . $e(strtoupper($r['lang'])) : '' ?></span>
          </td>
          <?php if (!empty($L['col'])): ?><td class="hide-sm"><?= call_user_func($L['col'][1], $r) ?></td><?php endif; ?>
          <td><span class="pill <?= $on ? 'pill--ok' : 'pill--draft' ?>"><?= $on ? 'En ligne' : 'Brouillon' ?></span></td>
          <td class="hide-sm mut" style="white-space:nowrap"><?= $e($when($r['updated_at'])) ?></td>
          <td>
            <div class="cell-actions">
              <a href="<?= $edit ?>" class="btn btn-secondary btn-sm">Modifier</a>
              <a href="<?= $e($pub) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm btn-icon" title="<?= $on ? 'Voir sur le site' : 'Aperçu du brouillon' ?>" aria-label="<?= $on ? 'Voir sur le site' : 'Aperçu du brouillon' ?> : <?= $e($r['title']) ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>
              </a>
              <details class="kn-menu">
                <summary class="btn btn-secondary btn-sm btn-icon" aria-label="Plus d'actions : <?= $e($r['title']) ?>">⋯</summary>
                <div class="kn-menu__list">
                  <form method="POST" action="<?= $base ?>/<?= $id ?>/status">
                    <input type="hidden" name="csrf_token" value="<?= $e($L['csrf']) ?>">
                    <input type="hidden" name="status" value="<?= $on ? 'draft' : 'published' ?>">
                    <button type="submit"><?= $on ? 'Repasser en brouillon' : 'Publier maintenant' ?></button>
                  </form>
                  <?php if (!empty($L['duplicate'])): ?>
                  <form method="POST" action="<?= $base ?>/<?= $id ?>/duplicate">
                    <input type="hidden" name="csrf_token" value="<?= $e($L['csrf']) ?>">
                    <button type="submit">Dupliquer</button>
                  </form>
                  <?php endif; ?>
                  <button type="button" data-copy="<?= $e($pub) ?>">Copier le lien</button>
                  <form method="POST" action="<?= $base ?>/<?= $id ?>/delete" onsubmit="return confirm('Supprimer définitivement « <?= $e(addslashes($r['title'])) ?> » ? Cette action ne peut pas être annulée.')">
                    <input type="hidden" name="csrf_token" value="<?= $e($L['csrf']) ?>">
                    <button type="submit" class="is-danger">Supprimer</button>
                  </form>
                </div>
              </details>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var url = location.origin + b.getAttribute('data-copy');
    var done = function () { b.textContent = 'Lien copié'; setTimeout(function () { b.textContent = 'Copier le lien'; }, 1600); };
    if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () { prompt('Lien à copier', url); });
    else prompt('Lien à copier', url);
  });
});
document.addEventListener('click', function (ev) {
  document.querySelectorAll('details.kn-menu[open]').forEach(function (d) { if (!d.contains(ev.target)) d.removeAttribute('open'); });
});
</script>
