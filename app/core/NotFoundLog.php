<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Journal des erreurs 404 (table kn_error_logs) et tri entre :
 *  - les vraies pages introuvables (anciens liens, liens cassés) : à traiter par une redirection ;
 *  - le « bruit » des robots qui scannent les sites à la recherche de failles (wp-login.php, .env…)
 *    ou qui disent venir du site alors qu'aucun lien n'y mène.
 */
class NotFoundLog
{
    /** Enregistre une URL introuvable (une ligne par URL, avec compteur). */
    public static function log(string $uri): void
    {
        try {
            $ref = isset($_SERVER['HTTP_REFERER']) ? substr((string) $_SERVER['HTTP_REFERER'], 0, 500) : null;
            Database::getInstance()->prepare(
                'INSERT INTO kn_error_logs (url, referer, count, last_seen) VALUES (?, ?, 1, NOW())
                 ON DUPLICATE KEY UPDATE count = count + 1, last_seen = NOW(), referer = COALESCE(VALUES(referer), referer)'
            )->execute(array(substr($uri, 0, 500), $ref));
        } catch (\Throwable $e) {}
    }

    /** Requête de robot / scan de failles, sans intérêt pour le référencement. */
    public static function isNoise(string $url): bool
    {
        $u = strtolower((string) parse_url($url, PHP_URL_PATH));
        // Anciens fichiers WordPress (images, PDF) : de vrais liens à rediriger, pas du bruit
        if (strpos($u, '/wp-content/uploads/') === 0) return false;
        if (preg_match('#/(wp-admin|wp-includes|wp-json|wp-login|wp-content|wp-config|xmlrpc|wlwmanifest|cgi-bin|phpmyadmin|pma|myadmin|vendor|node_modules|\.git|\.svn|\.env|\.aws|\.ssh|\.vscode|\.idea|\.ds_store|boaform|actuator|owa|ecp|autodiscover|hnap1|telescope|_ignition|console|solr|druid|geoserver|remote|setup|install|backup|old|bak|temp|tmp|test|demo|shell|cmd)(?=/|$|\.)#', $u)) return true;
        if (preg_match('#\.(php\d?|phtml|asp|aspx|ashx|jsp|cgi|pl|env|ini|sql|bak|old|orig|save|swp|zip|tar|gz|tgz|rar|7z|log|yml|yaml|conf|config|cfg|dll|exe|sh|bat)$#', $u)) return true;
        if (preg_match('#(apple-touch-icon|favicon|browserconfig|crossdomain|ads\.txt|app-ads\.txt|security\.txt|sellers\.json)#', $u)) return true;
        // Fichiers et dossiers techniques que ce site n'a pas (config.json, openapi.json, /.vite/, /api…)
        if (preg_match('#/\.[^/]#', $u)) return true;
        if (preg_match('#^/(api|apis|v\d+|graphql|graphiql|swagger|openapi|rest|rpc|_next|_nuxt|__\w+|static|dist|build|src|assets|js|config|configs|env|secrets?|credentials|login|signin|auth|oauth2?|sso|dashboard|metrics|health|healthz|status|server-status|debug|trace|jenkins|grafana|kibana|webhooks?)(?=/|$|\.)#', $u)) return true;
        if (!self::isOwnFile($u) && preg_match('#\.(js|mjs|cjs|json5?|jsonc|map|tsx?|jsx|vue|lock|toml|properties|key|pem|crt|db|sqlite3?|py|rb|go|java|class|jar|war)$#', $u)) return true;
        return false;
    }

    /** Fichier du site lui-même (photo, feuille de style, script) : s'il manque, c'est une vraie erreur. */
    private static function isOwnFile(string $path): bool
    {
        return strpos($path, '/public/') === 0 || strpos($path, '/uploads/') === 0;
    }

    /** Image de l'ancien site WordPress : une image ne se redirige pas vers une page. */
    private static function isOldImage(string $url): bool
    {
        return (bool) preg_match('#^/wp-content/uploads/.+\.(jpe?g|png|gif|webp|avif|svg|ico|bmp|mp4|webm|mov)$#i', (string) parse_url($url, PHP_URL_PATH));
    }

    /**
     * Range chaque adresse introuvable : à corriger (todo), déjà redirigée (done),
     * réglée ou plus vue depuis 30 jours (old), ou sans importance (noise).
     *
     * Un robot peut annoncer n'importe quelle provenance, souvent le site lui-même.
     * « Lien cassé sur votre site » n'est donc retenu que si l'adresse figure vraiment
     * dans une page, un article, un menu ou un réglage en ligne.
     *
     * @return array{todo:array, done:array, old:array, noise:array} chaque ligne reçoit « internal » (bool) et « place » (où est le lien)
     */
    public static function sort(\PDO $pdo, array $rows): array
    {
        $redir = array();
        try { foreach ($pdo->query("SELECT from_url FROM kn_redirections")->fetchAll(\PDO::FETCH_COLUMN) as $f) $redir[rtrim((string) $f, '/')] = true; } catch (\Throwable $e) {}
        // Pages et articles remis en ligne depuis : ces adresses répondent à nouveau
        $live = array();
        try {
            foreach ($pdo->query("SELECT CONCAT('/', slug) FROM kn_pages WHERE status = 'published' AND slug <> 'portfolio'
                UNION SELECT CONCAT('/blog/', slug) FROM kn_posts WHERE status = 'published'")->fetchAll(\PDO::FETCH_COLUMN) as $u) $live[(string) $u] = true;
        } catch (\Throwable $e) {}
        $groups = array('todo' => array(), 'old' => array(), 'done' => array(), 'noise' => array());
        $since  = time() - 30 * 86400;
        $places = null;
        foreach ($rows as $r) {
            $url  = (string) $r['url'];
            $path = (string) parse_url($url, PHP_URL_PATH);
            $claims = self::isInternal($r['referer']);
            $r['internal'] = false;
            $r['place']    = '';
            if (self::isNoise($url)) { $groups['noise'][] = $r; continue; }
            if ($claims || self::isOldImage($url)) {
                if ($places === null) $places = self::places($pdo);
                $r['place']    = self::placeOf($path, $places);
                $r['internal'] = $r['place'] !== '' || ($claims && self::isOwnFile($path));
                if (!$r['internal']) { $groups['noise'][] = $r; continue; }
            }
            if (isset($redir[rtrim($url, '/')]))                 $groups['done'][] = $r;
            elseif (isset($live[rtrim($path, '/')]) || (self::isOwnFile($path) && defined('ROOT_PATH') && is_file(ROOT_PATH . $path)) || strtotime((string) $r['last_seen']) < $since) $groups['old'][] = $r;
            else                                                 $groups['todo'][] = $r;
        }
        return $groups;
    }

    /**
     * Tout ce qui peut porter un lien sur le site en ligne : nom de l'endroit => texte.
     *
     * @return array<string, string>
     */
    private static function places(\PDO $pdo): array
    {
        $out  = array();
        $add  = static function (string $name, $text) use (&$out): void {
            $text = (string) $text;
            $data = json_decode($text, true);
            if (is_array($data)) $text = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (strpos($text, '/') !== false) $out[$name] = (isset($out[$name]) ? $out[$name] . "\n" : '') . $text;
        };
        foreach (array(
            "SELECT CONCAT('la page « ', title, ' »') n, content t FROM kn_pages WHERE status = 'published'",
            "SELECT CONCAT('l''article « ', title, ' »') n, content t FROM kn_posts WHERE status = 'published'",
            "SELECT CASE WHEN location = 'header' THEN 'le menu du haut' ELSE 'le pied de page' END n, items t FROM kn_menus",
            "SELECT 'les réglages du site' n, value t FROM kn_settings WHERE value LIKE '%/%'",
        ) as $sql) {
            try { foreach ($pdo->query($sql)->fetchAll(\PDO::FETCH_ASSOC) as $r) $add((string) $r['n'], $r['t']); } catch (\Throwable $e) {}
        }
        // Liens écrits dans les modèles du site
        foreach (array('blocks', 'layouts', 'templates') as $dir) {
            foreach (glob(APP_PATH . '/views/' . $dir . '/*.php') ?: array() as $file) {
                if (basename($file) !== 'admin.php') $add('le modèle du site', @file_get_contents($file));
            }
        }
        return $out;
    }

    /** Premier endroit du site qui contient un lien vers cette adresse, ou ''. */
    private static function placeOf(string $path, array $places): string
    {
        $path = rtrim(rawurldecode($path), '/');
        if ($path === '') return '';
        $re = '~(?<![\w\-./%])(?:https?://(?:www\.)?keepnew\.be)?' . preg_quote($path, '~') . '/?(?![\w\-./%])~iu';
        foreach ($places as $name => $text) {
            if (stripos($text, $path) !== false && preg_match($re, $text) === 1) return $name;
        }
        return '';
    }

    /** Le lien cassé vient-il d'une page du site lui-même ? */
    public static function isInternal(?string $referer): bool
    {
        if (!$referer) return false;
        $h = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $self = strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : ''));
        return $h !== '' && $self !== '' && ($h === $self || $h === 'www.' . $self || 'www.' . $h === $self);
    }

    /**
     * Synthèse pour le tableau de bord : 404 « à traiter » vues dans les 30 derniers jours
     * (hors robots et hors URL déjà redirigées), et volume de bruit ignoré.
     */
    public static function summary(\PDO $pdo): array
    {
        $out = array('todo' => 0, 'todo_internal' => 0, 'noise' => 0, 'total' => 0);
        try {
            $rows = $pdo->query("SELECT url, referer, last_seen FROM kn_error_logs")->fetchAll(\PDO::FETCH_ASSOC);
            $groups = self::sort($pdo, $rows);
            $out['total'] = count($rows);
            $out['noise'] = count($groups['noise']);
            $out['todo']  = count($groups['todo']);
            $out['todo_internal'] = count(array_filter($groups['todo'], function ($r) { return $r['internal']; }));
        } catch (\Throwable $e) {}
        return $out;
    }
}
