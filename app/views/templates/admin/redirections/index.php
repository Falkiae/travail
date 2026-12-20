<?php $__on = 'redir'; $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div class="page-header">
  <div>
    <h1>Liens cassés</h1>
    <p class="page-sub">Les redirections envoient une ancienne adresse vers la bonne page. Elles sont permanentes (301) : Google transfère le référencement.</p>
  </div>
</div>

<?php require __DIR__ . '/../_parts/links_tabs.php'; ?>

<div class="card" id="new">
  <div class="card-title">Nouvelle redirection</div>
  <form method="POST" action="/admin/redirections" class="lk-newform">
    <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
    <div class="form-group">
      <label for="from_url">Ancienne adresse</label>
      <input type="text" id="from_url" name="from_url" value="<?= $h($fromPrefill) ?>" placeholder="/ancienne-page" required>
    </div>
    <span class="lk-arrow" aria-hidden="true">→</span>
    <div class="form-group">
      <label for="to_url">Envoyer vers</label>
      <input type="text" id="to_url" name="to_url" placeholder="/nouvelle-page" required>
    </div>
    <button type="submit" class="btn">Créer la redirection</button>
  </form>
</div>

<?php if (empty($redirections)): ?>
  <div class="card lk-empty">Aucune redirection pour le moment.</div>
<?php else: ?>
<div class="card lk-card">
  <div class="lk-head lk-head--r"><span>Ancienne adresse</span><span>Envoie vers</span><span>Créée le</span><span></span></div>
  <?php foreach ($redirections as $r): ?>
  <div class="lk-row lk-row--r">
    <div class="lk-url"><code><?= $h($r['from_url']) ?></code></div>
    <div class="lk-to"><span class="lk-lab">Envoie vers</span><code><?= $h($r['to_url']) ?></code></div>
    <div class="lk-d"><span class="lk-lab">Créée le</span><?= $h(date('d/m/Y', strtotime($r['created_at']))) ?></div>
    <div class="lk-act">
      <form method="POST" action="/admin/redirections/<?= (int) $r['id'] ?>/delete" class="confirm-delete">
        <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">Supprimer</button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
