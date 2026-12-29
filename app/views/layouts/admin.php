<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($title) ? htmlspecialchars($title) . ' — Admin Keepnew' : 'Admin Keepnew'; ?></title>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/public/assets/favicon/keepnew-180.png">
<link rel="stylesheet" href="/public/assets/admin.css?v=<?= @filemtime(ROOT_PATH . '/public/assets/admin.css') ?: 1 ?>">
</head>
<body class="admin-layout<?php if (!\App\Core\Auth::isLoggedIn()) echo ' admin-layout--login'; ?>">
<?php if (\App\Core\Auth::isLoggedIn()): ?>
<?php
$__path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$__base = '/' . ADMIN_PATH;
$__sec = 'accueil';
foreach (array(
    'pages' => '/pages', 'articles' => '/posts', 'articles2' => '/categories', 'realisations' => '/projects',
    'medias' => '/media', 'blocs' => '/blocks', 'menus' => '/menus', 'liens' => '/error-logs', 'liens2' => '/redirections',
    'auto' => '/car-advisor', 'tapis' => '/rug', 'reglages' => '/settings', 'compte' => '/account',
) as $__k => $__p) {
    if (strpos($__path . '/', $__base . $__p . '/') === 0) { $__sec = rtrim($__k, '2'); break; }
}
// Badge « Liens cassés » : recalculé au plus toutes les 5 minutes.
if (!isset($_SESSION['kn_nav_404']) || ($_SESSION['kn_nav_404'][1] ?? 0) < time() - 300) {
    $__n404 = 0;
    try { $__s = \App\Core\NotFoundLog::summary(\App\Core\Database::getInstance()); $__n404 = (int) $__s['todo']; } catch (\Throwable $e) {}
    $_SESSION['kn_nav_404'] = array($__n404, time());
}
$__n404 = (int) $_SESSION['kn_nav_404'][0];
$__mail = (string) ($_SESSION['user_email'] ?? '');
$__initial = $__mail !== '' ? strtoupper(substr($__mail, 0, 1)) : 'K';
$__ico = array(
    'accueil' => 'M3 11l9-7 9 7M5 10v10h14V10',
    'pages' => 'M6 3h9l4 4v14H6zM14 3v5h5',
    'articles' => 'M4 5h16M4 10h16M4 15h10M4 20h7',
    'realisations' => 'M3 7h18v13H3zM8 7V4h8v3',
    'medias' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6M15.5 9.5h.01',
    'blocs' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    'menus' => 'M4 6h16M4 12h16M4 18h10',
    'liens' => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
    'auto' => 'M5 16h14M6 16l1.5-5h9L18 16M5 16v3h3v-3M16 16v3h3v-3',
    'tapis' => 'M5 4h14v16H5zM5 8h14M5 16h14',
    'reglages' => 'M4 7h10M18 7h2M4 17h4M12 17h8M14 5v4M8 15v4',
);
$__item = function ($key, $href, $label, $badge = 0) use ($__sec, $__ico, $__base) {
    $on = $__sec === $key;
    echo '<a href="' . $__base . $href . '" class="nav-it' . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="page"' : '') . '>'
       . '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $__ico[$key] . '"/></svg>'
       . '<span class="nav-it__label">' . htmlspecialchars($label) . '</span>'
       . ($badge > 0 ? '<span class="nav-bdg">' . (int) $badge . '</span>' : '') . '</a>';
};
?>
<button type="button" class="nav-toggle" aria-controls="kn-sidebar" aria-expanded="false" onclick="var o=document.body.classList.toggle('nav-open');this.setAttribute('aria-expanded',o)">
  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span>Menu</span>
</button>
<div class="nav-scrim" onclick="document.body.classList.remove('nav-open')"></div>
<aside class="sidebar" id="kn-sidebar">
  <nav aria-label="Navigation de l'admin du site" class="nav">
    <div class="nav-brand">
      <a href="<?= $__base ?>">KEEPNEW</a>
      <span>Site</span>
    </div>
    <a href="<?= $__base ?>/pages/new" class="nav-new">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      Nouvelle page
    </a>
    <div class="nav-grp"><?php $__item('accueil', '', 'Accueil'); ?></div>
    <div class="nav-grp">
      <span class="nav-grp__label">Contenu</span>
      <?php $__item('pages', '/pages', 'Pages'); ?>
      <?php $__item('articles', '/posts', 'Articles de blog'); ?>
      <?php $__item('realisations', '/projects', 'Réalisations'); ?>
      <?php $__item('medias', '/media', 'Médias'); ?>
      <?php $__item('blocs', '/blocks', 'Blocs communs'); ?>
    </div>
    <div class="nav-grp">
      <span class="nav-grp__label">Navigation</span>
      <?php $__item('menus', '/menus', 'Menus'); ?>
      <?php $__item('liens', '/error-logs', 'Liens cassés', $__n404); ?>
    </div>
    <div class="nav-grp">
      <span class="nav-grp__label">Simulateurs</span>
      <?php $__item('auto', '/car-advisor', 'Auto'); ?>
      <?php $__item('tapis', '/rug', 'Tapis'); ?>
    </div>
    <div class="nav-grp"><?php $__item('reglages', '/settings', 'Réglages'); ?></div>
    <div class="nav-foot">
      <a href="/" target="_blank" rel="noopener" class="nav-it nav-it--site">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>
        <span class="nav-it__label">Voir le site</span>
      </a>
      <div class="nav-user">
        <span class="nav-user__av" aria-hidden="true"><?= htmlspecialchars($__initial) ?></span>
        <a href="<?= $__base ?>/account" class="nav-user__name<?= $__sec === 'compte' ? ' on' : '' ?>">Mon compte</a>
        <a href="<?= $__base ?>/logout" class="nav-user__out">Quitter</a>
      </div>
    </div>
  </nav>
</aside>
<?php endif; ?>
<main class="admin-main">
<?php
$flash = \App\Core\Auth::getFlash();
if ($flash): ?>
<div class="flash-<?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
<?php endif; ?>
<?php $this->content(); ?>
</main>
<script src="/public/assets/admin.js?v=<?= @filemtime(ROOT_PATH . '/public/assets/admin.js') ?: 1 ?>"></script>
<?php if (\App\Core\Auth::isLoggedIn()): ?>
<div id="media-modal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <span>Médiathèque</span>
      <button class="modal-close" type="button">&times;</button>
    </div>
    <div class="modal-body">
      <div id="media-modal-grid" class="media-grid"></div>
    </div>
  </div>
</div>

<?php
// Bibliothèque d'icônes exposée au sélecteur de l'éditeur de blocs
require_once APP_PATH . '/views/blocks/_block_helpers.php';
$__iconDir   = ROOT_PATH . '/public/assets/icons';
$__iconFiles = is_dir($__iconDir) ? glob($__iconDir . '/*.svg') : array();
$__brandIcons = array_map(function ($f) { return basename($f, '.svg'); }, $__iconFiles ?: array());
sort($__brandIcons);
$__fallbackIcons = array_values(array_diff(array_keys(knIconPaths()), $__brandIcons));
sort($__fallbackIcons);

$__iconPayload = array();
foreach (array(array('Icônes Keepnew', $__brandIcons), array('Icônes génériques', $__fallbackIcons)) as $__grp) {
    foreach ($__grp[1] as $__n) {
        $__iconPayload[] = array('name' => $__n, 'group' => $__grp[0], 'svg' => knIcon($__n, array('size' => 26)));
    }
}
?>
<script>window.KN_ICON_LIBRARY = <?= json_encode($__iconPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>

<datalist id="kn-icon-list">
  <?php foreach (array_merge($__brandIcons, $__fallbackIcons) as $__n): ?>
  <option value="<?= htmlspecialchars($__n) ?>"></option>
  <?php endforeach; ?>
</datalist>

<div id="icon-modal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <span>Choisir une icône</span>
      <button class="modal-close" type="button">&times;</button>
    </div>
    <div class="modal-body">
      <input type="text" id="icon-modal-search" placeholder="Rechercher une icône…" style="width:100%;margin-bottom:1rem">
      <div id="icon-modal-grid" class="icon-grid"></div>
    </div>
  </div>
</div>
<?php endif; ?>
</body>
</html>
