<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Liaison avec la plateforme de réservation Keepnew (API /api/site, signée HMAC).
 *
 * Les appels partent du serveur du site, jamais du navigateur : la clé ne quitte pas le serveur.
 * Réglages, du plus prioritaire au moins prioritaire :
 *  1. config.local.php : define('KEEPNEW_API_URL', 'https://booking.keepnew.be'); define('KEEPNEW_API_KEY', '…');
 *  2. Admin › Réglages › Plateforme de réservation (kn_settings booking_api_url / booking_api_key) ;
 *  3. pour la clé seulement : lue directement dans la plateforme quand elle partage la base de données
 *     (table « settings », clé « site.api_secret »).
 */
final class BookingApi
{
    private const TIMEOUT = 12;

    /** @var array{url:string,key:string,key_source:string}|null */
    private static $cfg = null;

    /** @return array{url:string,key:string,key_source:string} */
    public static function config(\PDO $pdo): array
    {
        if (self::$cfg !== null) return self::$cfg;
        $set = array();
        try {
            foreach ($pdo->query("SELECT `key`, `value` FROM kn_settings WHERE `key` IN ('booking_api_url','booking_api_key')")->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $set[$r['key']] = trim((string) $r['value']);
            }
        } catch (\Throwable $e) {}

        $url = defined('KEEPNEW_API_URL') ? trim((string) KEEPNEW_API_URL) : (isset($set['booking_api_url']) ? $set['booking_api_url'] : '');
        $key = ''; $source = '';
        if (defined('KEEPNEW_API_KEY') && trim((string) KEEPNEW_API_KEY) !== '') { $key = trim((string) KEEPNEW_API_KEY); $source = 'config'; }
        elseif (!empty($set['booking_api_key'])) { $key = $set['booking_api_key']; $source = 'settings'; }
        else {
            try {
                $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'site.api_secret' LIMIT 1");
                $st->execute();
                $v = $st->fetchColumn();
                if (is_string($v) && strlen(trim($v)) >= 32) { $key = trim($v); $source = 'platform'; }
            } catch (\Throwable $e) {}
        }
        return self::$cfg = array('url' => self::normalizeUrl($url), 'key' => $key, 'key_source' => $source);
    }

    /**
     * Adresse publique de la plateforme (« https://booking.keepnew.be »), pour charger le
     * formulaire de réservation (widget.js) dans le navigateur. Aucune clé n'y figure.
     */
    public static function publicOrigin(\PDO $pdo): string
    {
        $url = self::config($pdo)['url'];
        if ($url !== '' && preg_match('#^(https?://[^/\s]+)#i', $url, $m)) return $m[1];
        return 'https://booking.keepnew.be';
    }

    /** Réglages saisis mais pas encore enregistrés (bouton « Tester la liaison »). */
    public static function override(string $url, string $key): void
    {
        self::$cfg = array('url' => self::normalizeUrl($url), 'key' => trim($key), 'key_source' => 'test');
    }

    /** « https://booking.keepnew.be » → « https://booking.keepnew.be/api/site ». */
    public static function normalizeUrl(string $url): string
    {
        $url = rtrim(trim($url), '/');
        if ($url === '' || !preg_match('#^https?://[^/\s]+#i', $url)) return '';
        if (!preg_match('#/api/site$#', $url)) $url .= '/api/site';
        return $url;
    }

    public static function enabled(\PDO $pdo): bool
    {
        $c = self::config($pdo);
        return $c['url'] !== '' && strlen($c['key']) >= 32 && function_exists('curl_init');
    }

    /** @return array{status:int,data:array} status 0 = plateforme injoignable */
    public static function get(\PDO $pdo, string $path, array $query = array()): array
    {
        return self::call($pdo, 'GET', $path, $query, '');
    }

    /** @return array{status:int,data:array} */
    public static function post(\PDO $pdo, string $path, array $body): array
    {
        return self::call($pdo, 'POST', $path, array(), (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @return array{status:int,data:array} */
    private static function call(\PDO $pdo, string $method, string $path, array $query, string $body): array
    {
        $c = self::config($pdo);
        if ($c['url'] === '' || $c['key'] === '' || !function_exists('curl_init')) return array('status' => 0, 'data' => array());

        foreach ($query as $k => $v) if ($v === null || $v === '') unset($query[$k]);
        ksort($query);
        $qs   = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $full = (string) parse_url($c['url'], PHP_URL_PATH) . $path;
        $t    = time();
        $sig  = hash_hmac('sha256', $t . "\n" . $method . "\n" . $full . "\n" . $qs . "\n" . $body, $c['key']);

        $ch = curl_init($c['url'] . $path . ($qs !== '' ? '?' . $qs : ''));
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Accept: application/json',
                'X-Keepnew-Time: ' . $t, 'X-Keepnew-Signature: ' . $sig),
        ));
        if ($body !== '') curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $out  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($out === false) {
            error_log('[Keepnew] plateforme injoignable (' . $method . ' ' . $path . ') : ' . $err);
            return array('status' => 0, 'data' => array());
        }
        $data = json_decode((string) $out, true);
        if ($code >= 500 || $code === 401) error_log('[Keepnew] plateforme ' . $code . ' sur ' . $method . ' ' . $path);
        return array('status' => $code, 'data' => is_array($data) ? $data : array());
    }

    /** « Marie Dupont » → prénom « Marie », nom « Dupont ». */
    public static function splitName(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name), 2);
        return array('first_name' => isset($parts[0]) ? $parts[0] : '', 'last_name' => isset($parts[1]) ? $parts[1] : '');
    }

    /**
     * Erreurs de la plateforme (« customer.email », « address.street »…) → noms des champs du site.
     * @param array<string,string> $map nom plateforme => champ du site
     */
    public static function mapErrors(array $errors, array $map, string $fallbackField = ''): array
    {
        $out = array();
        foreach ($errors as $k => $msg) {
            $k = (string) $k;
            $field = isset($map[$k]) ? $map[$k] : (isset($map[strtok($k, '.')]) ? $map[strtok($k, '.')] : $fallbackField);
            if ($field !== '' && !isset($out[$field])) $out[$field] = (string) $msg;
        }
        return $out;
    }
}
