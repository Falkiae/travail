<?php
declare(strict_types=1);

define('ROOT_PATH', __DIR__);
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Configuration propre au serveur (identifiants, environnement) : config/config.local.php,
// non versionné, lu en premier. config.php ne fournit que des valeurs par défaut.
if (is_file(CONFIG_PATH . '/config.local.php')) {
    require_once CONFIG_PATH . '/config.local.php';
}
// Les erreurs PHP ne sont jamais affichées aux visiteurs : elles vont dans storage/logs/php-errors.log.
// Pour les voir à l'écran en développement : define('SHOW_ERRORS', true); dans config.local.php.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (is_dir(__DIR__ . '/storage') && (is_dir(__DIR__ . '/storage/logs') || @mkdir(__DIR__ . '/storage/logs', 0750, true))) {
    ini_set('error_log', __DIR__ . '/storage/logs/php-errors.log');
}
// Les constantes déjà définies par config.local.php sont conservées (avertissements de redéfinition ignorés).
@require_once CONFIG_PATH . '/config.php';
if (defined('SHOW_ERRORS') && SHOW_ERRORS === true) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

spl_autoload_register(function (string $class): void {
    $appPath = ROOT_PATH . '/app';
    $map = [
        'App\\Core\\'        => $appPath . '/core/',
        'App\\Controllers\\' => $appPath . '/controllers/',
        'App\\Models\\'      => $appPath . '/models/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $file = $dir . substr($class, strlen($prefix)) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

use App\Core\Router;

$router = new Router();
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
