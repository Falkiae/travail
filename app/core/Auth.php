<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Database;

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => APP_ENV === 'production' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'),
                'httponly'  => true,
                'samesite'  => 'Strict',
            ]);
            session_start();
        }
    }

    /** Fenêtre et seuil de blocage des tentatives de connexion. */
    private const LOCK_MINUTES = 15;
    private const MAX_FAILS    = 5;

    /** Message d'erreur de la dernière tentative (vide si succès). */
    public static $lastError = '';

    public static function login(string $email, string $password): bool
    {
        self::$lastError = '';
        $email = strtolower(trim($email));
        if (self::isRateLimited($email)) {
            self::$lastError = 'Trop de tentatives. Pour votre sécurité, la connexion est bloquée pendant ' . self::LOCK_MINUTES . ' minutes.';
            return false;
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, email, password_hash, role FROM kn_users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::logAttempt($email, false);
            usleep(900000); // ralentit les essais automatisés
            self::$lastError = self::isRateLimited($email)
                ? 'Trop de tentatives. Pour votre sécurité, la connexion est bloquée pendant ' . self::LOCK_MINUTES . ' minutes.'
                : 'Email ou mot de passe incorrect.';
            return false;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE kn_users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        self::logAttempt($email, true);

        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['logged_in']  = true;

        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: /' . ADMIN_PATH . '/login');
            exit;
        }
    }

    public static function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }

    public static function verifyCsrfToken(string $token): bool
    {
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash(): ?array
    {
        $flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
        unset($_SESSION['flash']);
        return $flash;
    }

    private static function ip(): string
    {
        return isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : '0.0.0.0';
    }

    /** Journal des connexions (créé à la demande : le déploiement se fait sans migration). */
    private static function ensureLog(\PDO $pdo): void
    {
        static $done = false;
        if ($done) return;
        $pdo->exec("CREATE TABLE IF NOT EXISTS `kn_auth_log` (
            `id` int NOT NULL AUTO_INCREMENT,
            `ip` varchar(45) NOT NULL,
            `email` varchar(190) NOT NULL DEFAULT '',
            `success` tinyint NOT NULL DEFAULT 0,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ip_time` (`ip`,`created_at`),
            KEY `idx_email_time` (`email`,`created_at`)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done = true;
    }

    /** Bloqué si 5 échecs en 15 min depuis cette IP, ou sur cet e-mail (attaque répartie). */
    private static function isRateLimited(string $email = ''): bool
    {
        try {
            $pdo = Database::getInstance();
            self::ensureLog($pdo);
            $since = date('Y-m-d H:i:s', time() - self::LOCK_MINUTES * 60);
            $st = $pdo->prepare('SELECT COUNT(*) FROM kn_auth_log WHERE success = 0 AND created_at > ? AND (ip = ? OR (email <> \'\' AND email = ?))');
            $st->execute([$since, self::ip(), $email]);
            return (int) $st->fetchColumn() >= self::MAX_FAILS;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function logAttempt(string $email, bool $success): void
    {
        try {
            $pdo = Database::getInstance();
            self::ensureLog($pdo);
            $pdo->prepare('INSERT INTO kn_auth_log (ip, email, success, created_at) VALUES (?, ?, ?, ?)')
                ->execute([self::ip(), substr($email, 0, 190), $success ? 1 : 0, date('Y-m-d H:i:s')]);
            if (mt_rand(1, 20) === 1) {
                $pdo->prepare('DELETE FROM kn_auth_log WHERE created_at < ?')->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]);
            }
        } catch (\Throwable $e) {}
    }

    /** Dernières tentatives (tableau de bord). */
    public static function recentAttempts(int $limit = 8): array
    {
        try {
            $pdo = Database::getInstance();
            self::ensureLog($pdo);
            return $pdo->query('SELECT ip, email, success, created_at FROM kn_auth_log ORDER BY id DESC LIMIT ' . (int) $limit)->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return array();
        }
    }
}
