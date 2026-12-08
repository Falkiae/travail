<h2>Mot de passe oublié</h2>
<?php if (!empty($sent)): ?>
<p>Si un compte existe pour cette adresse, un e-mail vient d'être envoyé avec un lien pour choisir un nouveau mot de passe. Le lien est valable 30 minutes.</p>
<p style="font-size:.9rem;opacity:.75">Pensez à regarder dans les courriers indésirables.</p>
<?php else: ?>
<p>Indiquez l'adresse e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>
<form method="POST" action="/admin/forgot">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
    <p><label>Email<br><input type="email" name="email" required autofocus></label></p>
    <button type="submit">Envoyer le lien</button>
</form>
<?php endif; ?>
<p style="margin-top:1rem"><a href="/admin/login">&larr; Retour à la connexion</a></p>
