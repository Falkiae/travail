<?php
// Stats are passed from controller or computed here
$pagesCount    = $stats['pages'] ?? 0;
$postsCount    = $stats['posts'] ?? 0;
$projectsCount = $stats['projects'] ?? 0;
$errors404     = isset($stats['errors404']) && is_array($stats['errors404']) ? $stats['errors404'] : array('todo' => 0, 'todo_internal' => 0, 'noise' => 0, 'total' => 0);
?>

<div class="page-header">
  <h1>Dashboard</h1>
</div>

<!-- BOUTON TEMPORAIRE - À supprimer après usage -->
<div style="margin-bottom:1.5rem;padding:1rem 1.25rem;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
  <div>
    <strong>Initialisation des pages par défaut</strong>
    <p style="margin:.25rem 0 0;font-size:.85rem;color:#666;">Crée ou met à jour les pages Home, Blog, Portfolio et la page service Canapé.</p>
  </div>
  <form method="POST" action="/<?= ADMIN_PATH ?>/pages/seed" style="margin:0">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
    <button type="submit" class="btn" onclick="return confirm('Mettre à jour les pages par défaut ?')">Lancer le seed</button>
  </form>
</div>
<!-- /BOUTON TEMPORAIRE -->

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-value"><?= (int)$pagesCount ?></div>
    <div class="stat-label">Pages publiées</div>
  </div>
  <div class="stat-card">
    <div class="stat-value"><?= (int)$postsCount ?></div>
    <div class="stat-label">Articles publiés</div>
  </div>
  <div class="stat-card">
    <div class="stat-value"><?= (int)$projectsCount ?></div>
    <div class="stat-label">Projets publiés</div>
  </div>
  <a class="stat-card" href="/admin/error-logs" style="text-decoration:none;color:inherit">
    <div class="stat-value" style="color:<?= $errors404['todo'] > 0 ? 'var(--color-danger)' : 'var(--color-success, #3E7C4F)' ?>"><?= (int) $errors404['todo'] ?></div>
    <div class="stat-label">Erreurs 404 à traiter</div>
    <div style="font-size:.75rem;color:var(--color-muted);margin-top:.35rem;line-height:1.4">
      30 derniers jours, hors robots<?php if ($errors404['todo_internal'] > 0): ?> · <strong style="color:var(--color-danger)"><?= (int) $errors404['todo_internal'] ?> lien<?= $errors404['todo_internal'] > 1 ? 's' : '' ?> cassé<?= $errors404['todo_internal'] > 1 ? 's' : '' ?> sur le site</strong><?php endif; ?><?php if ($errors404['noise'] > 0): ?><br><?= (int) $errors404['noise'] ?> requêtes de robots ignorées<?php endif; ?>
    </div>
  </a>
</div>

<div class="card">
  <div class="card-title">Accès rapides</div>
  <div class="d-flex gap-sm" style="flex-wrap:wrap">
    <a href="/admin/pages/new" class="btn btn-secondary">+ Nouvelle page</a>
    <a href="/admin/posts/new" class="btn btn-secondary">+ Nouvel article</a>
    <a href="/admin/projects/new" class="btn btn-secondary">+ Nouveau projet</a>
    <a href="/admin/media" class="btn btn-secondary">Médiathèque</a>
    <a href="/admin/settings" class="btn btn-secondary">Réglages</a>
    <a href="/admin/error-logs" class="btn btn-secondary">Erreurs 404</a>
  </div>
</div>
