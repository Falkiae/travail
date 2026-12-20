<?php
$h         = isset($stats['home']) && is_array($stats['home']) ? $stats['home'] : array();
$errors404 = isset($stats['errors404']) && is_array($stats['errors404']) ? $stats['errors404'] : array('todo' => 0, 'todo_internal' => 0, 'noise' => 0, 'total' => 0);
$push      = isset($stats['push']) ? $stats['push'] : array('pending' => 0, 'failed' => 0, 'oldest' => null);
$waiting   = (int) $push['pending'] + (int) $push['failed'];
$base      = '/' . ADMIN_PATH;
$e         = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$plural    = function ($n, $one, $many) { return $n > 1 ? $many : $one; };

$when = function ($dt) {
    $t = strtotime((string) $dt);
    if (!$t) return '';
    $d = date('Y-m-d', $t);
    if ($d === date('Y-m-d')) return "aujourd'hui à " . date('H:i', $t);
    if ($d === date('Y-m-d', strtotime('-1 day'))) return 'hier à ' . date('H:i', $t);
    return 'le ' . date(date('Y', $t) === date('Y') ? 'd/m' : 'd/m/Y', $t);
};
$kinds = array(
    'page'    => array('Page', 'modifiée', '/pages/'),
    'post'    => array('Article', 'modifié', '/posts/'),
    'project' => array('Réalisation', 'modifiée', '/projects/'),
);
$nm = (int) ($h['no_meta'] ?? 0);
$na = (int) ($h['no_alt'] ?? 0);
$n404 = (int) $errors404['todo'];

// Ce qui mérite un coup d'œil
$todo = ($n404 > 0) + ($waiting > 0) + ($nm > 0) + ($na > 0) + (!empty($h['maintenance']) || !empty($h['noindex'])) + !empty($stats['sofa_pages']) + empty($h['booking']);
?>

<header class="page-header" style="justify-content:space-between">
  <div>
    <h1>Bonjour<?= !empty($h['name']) ? ' ' . $e($h['name']) : '' ?></h1>
    <p class="page-sub">
      <?= !empty($h['maintenance']) ? 'Le site est en maintenance : les visiteurs voient le message d\'attente.' : 'Le site est en ligne.' ?>
      <?= $todo === 0 ? 'Rien ne demande votre attention.' : ($todo === 1 ? 'Une chose mérite un coup d\'œil.' : $todo . ' choses méritent un coup d\'œil.') ?>
    </p>
  </div>
  <div class="page-header__actions">
    <a href="/" target="_blank" rel="noopener" class="btn btn-secondary">Voir le site</a>
    <a href="<?= $base ?>/pages/new" class="btn">Nouvelle page</a>
  </div>
</header>

<?php if ($waiting > 0): ?>
<a href="<?= $base ?>/messages" class="kn-notice kn-notice--err">
  <strong><?= $waiting ?> <?= $plural($waiting, 'message du formulaire pas encore arrivé', 'messages du formulaire pas encore arrivés') ?> dans l'app booking</strong>
  <span><?php if ($push['pending'] > 0): ?>La plateforme ne répond pas<?= $push['oldest'] ? ' depuis le ' . $e(date('d/m à H:i', strtotime($push['oldest']))) : '' ?> : le site réessaie tout seul. <?php endif; ?><?php if ($push['failed'] > 0): ?><?= (int) $push['failed'] ?> refusé(s) par la plateforme. <?php endif; ?>Ils ont aussi été envoyés par e-mail. Voir et réessayer →</span>
</a>
<?php endif; ?>

<?php if (!empty($stats['old_messages'])): ?>
<a href="<?= $base ?>/messages" class="kn-notice kn-notice--warn">
  <strong><?= (int) $stats['old_messages'] ?> <?= $plural((int) $stats['old_messages'], 'ancien message du site non traité', 'anciens messages du site non traités') ?></strong>
  <span>Reçus avant la liaison avec l'app booking. Les voir →</span>
</a>
<?php endif; ?>

<?php if (!empty($stats['sofa_pages'])): ?>
<div class="kn-notice kn-notice--warn">
  <strong>Simulateur canapé retiré de l'admin</strong>
  <p style="margin:.25rem 0 .5rem">Ces pages contiennent encore le bloc : il s'affiche toujours sur le site. Ouvrez la page pour le remplacer ou le supprimer.</p>
  <ul style="margin:0;padding-left:1.1rem">
    <?php foreach ($stats['sofa_pages'] as $sp): ?>
    <li><a href="<?= $base ?>/pages/<?= (int) $sp['id'] ?>/edit"><?= $e($sp['title']) ?></a> <span class="mut">/<?= $e($sp['slug']) ?><?= $sp['status'] !== 'published' ? ' · brouillon' : '' ?></span></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<section class="home-top" aria-label="À traiter">
  <a href="<?= $base ?>/error-logs" class="card card--link<?= $n404 > 0 ? ' card--alert' : '' ?>">
    <span class="kn-h2" style="margin:0">Liens cassés</span>
    <span class="home-num"><?= $n404 ?></span>
    <span class="mut" style="font-size:14px">
      <?= $n404 === 0 ? 'aucune adresse introuvable visitée' : $plural($n404, 'adresse introuvable visitée', 'adresses introuvables visitées') ?> ces 30 jours (robots exclus)<?php if ((int) $errors404['todo_internal'] > 0): ?>, dont <strong style="color:var(--color-danger)"><?= (int) $errors404['todo_internal'] ?> depuis un lien du site</strong><?php endif; ?>
    </span>
    <span class="home-cta"><?= $n404 > 0 ? 'Rediriger en un clic →' : 'Voir les redirections →' ?></span>
  </a>
  <a href="<?= $base ?>/pages?statut=brouillon" class="card card--link">
    <span class="kn-h2" style="margin:0">Brouillons</span>
    <span class="home-num"><?= (int) ($h['drafts'] ?? 0) ?></span>
    <span class="mut" style="font-size:14px"><?= $plural((int) ($h['drafts'] ?? 0), 'page pas encore en ligne', 'pages pas encore en ligne') ?></span>
    <span class="home-cta">Voir les brouillons →</span>
  </a>
  <div class="card card--link" style="cursor:default">
    <span class="kn-h2" style="margin:0">Plateforme de réservation</span>
    <?php if (empty($h['booking'])): ?>
      <span class="home-status"><span class="dot dot--err" aria-hidden="true"></span>Liaison non configurée</span>
      <span class="mut" style="font-size:14px">Les formulaires ne peuvent pas envoyer les demandes à l'app booking.</span>
      <a href="<?= $base ?>/settings#booking" class="home-cta">Configurer la liaison →</a>
    <?php elseif ($waiting > 0): ?>
      <span class="home-status"><span class="dot dot--warn" aria-hidden="true"></span>Envois en attente</span>
      <span class="mut" style="font-size:14px"><?= $waiting ?> <?= $plural($waiting, 'message pas encore arrivé', 'messages pas encore arrivés') ?>. Le site réessaie tout seul.</span>
      <a href="<?= $base ?>/messages" class="home-cta">Voir et réessayer →</a>
    <?php else: ?>
      <span class="home-status"><span class="dot" aria-hidden="true"></span>Liaison active</span>
      <span class="mut" style="font-size:14px">Messages, devis, tapis et terrasses arrivent dans l'app booking.</span>
      <?php if (!empty($h['booking_admin'])): ?><a href="<?= $e($h['booking_admin']) ?>/admin/demandes" target="_blank" rel="noopener" class="home-cta">Ouvrir les demandes →</a><?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<div class="home-cols">
  <section class="card" aria-labelledby="recent">
    <div class="card-head">
      <h2 id="recent" class="kn-h2">Reprendre où vous en étiez</h2>
      <a href="<?= $base ?>/pages" style="font-size:14px">Toutes les pages</a>
    </div>
    <div class="kn-rows">
      <?php if (empty($h['recent'])): ?>
        <p class="mut" style="margin:8px 0 0">Rien de modifié pour l'instant.</p>
      <?php endif; ?>
      <?php foreach ($h['recent'] ?? array() as $r):
        $k = $kinds[$r['kind']] ?? $kinds['page'];
        $url = $base . $k[2] . (int) $r['id'] . '/edit';
        $on = $r['status'] === 'published'; ?>
      <div class="kn-row">
        <span class="kn-row__main">
          <a href="<?= $url ?>" class="cell-title"><?= $e($r['title'] !== '' ? $r['title'] : 'Sans titre') ?></a>
          <span class="cell-sub"><?= $k[0] ?> · <?= $k[1] ?> <?= $e($when($r['updated_at'])) ?></span>
        </span>
        <span class="pill <?= $on ? 'pill--ok' : 'pill--draft' ?>"><?= $on ? 'En ligne' : 'Brouillon' ?></span>
        <a href="<?= $url ?>" class="btn btn-secondary btn-sm">Modifier</a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="home-side">
    <section class="card" aria-labelledby="sante">
      <h2 id="sante" class="kn-h2">Santé du site</h2>
      <div class="kn-rows">
        <?php if (!empty($h['maintenance'])): ?>
        <div class="kn-row"><span class="dot dot--err" aria-hidden="true"></span><span class="kn-row__main">Mode maintenance activé</span><a href="<?= $base ?>/settings" style="font-size:14px">Désactiver</a></div>
        <?php endif; ?>
        <?php if (!empty($h['noindex'])): ?>
        <div class="kn-row"><span class="dot dot--err" aria-hidden="true"></span><span class="kn-row__main">Le site demande à Google de ne pas l'indexer</span><a href="<?= $base ?>/settings" style="font-size:14px">Corriger</a></div>
        <?php endif; ?>
        <?php if (empty($h['maintenance']) && empty($h['noindex'])): ?>
        <div class="kn-row"><span class="dot" aria-hidden="true"></span><span class="kn-row__main">Visible sur Google, pas de maintenance</span></div>
        <?php endif; ?>
        <div class="kn-row"><span class="dot<?= $nm ? ' dot--warn' : '' ?>" aria-hidden="true"></span><span class="kn-row__main"><?= $nm ? $nm . ' ' . $plural($nm, 'page en ligne sans description Google', 'pages en ligne sans description Google') : 'Toutes les pages ont une description Google' ?></span><?php if ($nm): ?><a href="<?= $base ?>/pages?sans=description" style="font-size:14px">Compléter</a><?php endif; ?></div>
        <div class="kn-row"><span class="dot<?= $na ? ' dot--warn' : '' ?>" aria-hidden="true"></span><span class="kn-row__main"><?= $na ? $na . ' ' . $plural($na, 'image sans texte alternatif', 'images sans texte alternatif') : 'Toutes les images ont un texte alternatif' ?></span><?php if ($na): ?><a href="<?= $base ?>/media?sans=alt" style="font-size:14px">Compléter</a><?php endif; ?></div>
        <div class="kn-row"><span class="dot<?= $waiting ? ' dot--warn' : (empty($h['booking']) ? ' dot--err' : '') ?>" aria-hidden="true"></span><span class="kn-row__main"><?= empty($h['booking']) ? 'Formulaires : liaison avec la plateforme à configurer' : ($waiting ? 'Formulaires : des messages attendent d\'être envoyés' : 'Formulaires : tout est bien arrivé sur la plateforme') ?></span></div>
      </div>
    </section>

    <section class="card" aria-labelledby="raccourcis">
      <h2 id="raccourcis" class="kn-h2">Raccourcis</h2>
      <div class="home-shortcuts">
        <a href="<?= $base ?>/posts/new" class="btn btn-secondary">Nouvel article</a>
        <a href="<?= $base ?>/media" class="btn btn-secondary">Ajouter des photos</a>
        <a href="<?= $base ?>/menus" class="btn btn-secondary">Modifier le menu</a>
        <a href="<?= $base ?>/settings" class="btn btn-secondary">Coordonnées</a>
      </div>
    </section>
  </div>
</div>

<?php $logins = isset($stats['logins']) && is_array($stats['logins']) ? $stats['logins'] : array(); ?>
<div class="card" style="margin-top:20px">
  <details class="kn-more">
    <summary>Sécurité et outils</summary>
    <?php if ($logins): ?>
    <h3 class="kn-h2" style="margin-top:16px">Dernières connexions à l'admin</h3>
    <p class="mut" style="font-size:14px;margin:-4px 0 8px">Après 5 échecs en 15 minutes (même adresse IP ou même e-mail), la connexion est bloquée 15 minutes. Une longue série d'échecs indique un robot.</p>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Résultat</th><th>E-mail saisi</th><th>Adresse IP</th></tr></thead>
      <tbody>
      <?php foreach ($logins as $l): ?>
        <tr>
          <td style="white-space:nowrap"><?= $e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td>
          <td><?= (int) $l['success'] ? '<span class="pill pill--ok">Réussie</span>' : '<span class="pill pill--err">Échec</span>' ?></td>
          <td><?= $e($l['email']) ?></td>
          <td><code><?= $e($l['ip']) ?></code></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
    <h3 class="kn-h2" style="margin-top:20px">Pages par défaut</h3>
    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <p class="mut" style="margin:0;font-size:14px;flex:1 1 300px">Recrée ou remet à leur contenu d'origine les pages Accueil, Blog, Réalisations et la page service Canapé.</p>
      <form method="POST" action="<?= $base ?>/pages/seed" style="margin:0">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
        <button type="submit" class="btn btn-secondary" onclick="return confirm('Remettre ces pages à leur contenu d\'origine ?')">Remettre les pages par défaut</button>
      </form>
    </div>
  </details>
</div>
