<div class="page-header">
  <h1>Messages restés sur le site</h1>
</div>
<?php $__p = isset($push) ? $push : array('pending' => 0, 'failed' => 0); ?>
<div class="card" style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap">
  <p style="margin:0;flex:1;min-width:260px;color:var(--color-muted)">Les messages du formulaire de contact arrivent dans l'app booking, rubrique <strong>Demandes</strong>. Ici ne restent que ceux que la plateforme n'a pas encore reçus (le site les renvoie tout seul, toutes les 10 minutes environ) et les anciens messages. Chacun a aussi été envoyé par e-mail.</p>
  <?php if ($__p['pending'] + $__p['failed'] > 0): ?>
  <form method="POST" action="/admin/messages/retry" style="margin:0">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
    <button type="submit" class="btn">Réessayer maintenant</button>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <?php if (empty($messages)): ?>
    <p class="text-muted">Aucun message ici : tout est arrivé dans l'app booking.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Reçu le</th><th>De</th><th>Sujet et message</th><th>Statut</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr<?= $m['status'] === 'new' ? ' style="background:#fffaf0"' : '' ?>>
          <td style="white-space:nowrap"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['created_at']))) ?></td>
          <td>
            <strong><?= htmlspecialchars($m['name']) ?></strong><br>
            <a href="mailto:<?= htmlspecialchars($m['email']) ?>"><?= htmlspecialchars($m['email']) ?></a>
            <?php if (!empty($m['phone'])): ?><br><a href="tel:<?= htmlspecialchars(preg_replace('/[^+0-9]/', '', $m['phone'])) ?>"><?= htmlspecialchars($m['phone']) ?></a><?php endif; ?>
          </td>
          <td style="max-width:420px">
            <strong><?= htmlspecialchars((string) $m['subject']) ?></strong>
            <div style="white-space:pre-wrap;margin-top:.25rem"><?= htmlspecialchars($m['message']) ?></div>
            <?php if (!empty($m['page_url'])): ?><small class="text-muted">Depuis : <?= htmlspecialchars($m['page_url']) ?></small><?php endif; ?>
          </td>
          <td>
            <?php if ($m['push_status'] === 'pending'): ?>
              <span class="badge badge-draft">En attente d'envoi</span><br><small class="text-muted"><?= (int) $m['push_tries'] ?> essai(s)<?php if (!empty($m['push_error'])): ?> · <?= htmlspecialchars($m['push_error']) ?><?php endif; ?></small>
            <?php elseif ($m['push_status'] === 'failed'): ?>
              <span class="badge badge-draft" style="background:#fbe9e7;color:#b3453e">Refusé par la plateforme</span><br><small style="color:#b3453e"><?= htmlspecialchars((string) $m['push_error']) ?></small>
            <?php elseif ($m['push_status'] === 'sent'): ?>
              <span class="badge badge-published">Dans l'app booking</span><?php if (!empty($m['pushed_at'])): ?><br><small class="text-muted">le <?= htmlspecialchars(date('d/m H:i', strtotime($m['pushed_at']))) ?></small><?php endif; ?>
            <?php else: ?>
            <span class="badge badge-<?= $m['status'] === 'new' ? 'draft' : 'published' ?>"><?= $m['status'] === 'new' ? 'Nouveau' : 'Traité' ?></span>
            <?php endif; ?>
            <?php if (isset($synced) && array_key_exists((int) $m['id'], $synced)): ?><br><small style="color:<?= $synced[(int) $m['id']] ? '#16794f' : '#8a6d1d' ?>"><?= $synced[(int) $m['id']] ? '✓ Transmis à l\'app' : '⏳ En attente de l\'app' ?></small><?php endif; ?>
            <?php if (!(int) $m['mail_sent']): ?><br><small style="color:#b3453e" title="La notification par e-mail n'a pas pu être envoyée : le message est conservé ici.">e-mail non envoyé</small><?php endif; ?>
          </td>
          <td>
            <div class="d-flex gap-sm">
              <form method="POST" action="/admin/messages/<?= (int) $m['id'] ?>/status">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="status" value="<?= $m['status'] === 'new' ? 'done' : 'new' ?>">
                <button type="submit" class="btn btn-secondary btn-sm"><?= $m['status'] === 'new' ? 'Marquer traité' : 'Rouvrir' ?></button>
              </form>
              <form method="POST" action="/admin/messages/<?= (int) $m['id'] ?>/delete" class="confirm-delete">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
