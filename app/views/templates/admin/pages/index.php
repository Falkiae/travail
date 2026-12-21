<?php
$__tpl = array('home' => "Page d'accueil", 'page' => 'Page standard', 'blog-list' => 'Liste du blog', 'portfolio' => 'Réalisations', 'reservation' => 'Réservation plein écran');
$L = array(
    'kind' => 'pages', 'rows' => $pages, 'csrf' => $csrf_token,
    'title' => 'Pages', 'sub' => 'Toutes les pages de keepnew.be. Cliquez sur une page pour la modifier.',
    'new_label' => 'Nouvelle page', 'singular' => 'page',
    'url' => function ($r) { return $r['slug'] === 'home' ? '/' : '/' . $r['slug']; },
    'col' => array('Modèle', function ($r) use ($__tpl) { return htmlspecialchars($__tpl[$r['template']] ?? $r['template']); }),
    'duplicate' => true,
    'empty_html' => '<p class="mut" style="margin:0 0 12px">Aucune page pour l\'instant.</p><form method="POST" action="/' . ADMIN_PATH . '/pages/seed"><input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrf_token) . '"><button type="submit" class="btn">Créer les pages par défaut</button></form>',
);
require __DIR__ . '/../_parts/content_list.php';
?>
<p class="mut" style="font-size:14px;margin:4px 0 0">Une page supprimée l'est définitivement. Pour la retirer du site sans la perdre, repassez-la en brouillon.</p>
