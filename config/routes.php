<?php
return [
    'GET /'                           => ['FrontController', 'home'],
    'GET /robots.txt'                 => ['SeoController', 'robots'],
    'GET /sitemap.xml'                => ['SeoController', 'sitemap'],
    'GET /wp-sitemap.xml'             => ['SeoController', 'oldSitemap'],
    'GET /sitemap_index.xml'          => ['SeoController', 'oldSitemap'],
    'GET /blog'                       => ['FrontController', 'blogList'],
    'GET /blog/{slug}'                => ['FrontController', 'blogPost'],
    'GET /portfolio'                  => ['FrontController', 'portfolioList'],
    'GET /portfolio/{slug}'           => ['FrontController', 'portfolioItem'],

    'GET /admin'                      => ['AdminController', 'dashboard'],
    'GET /admin/login'                => ['AdminController', 'loginForm'],
    'POST /admin/login'               => ['AdminController', 'loginPost'],
    'GET /admin/logout'               => ['AdminController', 'logout'],
    'GET /admin/account'              => ['AccountController', 'index'],
    'POST /admin/account'             => ['AccountController', 'update'],
    'GET /admin/forgot'               => ['AccountController', 'forgotForm'],
    'POST /admin/forgot'              => ['AccountController', 'forgotPost'],
    'GET /admin/reset'                => ['AccountController', 'resetForm'],
    'POST /admin/reset'               => ['AccountController', 'resetPost'],

    'POST /admin/pages/seed'           => ['PageController', 'seed'],
    'GET /admin/pages'                => ['PageController', 'index'],
    'GET /admin/pages/new'            => ['PageController', 'create'],
    'POST /admin/pages/new'           => ['PageController', 'store'],
    'GET /admin/pages/{id}/edit'      => ['PageController', 'edit'],
    'POST /admin/pages/{id}/edit'     => ['PageController', 'update'],
    'POST /admin/pages/{id}/duplicate' => ['PageController', 'duplicate'],
    'POST /admin/pages/{id}/delete'   => ['PageController', 'delete'],
    'POST /admin/pages/{id}/status'   => ['PageController', 'status'],
    'POST /admin/pages/preview'       => ['PageController', 'preview'],

    'GET /admin/posts'                => ['PostController', 'index'],
    'GET /admin/posts/new'            => ['PostController', 'create'],
    'POST /admin/posts/new'           => ['PostController', 'store'],
    'GET /admin/posts/{id}/edit'      => ['PostController', 'edit'],
    'POST /admin/posts/{id}/edit'     => ['PostController', 'update'],
    'POST /admin/posts/{id}/delete'   => ['PostController', 'delete'],
    'POST /admin/posts/{id}/status'   => ['PostController', 'status'],

    'GET /admin/categories'           => ['CategoryController', 'index'],
    'POST /admin/categories'          => ['CategoryController', 'store'],
    'POST /admin/categories/{id}/delete' => ['CategoryController', 'delete'],

    'GET /admin/projects'             => ['ProjectController', 'index'],
    'GET /admin/projects/new'         => ['ProjectController', 'create'],
    'POST /admin/projects/new'        => ['ProjectController', 'store'],
    'GET /admin/projects/{id}/edit'   => ['ProjectController', 'edit'],
    'POST /admin/projects/{id}/edit'  => ['ProjectController', 'update'],
    'POST /admin/projects/{id}/delete'=> ['ProjectController', 'delete'],
    'POST /admin/projects/{id}/status'=> ['ProjectController', 'status'],

    'POST /contact/send'                        => ['ContactController', 'send'],
    'POST /api/consentement'                    => ['ConsentController', 'store'],

    'GET /api/tapis/demandes'                   => ['ApiController', 'rugRequests'],
    'POST /api/tapis/demandes/ack'              => ['ApiController', 'rugAck'],

    'GET /uploads/{file}'                       => ['MediaController', 'serveFile'],

    'GET /admin/media'                          => ['MediaController', 'index'],
    'POST /admin/media/upload'                  => ['MediaController', 'upload'],
    'POST /admin/media/alt'                     => ['MediaController', 'updateAlt'],
    'POST /admin/media/meta'                    => ['MediaController', 'updateMeta'],
    'POST /admin/media/delete'                  => ['MediaController', 'deleteMedia'],
    'POST /admin/media/reprocess'               => ['MediaController', 'reprocessAll'],
    'GET /admin/media/json'                     => ['MediaController', 'jsonList'],
    'GET /admin/media/usage'                    => ['MediaController', 'usage'],

    'GET /admin/menus'                          => ['MenuController', 'index'],
    'GET /admin/menus/new'                      => ['MenuController', 'create'],
    'POST /admin/menus/new'                     => ['MenuController', 'store'],
    'GET /admin/menus/{id}/edit'                => ['MenuController', 'edit'],
    'POST /admin/menus/{id}/edit'               => ['MenuController', 'update'],
    'POST /admin/menus/{id}/delete'             => ['MenuController', 'deleteMenu'],

    'GET /admin/blocks'                         => ['BlockController', 'index'],
    'GET /admin/blocks/{type}/edit'             => ['BlockController', 'edit'],
    'POST /admin/blocks/{type}/edit'            => ['BlockController', 'update'],
    'POST /admin/blocks/{type}/restore'         => ['BlockController', 'restore'],

    'GET /admin/block-presets/json'             => ['BlockPresetController', 'listJson'],
    'POST /admin/block-presets'                 => ['BlockPresetController', 'save'],
    'POST /admin/block-presets/{id}/delete'     => ['BlockPresetController', 'delete'],

    'GET /admin/messages'                       => ['ContactMessageController', 'index'],
    'POST /admin/messages/{id}/status'          => ['ContactMessageController', 'status'],
    'POST /admin/messages/{id}/delete'          => ['ContactMessageController', 'delete'],
    'POST /admin/messages/retry'                => ['ContactMessageController', 'retry'],

    'GET /admin/settings'                       => ['SettingsController', 'index'],
    'POST /admin/settings'                      => ['SettingsController', 'update'],
    'POST /admin/settings/app-token'            => ['SettingsController', 'appToken'],
    'POST /admin/settings/clear-cache'          => ['SettingsController', 'clearCache'],
    'POST /admin/settings/test-google-reviews'  => ['SettingsController', 'testGoogleReviews'],
    'POST /admin/settings/test-booking'         => ['SettingsController', 'testBooking'],

    'GET /admin/car-advisor'                    => ['CarAdvisorController', 'index'],
    'POST /admin/car-advisor'                   => ['CarAdvisorController', 'update'],

    'GET /admin/rug'                            => ['RugController', 'index'],
    'POST /admin/rug'                           => ['RugController', 'update'],
    'POST /admin/rug/mail-preview'              => ['RugController', 'mailPreview'],
    'POST /admin/rug/mail-test'                 => ['RugController', 'mailTest'],
    'GET /tapis/prix'                           => ['RugController', 'quote'],

    'GET /admin/redirections'                   => ['RedirectionController', 'index'],
    'POST /admin/redirections'                  => ['RedirectionController', 'store'],
    'POST /admin/redirections/{id}/delete'      => ['RedirectionController', 'deleteRedirection'],

    'GET /admin/error-logs'                     => ['ErrorLogController', 'index'],
    'POST /admin/error-logs/clear'              => ['ErrorLogController', 'clear'],

    // Doit être en dernier (catch-all pour les slugs de pages)
    'GET /{slug}'                     => ['FrontController', 'page'],
];
