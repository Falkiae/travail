<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\NotFoundLog;

class ErrorLogController extends BaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $pdo  = $this->db();
        $rows = $pdo->query("SELECT * FROM kn_error_logs ORDER BY last_seen DESC")->fetchAll(\PDO::FETCH_ASSOC);
        $redir = array();
        try { foreach ($pdo->query("SELECT from_url FROM kn_redirections")->fetchAll(\PDO::FETCH_COLUMN) as $f) $redir[rtrim((string) $f, '/')] = true; } catch (\Throwable $e) {}

        $groups = array('todo' => array(), 'old' => array(), 'done' => array(), 'noise' => array());
        $since  = time() - 30 * 86400;
        foreach ($rows as $r) {
            $r['internal'] = NotFoundLog::isInternal($r['referer']);
            if (NotFoundLog::isNoise($r['url']))                  $groups['noise'][] = $r;
            elseif (isset($redir[rtrim($r['url'], '/')]))         $groups['done'][] = $r;
            elseif (strtotime((string) $r['last_seen']) < $since) $groups['old'][] = $r;
            else                                                   $groups['todo'][] = $r;
        }
        // À traiter : liens internes cassés d'abord, puis les plus fréquents
        usort($groups['todo'], function ($a, $b) { return array($b['internal'], (int) $b['count']) <=> array($a['internal'], (int) $a['count']); });

        $this->view->render('admin/error-logs/index', array(
            'title'      => 'Erreurs 404',
            'groups'     => $groups,
            'csrf_token' => Auth::generateCsrfToken(),
        ), 'admin');
    }

    /** POST : supprime une ligne, le bruit des robots, les entrées redirigées/anciennes, ou tout. */
    public function clear(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/error-logs');
        }
        $pdo  = $this->db();
        $what = isset($_POST['what']) ? (string) $_POST['what'] : '';
        $n = 0;
        if ($what === 'one' && isset($_POST['id'])) {
            $st = $pdo->prepare("DELETE FROM kn_error_logs WHERE id = ?"); $st->execute(array((int) $_POST['id'])); $n = $st->rowCount();
        } elseif ($what === 'all') {
            $n = (int) $pdo->exec("DELETE FROM kn_error_logs");
        } elseif (in_array($what, array('noise', 'done', 'old'), true)) {
            $redir = array();
            try { foreach ($pdo->query("SELECT from_url FROM kn_redirections")->fetchAll(\PDO::FETCH_COLUMN) as $f) $redir[rtrim((string) $f, '/')] = true; } catch (\Throwable $e) {}
            $since = time() - 30 * 86400;
            $del = $pdo->prepare("DELETE FROM kn_error_logs WHERE id = ?");
            foreach ($pdo->query("SELECT id, url, last_seen FROM kn_error_logs")->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                $noise = NotFoundLog::isNoise($r['url']);
                $hit = ($what === 'noise' && $noise)
                    || ($what === 'done' && !$noise && isset($redir[rtrim($r['url'], '/')]))
                    || ($what === 'old' && !$noise && strtotime((string) $r['last_seen']) < $since);
                if ($hit) { $del->execute(array((int) $r['id'])); $n++; }
            }
        }
        Auth::setFlash('success', $n . ' entrée' . ($n > 1 ? 's' : '') . ' supprimée' . ($n > 1 ? 's' : '') . '.');
        $tab = isset($_POST['tab']) ? preg_replace('/[^a-z]/', '', (string) $_POST['tab']) : '';
        $this->redirect('/' . ADMIN_PATH . '/error-logs' . ($tab ? '#' . $tab : ''));
    }
}
