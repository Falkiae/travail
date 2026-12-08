<h2>Nouveau mot de passe</h2>
<?php if (empty($valid)): ?>
<p>Ce lien n'est plus valable : il a expiré (30 minutes) ou a déjà été utilisé.</p>
<p><a href="/admin/forgot">Demander un nouveau lien</a></p>
<?php else: ?>
<?php if (!empty($error)): ?><p style="color:red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="POST" action="/admin/reset">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
    <input type="hidden" name="t" value="<?= htmlspecialchars($token) ?>">
    <p><label>Nouveau mot de passe (8 caractères minimum)<br><input type="password" name="new_password" minlength="8" required autofocus autocomplete="new-password"></label></p>
    <p><label>Confirmer<br><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></label></p>
    <button type="submit">Enregistrer</button>
</form>
<?php endif; ?>
<p style="margin-top:1rem"><a href="/admin/login">&larr; Retour à la connexion</a></p>
