<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Adresse officielle du site : https, sans « www », sans « / » final.
 * Une page ne doit exister qu'à une seule adresse, sinon Google la voit en double.
 */
class SiteAddress
{
    public const MAIN_HOST = 'keepnew.be';

    public static function isHttps(array $server): bool
    {
        return (!empty($server['HTTPS']) && strtolower((string) $server['HTTPS']) !== 'off')
            || strtolower((string) ($server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || strtolower((string) ($server['REQUEST_SCHEME'] ?? '')) === 'https'
            || (string) ($server['SERVER_PORT'] ?? '') === '443';
    }

    /** Domaine officiel de la visite, ou null hors de nos domaines (développement) : on n'y redirige rien. */
    public static function officialHost(array $server): ?string
    {
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($server['HTTP_HOST'] ?? '')));
        if ($host === self::MAIN_HOST || $host === 'www.' . self::MAIN_HOST) {
            return self::MAIN_HOST;
        }
        return preg_match('/^[a-z0-9-]+\.aforet\.be$/', $host) === 1 ? $host : null;
    }

    /** Site de test : jamais proposé à Google, quel que soit le réglage « Bloquer l'indexation ». */
    public static function isTestSite(array $server): bool
    {
        $host = self::officialHost($server);
        return $host !== null && $host !== self::MAIN_HOST;
    }

    /** Adresse vers laquelle renvoyer la visite, ou null si elle est déjà à la bonne adresse. */
    public static function redirectTarget(array $server): ?string
    {
        $host = self::officialHost($server);
        if ($host === null) {
            return null;
        }
        $path    = explode('?', (string) ($server['REQUEST_URI'] ?? '/'), 2)[0];
        $path    = (string) preg_replace('/[\x00-\x20\x7f]/', '', $path);
        $clean   = '/' . trim($path, '/');
        $current = strtolower((string) ($server['HTTP_HOST'] ?? ''));
        if (self::isHttps($server) && $current === $host && $clean === $path) {
            return null;
        }
        return Router::withQuery('https://' . $host . $clean, (string) ($server['REQUEST_URI'] ?? '/'));
    }
}
