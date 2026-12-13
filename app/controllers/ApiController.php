<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

/**
 * API privée pour l'application interne (app.keepnew.be).
 * L'application vient chercher les demandes de tapis (« pull ») puis accuse réception :
 * une demande n'est jamais perdue si l'application est indisponible.
 *
 * Authentification : en-tête « Authorization: Bearer <jeton> ». Seule l'empreinte SHA-256
 * du jeton est stockée (kn_settings.app_api_token_hash). Échecs comptés dans kn_auth_log.
 */
class ApiController extends BaseController
{
    private const LOG_KEY = 'api:app';

    /** Table créée à la demande (déploiement par git, sans migration). */
    public static function ensureTable(\PDO $pdo): void
    {
        static $done = false;
        if ($done) return;
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `kn_rug_requests` (
              `id` int NOT NULL AUTO_INCREMENT,
              `contact_message_id` int DEFAULT NULL,
              `payload` mediumtext NOT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              `app_synced_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_synced` (`app_synced_at`),
              KEY `idx_message` (`contact_message_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $done = true;
    }

    /** Enregistre une demande de tapis (appelé par ContactController::sendRug). */
    public static function storeRugRequest(\PDO $pdo, int $messageId, array $payload): void
    {
        try {
            self::ensureTable($pdo);
            $pdo->prepare("INSERT INTO kn_rug_requests (contact_message_id, payload, created_at) VALUES (?, ?, ?)")
                ->execute(array($messageId, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), date('Y-m-d H:i:s')));
        } catch (\Throwable $e) {
            error_log('[Keepnew] kn_rug_requests : ' . $e->getMessage());
        }
    }

    /** Identifiants des messages déjà transmis à l'application (badge dans Admin › Messages). */
    public static function syncedMessageIds(\PDO $pdo): array
    {
        try {
            self::ensureTable($pdo);
            $out = array();
            foreach ($pdo->query("SELECT contact_message_id, app_synced_at FROM kn_rug_requests WHERE contact_message_id IS NOT NULL")->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $out[(int) $r['contact_message_id']] = $r['app_synced_at'];
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /** GET /api/tapis/demandes : demandes pas encore transmises (50 max, plus anciennes d'abord). */
    public function rugRequests(): void
    {
        $pdo = $this->authorize();
        $rows = $pdo->query("SELECT id, payload, created_at FROM kn_rug_requests WHERE app_synced_at IS NULL ORDER BY id ASC LIMIT 50")->fetchAll(\PDO::FETCH_ASSOC);
        $out = array();
        foreach ($rows as $r) {
            $p = json_decode((string) $r['payload'], true);
            if (!is_array($p)) $p = array();
            $out[] = array('id' => (int) $r['id'], 'created_at' => $r['created_at']) + $p;
        }
        $this->send(array('ok' => true, 'requests' => $out));
    }

    /** POST /api/tapis/demandes/ack : {"ids":[1,2]} ou ids[]=1&ids[]=2 → marquées comme transmises. */
    public function rugAck(): void
    {
        $pdo = $this->authorize();
        $ids = isset($_POST['ids']) ? $_POST['ids'] : null;
        if ($ids === null) {
            $j = json_decode((string) file_get_contents('php://input'), true);
            $ids = is_array($j) && isset($j['ids']) ? $j['ids'] : array();
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids), function ($v) { return $v > 0; })));
        $ids = array_slice($ids, 0, 200);
        $n = 0;
        if ($ids) {
            $st = $pdo->prepare("UPDATE kn_rug_requests SET app_synced_at = ? WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") AND app_synced_at IS NULL");
            $st->execute(array_merge(array(date('Y-m-d H:i:s')), $ids));
            $n = $st->rowCount();
        }
        $this->send(array('ok' => true, 'acknowledged' => $n));
    }

    private function authorize(): \PDO
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        if (!$this->isSecure()) $this->send(array('ok' => false, 'error' => 'https_required'), 403);
        if (Auth::isRateLimited('')) $this->send(array('ok' => false, 'error' => 'too_many_attempts'), 429);

        $pdo = $this->db();
        $hash = '';
        try {
            $st = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'app_api_token_hash' LIMIT 1");
            $st->execute();
            $hash = (string) $st->fetchColumn();
        } catch (\Throwable $e) {}

        $given = $this->bearer();
        if ($given === '') {
            // Aucun jeton reçu (souvent : en-tête filtré par le serveur) : pas compté comme tentative
            $this->send(array('ok' => false, 'error' => 'token_missing'), 401);
        }
        if ($hash === '' || !hash_equals($hash, hash('sha256', $given))) {
            Auth::logAttempt(self::LOG_KEY, false);
            usleep(500000);
            $this->send(array('ok' => false, 'error' => 'token_invalid'), 401);
        }
        self::ensureTable($pdo);
        try {
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO kn_settings (`key`,`value`) VALUES ('app_api_last_call', ?) ON DUPLICATE KEY UPDATE `value` = ?")->execute(array($now, $now));
        } catch (\Throwable $e) {}
        return $pdo;
    }

    private function bearer(): string
    {
        // En-tête personnalisé en priorité : jamais filtré par Apache
        if (!empty($_SERVER['HTTP_X_KEEPNEW_TOKEN'])) {
            $t = preg_replace('/\s+/', '', (string) $_SERVER['HTTP_X_KEEPNEW_TOKEN']);
            if (preg_match('/^[A-Za-z0-9_\-]{20,200}$/', $t)) return $t;
        }
        $h = '';
        foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION') as $k) {
            if (!empty($_SERVER[$k])) { $h = (string) $_SERVER[$k]; break; }
        }
        if ($h === '' && function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $k => $v) if (strtolower((string) $k) === 'authorization') $h = (string) $v;
        }
        return preg_match('/^Bearer\s+([A-Za-z0-9_\-]{20,200})$/', trim($h), $m) ? $m[1] : '';
    }

    private function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') return true;
        if (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443') return true;
        $host = strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : ''));
        return in_array($host, array('localhost', '127.0.0.1'), true);
    }

    private function send(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
