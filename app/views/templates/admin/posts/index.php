<?php
$__cats = array();
try {
    foreach (\App\Core\Database::getInstance()->query("SELECT id, name FROM kn_categories")->fetchAll(\PDO::FETCH_ASSOC) as $__c) $__cats[(int) $__c['id']] = $__c['name'];
} catch (\Throwable $e) {}
$L = array(
    'kind' => 'posts', 'rows' => $posts, 'csrf' => $csrf_token,
    'title' => 'Articles de blog', 'sub' => 'Conseils et actualités publiés dans keepnew.be/blog.',
    'new_label' => 'Nouvel article', 'singular' => 'article', 'search_label' => 'un article',
    'url' => function ($r) { return '/blog/' . $r['slug']; },
    'col' => array('Catégorie', function ($r) use ($__cats) { return !empty($r['category_id']) && isset($__cats[(int) $r['category_id']]) ? htmlspecialchars($__cats[(int) $r['category_id']]) : '<span class="mut">—</span>'; }),
    'duplicate' => false,
    'extra_actions' => '<a href="/' . ADMIN_PATH . '/categories" class="btn btn-secondary">Catégories</a>',
    'empty_html' => '<p class="mut" style="margin:0">Aucun article pour l\'instant.</p>',
);
require __DIR__ . '/../_parts/content_list.php';
