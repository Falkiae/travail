<?php $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div class="page-header"><h1>Mon compte</h1></div>

<form method="POST" action="/admin/account" class="card" style="max-width:620px" autocomplete="off">
  <input type="hidden" name="csrf_token" value="<?= $h($csrf_token) ?>">
  <div class="form-group">
    <label for="acc-email">E-mail de connexion</label>
    <input type="email" id="acc-email" name="email" value="<?= $h($email) ?>" required autocomplete="username">
  </div>
  <hr style="margin:1.25rem 0;border:none;border-top:1px solid var(--color-border)">
  <p class="help-text" style="margin-top:0">Laissez les deux champs vides pour garder votre mot de passe actuel.</p>
  <div class="form-group">
    <label for="acc-new">Nouveau mot de passe <small style="font-weight:400;opacity:.6">(8 caractères minimum)</small></label>
    <input type="password" id="acc-new" name="new_password" minlength="8" autocomplete="new-password">
    <div class="pw-meter" aria-hidden="true"><span></span></div>
    <small class="pw-label"></small>
  </div>
  <div class="form-group">
    <label for="acc-conf">Confirmer le nouveau mot de passe</label>
    <input type="password" id="acc-conf" name="confirm_password" minlength="8" autocomplete="new-password">
  </div>
  <hr style="margin:1.25rem 0;border:none;border-top:1px solid var(--color-border)">
  <div class="form-group">
    <label for="acc-cur">Mot de passe actuel <small style="font-weight:400;opacity:.6">(obligatoire pour enregistrer)</small></label>
    <input type="password" id="acc-cur" name="current_password" required autocomplete="current-password">
  </div>
  <button type="submit" class="btn btn-primary">Enregistrer</button>
  <p class="help-text" style="margin:.9rem 0 0">Après un changement de mot de passe, toutes vos autres sessions ouvertes (autre ordinateur, téléphone) sont déconnectées.</p>
</form>

<style>
.pw-meter { height: 6px; border-radius: 3px; background: rgba(0,0,0,.08); margin-top: .45rem; overflow: hidden; }
.pw-meter span { display: block; height: 100%; width: 0; transition: width .2s, background .2s; }
.pw-label { display: block; margin-top: .25rem; color: var(--color-muted); }
</style>
<script>
(function () {
  var i = document.getElementById('acc-new'), c = document.getElementById('acc-conf'), bar = document.querySelector('.pw-meter span'), lab = document.querySelector('.pw-label');
  function score(p) { var s = 0; if (p.length >= 8) s++; if (p.length >= 12) s++; if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++; if (/\d/.test(p)) s++; if (/[^A-Za-z0-9]/.test(p)) s++; return s; }
  i.addEventListener('input', function () {
    var p = i.value, s = score(p), t = ['', 'Faible', 'Moyen', 'Correct', 'Solide', 'Très solide'], col = ['#B3453E', '#B3453E', '#B0821F', '#B0821F', '#3E7C4F', '#3E7C4F'];
    bar.style.width = p ? Math.max(10, s * 20) + '%' : '0'; bar.style.background = col[s];
    lab.textContent = !p ? '' : (p.length < 8 ? 'Trop court (8 caractères minimum)' : t[s]);
  });
  c.addEventListener('input', function () { c.setCustomValidity(c.value && c.value !== i.value ? 'Les deux mots de passe ne correspondent pas.' : ''); });
})();
</script>
