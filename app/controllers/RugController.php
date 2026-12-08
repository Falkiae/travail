<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

require_once APP_PATH . '/views/blocks/_rug_config.php';

/**
 * Simulateur tapis : réglages (admin) et calcul de prix (public).
 * La grille au m² ne quitte jamais le serveur : le simulateur interroge /tapis/prix.
 */
class RugController extends BaseController
{
    private const KEY = 'rug_config';

    public function index(): void
    {
        $this->requireLogin();
        $pdo = $this->db();
        $source = 'saved';
        $stmt = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = ? LIMIT 1");
        $stmt->execute(array(self::KEY));
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        $config = null;
        if ($row && $row['value'] !== '') { $d = json_decode((string) $row['value'], true); if (is_array($d)) $config = knRugNormalize($d); }
        if ($config === null) { $config = knRugNormalize(knRugDefaultConfig()); $source = 'default'; }

        $preview = '';
        try {
            $st = $pdo->query("SELECT slug FROM kn_pages WHERE status = 'published' AND content LIKE '%\"rug-simulator\"%' LIMIT 1");
            $slug = $st ? $st->fetchColumn() : false;
            if ($slug) $preview = '/' . ltrim((string) $slug, '/');
        } catch (\Throwable $e) {}

        $this->view->render('admin/rug/index', array(
            'title'       => 'Simulateur tapis',
            'config'      => $config,
            'source'      => $source,
            'preview_url' => $preview,
            'csrf_token'  => Auth::generateCsrfToken(),
        ), 'admin');
    }

    public function update(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/rug');
        }
        $arr = function ($k) { return isset($_POST[$k]) && is_array($_POST[$k]) ? array_values($_POST[$k]) : array(); };
        $in = array(
            'tiers'     => $arr('tiers'),
            'min_rug'   => isset($_POST['min_rug']) ? (string) $_POST['min_rug'] : '',
            'min_order' => isset($_POST['min_order']) ? (string) $_POST['min_order'] : '',
            'sizes'     => $arr('sizes'),
            'days'      => $arr('days'),
            'lead_days' => isset($_POST['lead_days']) ? (string) $_POST['lead_days'] : '',
            'count'     => isset($_POST['count']) ? (string) $_POST['count'] : '',
            'blocked'   => isset($_POST['blocked']) ? (string) $_POST['blocked'] : '',
            'slots'     => $arr('slots'),
            'txt'       => isset($_POST['txt']) && is_array($_POST['txt']) ? $_POST['txt'] : array(),
        );
        if (!$in['slots']) {
            Auth::setFlash('error', 'Il faut au moins un créneau horaire.');
            $this->redirect('/' . ADMIN_PATH . '/rug#passages');
        }
        $config = knRugNormalize($in);
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db()->prepare("INSERT INTO kn_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?")
            ->execute(array(self::KEY, $json, $json));

        Auth::setFlash('success', 'Simulateur tapis enregistré.');
        $tab = isset($_POST['tab']) ? preg_replace('/[^a-z]/', '', (string) $_POST['tab']) : '';
        $this->redirect('/' . ADMIN_PATH . '/rug' . ($tab ? '#' . $tab : ''));
    }

    /** Public : GET /tapis/prix?r=LxW,LxW → prix calculés (aucune donnée de grille). */
    public function quote(): void
    {
        $raw = isset($_GET['r']) ? (string) $_GET['r'] : '';
        $rugs = array();
        foreach (array_slice(explode(',', $raw), 0, 10) as $part) {
            if (preg_match('/^\s*(\d{1,4})\s*[x×]\s*(\d{1,4})\s*$/i', $part, $m)) $rugs[] = array((int) $m[1], (int) $m[2]);
            else $rugs[] = array(0, 0);
        }
        $q = knRugQuote(knRugLoad(), $rugs);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo json_encode(array('lines' => $q['lines'], 'total' => $q['total'], 'm2' => $q['m2'], 'min_applied' => $q['min_applied']));
        exit;
    }
}
