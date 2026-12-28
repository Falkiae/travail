<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

require_once APP_PATH . '/views/blocks/_car_advisor_config.php';

/**
 * Admin › Simulateur auto : configuration unique du bloc car-advisor
 * (formules, prix, questions, conseils selon les réponses, textes).
 */
class CarAdvisorController extends BaseController
{
    private const KEY = 'car_advisor_config';

    public function index(): void
    {
        $this->requireLogin();
        $pdo = $this->db();

        $config = null; $source = 'saved';
        $stmt = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = ? LIMIT 1");
        $stmt->execute(array(self::KEY));
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row && $row['value'] !== '') {
            $decoded = json_decode($row['value'], true);
            if (is_array($decoded)) $config = knCaNormalize($decoded);
        }
        if ($config === null) {
            $legacy = $this->findLegacyBlock($pdo);
            if ($legacy) { $config = knCaLoad($legacy); $source = 'legacy'; }
            else { $config = knCaNormalize(knCaDefaultConfig()); $source = 'default'; }
        }

        $this->view->render('admin/car-advisor/index', array(
            'title'       => 'Simulateur auto',
            'config'      => $config,
            'source'      => $source,
            'preview_url' => $this->findPreviewUrl($pdo),
            'csrf_token'  => Auth::generateCsrfToken(),
        ), 'admin');
    }

    public function update(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/car-advisor');
        }

        $list = function ($k) { return array_values(isset($_POST[$k]) && is_array($_POST[$k]) ? $_POST[$k] : array()); };
        $map  = function ($k) { return isset($_POST[$k]) && is_array($_POST[$k]) ? $_POST[$k] : array(); };
        $in = array(
            'v'        => 2,
            'formulas' => $list('formulas'),
            'vehicles' => $list('vehicles'),
            'interior' => $list('interior'),
            'exterior' => $list('exterior'),
            'grid'     => $map('grid'),
            'addon_discount' => isset($_POST['addon_discount']) ? (string) $_POST['addon_discount'] : '10',
            'ozone'    => $map('ozone'),
            'txt'      => $map('txt'),
        );
        if (!$in['formulas']) {
            Auth::setFlash('error', 'Il faut au moins une formule.');
            $this->redirect('/' . ADMIN_PATH . '/car-advisor');
        }

        $this->backupOldFormat();
        $config = knCaNormalize($in);
        $json   = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db()->prepare("INSERT INTO kn_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?")
            ->execute(array(self::KEY, $json, $json));

        Auth::setFlash('success', 'Simulateur auto enregistré.');
        $tab = isset($_POST['tab']) ? preg_replace('/[^a-z]/', '', (string) $_POST['tab']) : '';
        $this->redirect('/' . ADMIN_PATH . '/car-advisor' . ($tab ? '#' . $tab : ''));
    }

    /** Garde une copie des réglages de l'ancien simulateur (3 questions, suppléments) avant leur premier remplacement. */
    private function backupOldFormat(): void
    {
        $stmt = $this->db()->prepare("SELECT `value` FROM kn_settings WHERE `key` = ? LIMIT 1");
        $stmt->execute(array(self::KEY));
        $old = $stmt->fetchColumn();
        $cfg = is_string($old) ? json_decode($old, true) : null;
        if (!is_array($cfg) || (isset($cfg['v']) && (int) $cfg['v'] >= 2)) return;
        $this->db()->prepare("INSERT INTO kn_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=`value`")
            ->execute(array(self::KEY . '_v1', $old));
    }

    /** Premier bloc car-advisor d'une page ou d'un article qui contient encore ses propres réglages. */
    private function findLegacyBlock(\PDO $pdo): ?array
    {
        foreach (array('kn_pages', 'kn_posts') as $table) {
            try {
                $rows = $pdo->query("SELECT content FROM $table WHERE content LIKE '%car-advisor%'")->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) { continue; }
            foreach ($rows as $r) {
                $blocks = json_decode((string) $r['content'], true);
                if (!is_array($blocks)) continue;
                foreach ($blocks as $b) {
                    if (is_array($b) && isset($b['type']) && $b['type'] === 'car-advisor' && (!empty($b['formulas']) || !empty($b['extras']))) return $b;
                }
            }
        }
        return null;
    }

    private function findPreviewUrl(\PDO $pdo): string
    {
        try {
            $st = $pdo->query("SELECT slug FROM kn_pages WHERE status = 'published' AND content LIKE '%\"car-advisor\"%' LIMIT 1");
            $slug = $st ? $st->fetchColumn() : false;
            if ($slug !== false && $slug !== null) return '/' . ltrim((string) $slug, '/');
        } catch (\Throwable $e) {}
        return '';
    }
}
