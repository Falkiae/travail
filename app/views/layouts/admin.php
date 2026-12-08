<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($title) ? htmlspecialchars($title) . ' — Admin Keepnew' : 'Admin Keepnew'; ?></title>
<link rel="stylesheet" href="/public/assets/admin.css">
</head>
<body class="admin-layout<?php if (!\App\Core\Auth::isLoggedIn()) echo ' admin-layout--login'; ?>">
<?php if (\App\Core\Auth::isLoggedIn()): ?>
<?php
$__newMessages = 0;
try { $__newMessages = (int) \App\Core\Database::getInstance()->query("SELECT COUNT(*) FROM kn_contact_messages WHERE status = 'new'")->fetchColumn(); } catch (\Throwable $e) { $__newMessages = 0; }
?>
<aside class="sidebar">
  <div class="sidebar-logo">Keepnew</div>
  <nav>
    <a href="/admin">Dashboard</a>
    <a href="/admin/pages">Pages</a>
    <a href="/admin/posts">Blog</a>
    <a href="/admin/projects">Portfolio</a>
    <a href="/admin/media">Médiathèque</a>
    <a href="/admin/menus">Menus</a>
    <a href="/admin/blocks">Blocs</a>
    <a href="/admin/messages">Messages<?php if ($__newMessages > 0): ?> <span class="sidebar-badge"><?php echo $__newMessages; ?></span><?php endif; ?></a>
    <a href="/admin/sofa">Simulateur canapé</a>
    <a href="/admin/car-advisor">Simulateur auto</a>
    <a href="/admin/rug">Simulateur tapis</a>
    <a href="/admin/redirections">Redirections</a>
    <a href="/admin/settings">Réglages</a>
    <a href="/admin/error-logs">Erreurs 404</a>
  </nav>
  <div class="sidebar-footer"><a href="/admin/account">Mon compte</a> · <a href="/admin/logout">Déconnexion</a></div>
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
<script src="/public/assets/admin.js"></script>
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
