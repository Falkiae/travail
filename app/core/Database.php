<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log('[Keepnew] Connexion base de données impossible : ' . $e->getMessage());
                http_response_code(503);
                header('Retry-After: 120');
                if (defined('SHOW_ERRORS') && SHOW_ERRORS === true) {
                    die('DB Error: ' . htmlspecialchars($e->getMessage()));
                }
                die('Le site est momentanément indisponible. Merci de réessayer dans quelques minutes.');
            }
        }
        return self::$instance;
    }

    private function __construct() {}
    private function __clone() {}
}
