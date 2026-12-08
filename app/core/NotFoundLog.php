<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Journal des erreurs 404 (table kn_error_logs) et tri entre :
 *  - les vraies pages introuvables (anciens liens, liens cassés) : à traiter par une redirection ;
 *  - le « bruit » des robots qui scannent les sites à la recherche de failles (wp-login.php, .env…).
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
        return false;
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
            $redir = array();
            try { foreach ($pdo->query("SELECT from_url FROM kn_redirections")->fetchAll(\PDO::FETCH_COLUMN) as $f) $redir[rtrim((string) $f, '/')] = true; } catch (\Throwable $e) {}
            $since = time() - 30 * 86400;
            foreach ($rows as $r) {
                $out['total']++;
                if (self::isNoise($r['url'])) { $out['noise']++; continue; }
                if (isset($redir[rtrim($r['url'], '/')])) continue;
                if (strtotime((string) $r['last_seen']) < $since) continue;
                $out['todo']++;
                if (self::isInternal($r['referer'])) $out['todo_internal']++;
            }
        } catch (\Throwable $e) {}
        return $out;
    }
}
