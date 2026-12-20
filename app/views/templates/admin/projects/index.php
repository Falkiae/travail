<?php
$L = array(
    'kind' => 'projects', 'rows' => $projects, 'csrf' => $csrf_token,
    'title' => 'Réalisations', 'sub' => 'Les chantiers montrés dans keepnew.be/portfolio.',
    'new_label' => 'Nouvelle réalisation', 'singular' => 'réalisation', 'search_label' => 'une réalisation',
    'url' => function ($r) { return '/portfolio/' . $r['slug']; },
    'col' => array('Mots-clés', function ($r) { return trim((string) $r['tags']) !== '' ? htmlspecialchars((string) $r['tags']) : '<span class="mut">—</span>'; }),
    'duplicate' => false,
    'empty_html' => '<p class="mut" style="margin:0">Aucune réalisation pour l\'instant.</p>',
);
require __DIR__ . '/../_parts/content_list.php';
