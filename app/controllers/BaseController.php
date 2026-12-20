<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;
use App\Core\Auth;

abstract class BaseController
{
    protected $view;

    public function __construct()
    {
        $this->view = new View();
    }

    protected function redirect(string $url, int $code = 302): void
    {
        header('Location: ' . $url, true, $code);
        exit;
    }

    protected function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    protected function db(): \PDO
    {
        return Database::getInstance();
    }

    /**
     * Racine absolue du site (schéma + hôte), pour les URLs canoniques et
     * les données structurées — sans slash final.
     */
    protected function baseUrl(): string
    {
        $https  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $scheme = $https ? 'https' : 'http';
        $host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'keepnew.be';
        return $scheme . '://' . $host;
    }

    protected function requireLogin(): void
    {
        Auth::requireLogin();
    }

    protected function slugify(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        if (function_exists('transliterator_transliterate')) {
            $str = transliterator_transliterate('Any-Latin; Latin-ASCII', $str);
        }
        $str = preg_replace('/[^a-z0-9\s-]/', '', $str);
        $str = trim(preg_replace('/[\s-]+/', '-', $str), '-');
        return $str ? $str : 'page';
    }

    protected function saveRevision(string $entityType, int $entityId, ?string $content): void
    {
        $pdo = $this->db();
        $pdo->prepare(
            "DELETE FROM kn_revisions WHERE entity_type = ? AND entity_id = ? AND id NOT IN (
                SELECT id FROM (SELECT id FROM kn_revisions WHERE entity_type = ? AND entity_id = ? ORDER BY created_at DESC LIMIT 4) t
            )"
        )->execute([$entityType, $entityId, $entityType, $entityId]);
        $pdo->prepare("INSERT INTO kn_revisions (entity_type, entity_id, content) VALUES (?, ?, ?)")
            ->execute([$entityType, $entityId, $content]);
    }

    /** Publier / repasser en brouillon depuis une liste (pages, articles, réalisations). */
    protected function changeStatus(string $table, string $id, string $back, string $label): void
    {
        $this->requireLogin();
        if (!\App\Core\Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            \App\Core\Auth::setFlash('error', 'Session expirée, réessayez.');
            $this->redirect($back);
        }
        $status = (isset($_POST['status']) && $_POST['status'] === 'published') ? 'published' : 'draft';
        $pdo = $this->db();
        $row = $pdo->prepare("SELECT title FROM `$table` WHERE id = ?");
        $row->execute(array((int) $id));
        $title = $row->fetchColumn();
        if ($title === false) {
            \App\Core\Auth::setFlash('error', ucfirst($label) . ' introuvable.');
            $this->redirect($back);
        }
        $extra = '';
        if ($table === 'kn_posts' && $status === 'published') $extra = ', published_at = COALESCE(published_at, NOW())';
        $pdo->prepare("UPDATE `$table` SET status = ?, updated_at = NOW()$extra WHERE id = ?")->execute(array($status, (int) $id));
        \App\Core\Auth::setFlash('success', '« ' . $title . ' » ' . ($status === 'published' ? 'est en ligne.' : 'est repassé en brouillon.'));
        $ref = isset($_SERVER['HTTP_REFERER']) ? (string) parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_PATH) . (($q = parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_QUERY)) ? '?' . $q : '') : '';
        $this->redirect(strpos($ref, $back) === 0 ? $ref : $back);
    }

    protected function ensureUniqueSlug(string $table, string $slug, string $lang, ?int $excludeId = null): string
    {
        $pdo  = $this->db();
        $base = $slug;
        $i    = 1;
        while (true) {
            $sql    = "SELECT id FROM `kn_{$table}` WHERE slug = ? AND lang = ?";
            $params = [$slug, $lang];
            if ($excludeId !== null) {
                $sql     .= ' AND id != ?';
                $params[] = $excludeId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            if (!$stmt->fetch()) break;
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }
}
