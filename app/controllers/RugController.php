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
        // Liaison active : prix, minimums, remise et zone de la plateforme (les champs cachés les gardent en copie de secours).
        $config = knRugLiveOverlay($config);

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
            'live'        => !empty($config['live']),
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
            'dropoff_discount' => isset($_POST['dropoff_discount']) ? (string) $_POST['dropoff_discount'] : '',
            'zone_postcodes'   => isset($_POST['zone_postcodes']) ? (string) $_POST['zone_postcodes'] : '',
            'slots'     => $arr('slots'),
            'drop_days'      => $arr('drop_days'),
            'drop_lead_days' => isset($_POST['drop_lead_days']) ? (string) $_POST['drop_lead_days'] : '',
            'drop_count'     => isset($_POST['drop_count']) ? (string) $_POST['drop_count'] : '',
            'drop_slots'     => isset($_POST['drop_slots']) ? (string) $_POST['drop_slots'] : '',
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

    /** Admin : aperçu HTML de l'e-mail client avec le texte en cours de saisie (non enregistré). */
    public function mailPreview(): void
    {
        $this->requireLogin();
        $cfg = $this->draftMailConfig();
        $mail = knRugMail($cfg, knRugMailDemo($this->variant()), (new ContactController())->identity($this->db()));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('subject' => $mail['subject'], 'html' => $mail['html']), JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Admin : envoie l'e-mail (texte en cours) avec un exemple à l'adresse qui reçoit les notifications. */
    public function mailTest(): void
    {
        $this->requireLogin();
        header('Content-Type: application/json; charset=utf-8');
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            echo json_encode(array('ok' => false, 'error' => 'Session expirée : rechargez la page.')); exit;
        }
        $pdo = $this->db();
        $contact = new ContactController();
        $id = $contact->identity($pdo);
        if ($id['notify'] === '') {
            echo json_encode(array('ok' => false, 'error' => "Aucune adresse de notification : renseignez-la dans Réglages › Formulaire de contact.")); exit;
        }
        $mail = knRugMail($this->draftMailConfig(), knRugMailDemo($this->variant()), $id);
        $ok = $contact->sendHtmlMail($pdo, $id['notify'], '[Test] ' . $mail['subject'], $mail['html'], $mail['text']);
        echo json_encode($ok ? array('ok' => true, 'message' => 'E-mail de test envoyé à ' . $id['notify'] . '.') : array('ok' => false, 'error' => "L'envoi a échoué (fonction mail du serveur)."), JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function draftMailConfig(): array
    {
        $cfg = knRugLoad();
        $sfx = $this->variant() === 'atelier' ? '_atelier' : '';
        foreach (array('mail_subject', 'mail_body') as $k) {
            if (isset($_POST[$k]) && trim((string) $_POST[$k]) !== '') $cfg['txt'][$k . $sfx] = knRugStr((string) $_POST[$k], $k === 'mail_body' ? 5000 : 1200);
        }
        return $cfg;
    }

    private function variant(): string
    {
        return isset($_POST['variant']) && $_POST['variant'] === 'atelier' ? 'atelier' : 'home';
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
        $mode = isset($_GET['mode']) && $_GET['mode'] === 'atelier' ? 'atelier' : 'home';
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');

        // Plateforme de réservation branchée : prix et passages viennent d'elle.
        $pdo = $this->db();
        if (\App\Core\BookingApi::enabled($pdo)) {
            $live = $this->liveQuote($pdo, $rugs, $mode, $failure);
            if ($live !== null) { echo json_encode($live, JSON_UNESCAPED_UNICODE); exit; }
        }
        $q = knRugQuote(knRugLoad(), $rugs, $mode);
        echo json_encode(array('lines' => $q['lines'], 'multi' => $q['multi'], 'total' => $q['total'], 'm2' => $q['m2'], 'min_applied' => $q['min_applied'], 'discount' => $q['discount'],
            'live' => false, 'offline' => \App\Core\BookingApi::enabled($pdo), 'platform_status' => isset($failure) ? $failure : null));
        exit;
    }

    /**
     * Prix et passages disponibles depuis la plateforme. null = plateforme injoignable (repli sur la grille du site).
     * Passages regroupés par jour : [{date, dow, d, m, slots: [{v, l}]}] ; v = « t:<tournée> » (domicile) ou « s:<date>|<de>|<à> » (atelier).
     */
    private function liveQuote(\PDO $pdo, array $rugs, string $mode, ?int &$failure = null): ?array
    {
        $valid = array();
        foreach ($rugs as $r) if ($r[0] >= 20 && $r[1] >= 20 && $r[0] <= 2000 && $r[1] <= 2000) $valid[] = $r[0] . 'x' . $r[1];
        if (!$valid) return array('live' => true, 'lines' => array(), 'multi' => 0, 'total' => 0, 'm2' => 0, 'min_applied' => false, 'discount' => 0, 'in_zone' => true, 'days' => array(), 'need_address' => false);
        $g = function ($k, $max) { return isset($_GET[$k]) ? mb_substr(trim((string) $_GET[$k]), 0, $max) : ''; };
        $q = array('mode' => $mode, 'rugs' => implode(',', $valid));
        $needAddress = false;
        if ($mode === 'home') {
            $q += array('street' => $g('street', 150), 'number' => $g('number', 20), 'postal_code' => $g('postal_code', 10), 'city' => $g('city', 100));
            $needAddress = !preg_match('/^\d{4}$/', $q['postal_code']) || $q['street'] === '';
            if ($needAddress) $q['postal_code'] = $q['street'] = $q['number'] = $q['city'] = '';
        }
        $res = \App\Core\BookingApi::get($pdo, '/tapis/creneaux', $q);
        if ($res['status'] !== 200 || !isset($res['data']['quote'])) { $failure = $res['status']; return null; }
        $qt = $res['data']['quote'];
        $days = array();
        foreach ((array) ($res['data']['slots'] ?? array()) as $s) {
            $date = (string) ($s['date'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) continue;
            $from = substr((string) ($s['from'] ?? ''), 0, 5); $to = substr((string) ($s['to'] ?? ''), 0, 5);
            $v = ($s['type'] ?? '') === 'tour' ? 't:' . (int) $s['tour_id'] : 's:' . $date . '|' . $from . '|' . $to;
            if (!isset($days[$date])) {
                $ts = strtotime($date);
                $days[$date] = array('date' => $date, 'dow' => knRugDayName((int) date('N', $ts), true), 'd' => (int) date('j', $ts), 'm' => knRugMonth((int) date('n', $ts), true),
                    'long' => ucfirst(knRugDayName((int) date('N', $ts))) . ' ' . (int) date('j', $ts) . ' ' . knRugMonth((int) date('n', $ts)), 'slots' => array());
            }
            $hm = function ($t) { return ltrim(substr($t, 0, 2), '0') . 'h' . substr($t, 3, 2); };
            $days[$date]['slots'][] = array('v' => $v, 'l' => $hm($from) . ' – ' . $hm($to));
        }
        return array(
            'live' => true,
            'lines' => array_map(function ($c) { return round((int) $c / 100, 2); }, (array) ($qt['lines'] ?? array())),
            'multi' => round((int) ($qt['multi'] ?? 0) / 100, 2),
            'total' => round((int) ($qt['total'] ?? 0) / 100, 2),
            'm2' => (float) ($qt['m2'] ?? 0),
            'min_applied' => (int) ($qt['minimum'] ?? 0) > 0,
            'discount' => round((int) ($qt['discount'] ?? 0) / 100, 2),
            'in_zone' => !empty($res['data']['in_zone']),
            'need_address' => $needAddress,
            'reason' => isset($res['data']['reason']) ? (string) $res['data']['reason'] : null, // pourquoi aucune date (aide au diagnostic)
            'days' => array_values($days),
        );
    }
}
