<?php
declare(strict_types=1);

namespace App\Controllers;

/**
 * Preuve du consentement cookies (RGPD / APD) : un journal des choix faits dans le bandeau.
 * Aucune donnée personnelle : un identifiant aléatoire créé par le navigateur, les 3 choix,
 * la version du bandeau et la date. Pas d'adresse IP, pas de navigateur.
 * Les lignes de plus de 2 ans sont effacées.
 */
class ConsentController extends BaseController
{
    public const BANNER_VERSION = '2026-12';

    /** Table créée à la demande (déploiement par git, sans migration). */
    public static function ensureTable(\PDO $pdo): void
    {
        static $done = false;
        if ($done) return;
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `kn_consent_log` (
              `id` int NOT NULL AUTO_INCREMENT,
              `consent_id` char(32) NOT NULL,
              `analytics` tinyint(1) NOT NULL DEFAULT 0,
              `ads` tinyint(1) NOT NULL DEFAULT 0,
              `external` tinyint(1) NOT NULL DEFAULT 0,
              `banner_version` varchar(20) NOT NULL DEFAULT '',
              `created_at` datetime NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_consent_id` (`consent_id`),
              KEY `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $done = true;
    }

    /** POST /api/consentement : {"id":"<32 hex>","a":1,"p":0,"e":1,"v":"2026-12"} */
    public function store(): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        // Même site uniquement (le bandeau envoie depuis la page)
        $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
        $oh = strtolower((string) parse_url($origin, PHP_URL_HOST));
        if ($host === '' || $oh !== $host) $this->jsonResponse(array('ok' => false), 403);

        $raw = (string) file_get_contents('php://input', false, null, 0, 2048);
        $j = json_decode($raw, true);
        if (!is_array($j) || !isset($j['id']) || !preg_match('/^[a-f0-9]{32}$/', (string) $j['id'])) {
            $this->jsonResponse(array('ok' => false), 400);
        }
        $v = preg_replace('/[^0-9a-z.\-]/i', '', substr((string) ($j['v'] ?? ''), 0, 20));
        try {
            $pdo = $this->db();
            self::ensureTable($pdo);
            $st = $pdo->prepare('INSERT INTO kn_consent_log (consent_id, analytics, ads, external, banner_version, created_at) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute(array((string) $j['id'], empty($j['a']) ? 0 : 1, empty($j['p']) ? 0 : 1, empty($j['e']) ? 0 : 1, $v, date('Y-m-d H:i:s')));
            if (random_int(1, 50) === 1) {
                $pdo->exec("DELETE FROM kn_consent_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR)");
            }
        } catch (\Throwable $e) {
            $this->jsonResponse(array('ok' => false), 500);
        }
        $this->jsonResponse(array('ok' => true));
    }

    /** Chiffres des 30 derniers jours pour l'admin (dernier choix de chaque visiteur). */
    public static function stats(\PDO $pdo): array
    {
        try {
            self::ensureTable($pdo);
            $rows = $pdo->query(
                "SELECT l.analytics, l.ads, l.external FROM kn_consent_log l
                 JOIN (SELECT consent_id, MAX(id) AS mid FROM kn_consent_log
                       WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY consent_id) x ON x.mid = l.id"
            )->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return array();
        }
        $out = array('total' => count($rows), 'all' => 0, 'none' => 0, 'custom' => 0, 'analytics' => 0, 'ads' => 0, 'external' => 0);
        foreach ($rows as $r) {
            $a = (int) $r['analytics']; $p = (int) $r['ads']; $e = (int) $r['external'];
            if ($a && $p && $e) $out['all']++; elseif (!$a && !$p && !$e) $out['none']++; else $out['custom']++;
            $out['analytics'] += $a; $out['ads'] += $p; $out['external'] += $e;
        }
        return $out;
    }
}
