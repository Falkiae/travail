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

        // Pages et articles vers lesquels rediriger, et page suggérée d'après les mots de l'adresse
        $targets = array();
        try {
            foreach ($pdo->query("SELECT slug, title, status FROM kn_pages ORDER BY title")->fetchAll(\PDO::FETCH_ASSOC) as $p) {
                $targets[] = array('url' => $p['slug'] === 'home' ? '/' : '/' . $p['slug'], 'label' => $p['title'] . ($p['status'] !== 'published' ? ' (brouillon)' : ''), 'group' => 'Pages', 'words' => self::words($p['slug'] . ' ' . $p['title']));
            }
            foreach ($pdo->query("SELECT slug, title, status FROM kn_posts ORDER BY title")->fetchAll(\PDO::FETCH_ASSOC) as $p) {
                $targets[] = array('url' => '/blog/' . $p['slug'], 'label' => 'Article : ' . $p['title'] . ($p['status'] !== 'published' ? ' (brouillon)' : ''), 'group' => 'Articles', 'words' => self::words($p['slug'] . ' ' . $p['title']));
            }
        } catch (\Throwable $e) {}
        foreach (array('todo', 'old') as $g) {
            foreach ($groups[$g] as $i => $r) {
                $groups[$g][$i]['suggest'] = self::suggest((string) $r['url'], $targets);
            }
        }
        $redirCount = 0;
        try { $redirCount = (int) $pdo->query("SELECT COUNT(*) FROM kn_redirections")->fetchColumn(); } catch (\Throwable $e) {}
        $this->view->render('admin/error-logs/index', array(
            'title'      => 'Liens cassés',
            'targets'    => $targets,
            'redir_count'=> $redirCount,
            'groups'     => $groups,
            'csrf_token' => Auth::generateCsrfToken(),
        ), 'admin');
    }

    /** Mots significatifs d'une adresse ou d'un titre (sans accents, sans mots vides). */
    private static function words(string $t): array
    {
        $t = strtolower(strtr($t, array('é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','û'=>'u','ù'=>'u','ç'=>'c','É'=>'e')));
        $stop = array('de','du','des','la','le','les','un','une','et','a','au','aux','en','pour','sur','html','php','htm','www','blog','page','fr','nl');
        $out = array();
        foreach (preg_split('/[^a-z0-9]+/', $t) as $w) {
            if (strlen($w) < 3 || in_array($w, $stop, true)) continue;
            $w = rtrim($w, 's');
            $syn = array('auto' => 'voiture', 'automobile' => 'voiture', 'car' => 'voiture', 'sofa' => 'canape', 'divan' => 'canape', 'tarif' => 'tarif', 'prix' => 'tarif', 'carpette' => 'tapi', 'caravane' => 'caravane', 'motorhome' => 'camping');
            $out[isset($syn[$w]) ? $syn[$w] : $w] = true;
        }
        return array_keys($out);
    }

    /** Adresse de la page la plus proche (au moins un mot en commun), ou '' . */
    private static function suggest(string $url, array $targets): string
    {
        $w = self::words(parse_url($url, PHP_URL_PATH) ?: $url);
        if (!$w) return '';
        // Les mots rares (« canape ») comptent plus que les mots partout présents (« nettoyage ») ; à égalité, l'adresse la plus courte.
        $df = array();
        foreach ($targets as $t) { foreach ($t['words'] as $x) { $df[$x] = (isset($df[$x]) ? $df[$x] : 0) + 1; } }
        $n = max(1, count($targets));
        $best = ''; $score = 0.0;
        foreach ($targets as $t) {
            $sc = 0.0;
            foreach (array_intersect($w, $t['words']) as $x) { $sc += log(1 + $n / $df[$x]); }
            if ($sc > $score + 1e-9 || ($sc > 0 && abs($sc - $score) < 1e-9 && strlen($t['url']) < strlen($best))) { $score = $sc; $best = $t['url']; }
        }
        return $best;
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
