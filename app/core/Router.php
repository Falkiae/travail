<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private $routes = [];

    public function __construct()
    {
        $this->routes = require CONFIG_PATH . '/routes.php';
    }

    public function dispatch(string $method, string $uri): void
    {
        // Photos et vidéos : envoyées sans session ni base de données, pour rester en mémoire chez le visiteur
        if (($method === 'GET' || $method === 'HEAD')
            && preg_match('#^/uploads/([A-Za-z0-9_-][A-Za-z0-9._-]*)$#', (string) parse_url($uri, PHP_URL_PATH), $m)
            && is_file(UPLOAD_DIR . $m[1])) {
            \App\Controllers\MediaController::sendFile(UPLOAD_DIR . $m[1]);
            return;
        }

        Auth::start();

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 0'); // obsolète, désactivé comme recommandé ; la CSP prend le relais
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        header_remove('X-Powered-By');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        if ($https) {
            header('Strict-Transport-Security: max-age=31536000'); // 1 an, sans includeSubDomains ni preload (prudence)
        }
        // Politique de contenu en mode observation : ne bloque rien, signale dans la console du navigateur.
        header("Content-Security-Policy-Report-Only: default-src 'self'; "
            . "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://*.google-analytics.com https://connect.facebook.net https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://booking.keepnew.be; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
            . "font-src 'self' data: https://fonts.gstatic.com; "
            . "img-src 'self' data: blob: https:; media-src 'self' blob: https:; "
            . "connect-src 'self' https://booking.keepnew.be https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com; "
            . "frame-src https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.googletagmanager.com https://www.google.com https://*.zenbooker.com; "
            . "frame-ancestors 'none'; base-uri 'self'; form-action 'self' https:; object-src 'none'");

        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = rtrim($uri, '/');
        if ($uri === '') $uri = '/';

        $adminPrefix = '/' . ADMIN_PATH;

        if (strncmp($uri, $adminPrefix, strlen($adminPrefix)) === 0) {
            header('X-Robots-Tag: noindex, nofollow');
        }

        if (strncmp($uri, $adminPrefix, strlen($adminPrefix)) !== 0 && strncmp($uri, '/api/', 5) !== 0) {
            $this->checkMaintenanceMode();
            $this->checkRedirections($uri);
        }

        // Une seule adresse par page : https, sans « www », sans « / » final (l'API de l'application n'est pas concernée)
        if (($method === 'GET' || $method === 'HEAD') && strncmp($uri, '/api/', 5) !== 0) {
            $target = SiteAddress::redirectTarget($_SERVER);
            if ($target !== null) {
                header('Location: ' . $target, true, 301);
                return;
            }
        }

        // « HEAD » (contrôle de liens, surveillance) : même réponse que la page, le serveur n'envoie que l'en-tête
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        foreach ($this->routes as $route => $handler) {
            $parts       = explode(' ', $route, 2);
            $routeMethod = $parts[0];
            $routePath   = $parts[1];

            if ($routeMethod !== $method) {
                continue;
            }

            $params = $this->matchRoute($routePath, $uri);
            if ($params !== null) {
                $controllerName  = $handler[0];
                $action          = $handler[1];
                $controllerClass = 'App\\Controllers\\' . $controllerName;
                $controller      = new $controllerClass();
                call_user_func_array([$controller, $action], array_values($params));
                return;
            }
        }

        $this->handleNotFound($uri);
    }

    private function matchRoute(string $routePath, string $uri): ?array
    {
        $pattern = preg_replace('/\{([a-z_]+)\}/', '([^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $uri, $matches)) {
            return null;
        }

        preg_match_all('/\{([a-z_]+)\}/', $routePath, $paramNames);
        $params = [];
        foreach ($paramNames[1] as $i => $name) {
            $params[$name] = $matches[$i + 1];
        }
        return $params;
    }

    private function checkMaintenanceMode(): void
    {
        try {
            $pdo  = Database::getInstance();
            $stmt = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'maintenance_mode'");
            $stmt->execute();
            $row = $stmt->fetch();
            if ($row && $row['value'] === '1') {
                http_response_code(503);
                $stmt2 = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'maintenance_message'");
                $stmt2->execute();
                $row2 = $stmt2->fetch();
                $msg  = $row2 ? $row2['value'] : 'Site en maintenance.';
                echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Maintenance</title></head>'
                   . '<body style="font-family:sans-serif;text-align:center;padding:4rem">'
                   . '<h1>Maintenance</h1><p>' . htmlspecialchars($msg) . '</p></body></html>';
                exit;
            }
        } catch (\Exception $e) {
            // DB pas encore dispo, on laisse passer
        }
    }

    private function checkRedirections(string $uri): void
    {
        try {
            $pdo  = Database::getInstance();
            $stmt = $pdo->prepare('SELECT to_url FROM kn_redirections WHERE from_url = ? LIMIT 1');
            $stmt->execute([$uri]);
            $row = $stmt->fetch();
            if ($row) {
                header('Location: ' . self::withQuery((string) $row['to_url'], (string) ($_SERVER['REQUEST_URI'] ?? '')), true, 301);
                exit;
            }
        } catch (\Exception $e) {}
    }

    /** Reporte les paramètres de l'adresse demandée (gclid, utm_*, rwg_token…) sur la cible d'une redirection. */
    public static function withQuery(string $target, string $requestUri): string
    {
        $pos   = strpos($requestUri, '?');
        $query = $pos === false ? '' : (string) preg_replace('/[\x00-\x20\x7f]/', '', substr($requestUri, $pos + 1));
        if ($query === '') return $target;

        $parts = explode('#', $target, 2); // les paramètres se placent avant l'ancre
        $url   = $parts[0];
        $sep   = strpos($url, '?') === false ? '?' : (in_array(substr($url, -1), array('?', '&'), true) ? '' : '&');
        return $url . $sep . $query . (isset($parts[1]) ? '#' . $parts[1] : '');
    }

    private function handleNotFound(string $uri): void
    {
        NotFoundLog::log($uri);

        $controller = new \App\Controllers\FrontController();
        $controller->notFound();
    }
}
