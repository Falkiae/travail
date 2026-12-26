<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

class SettingsController extends BaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $pdo  = $this->db();
        $stmt = $pdo->query("SELECT `key`, `value` FROM kn_settings");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['key']] = $row['value'];
        }
        $csrfToken = Auth::generateCsrfToken();
        $tokenOnce = isset($_SESSION['app_token_once']) ? (string) $_SESSION['app_token_once'] : '';
        unset($_SESSION['app_token_once']);
        $rugPending = null;
        try {
            ApiController::ensureTable($pdo);
            $rugPending = (int) $pdo->query("SELECT COUNT(*) FROM kn_rug_requests WHERE app_synced_at IS NULL")->fetchColumn();
        } catch (\Throwable $e) {}
        $appRefused = 0;
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM kn_auth_log WHERE email = 'api:app' AND success = 0 AND created_at > ?");
            $st->execute([date('Y-m-d H:i:s', time() - 900)]);
            $appRefused = (int) $st->fetchColumn();
        } catch (\Throwable $e) {}
        $consentStats = ConsentController::stats($pdo);
        $this->view->render('admin/settings/index', [
            'title'       => 'Réglages',
            'consentStats' => $consentStats,
            'settings'    => $settings,
            'csrf_token'  => $csrfToken,
            'token_once'  => $tokenOnce,
            'rug_pending' => $rugPending,
            'app_refused' => $appRefused,
            'api_url'     => $this->baseUrl() . '/api/tapis/demandes',
        ], 'admin');
    }

    public function update(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/settings');
        }

        $pdo = $this->db();

        // Si le Place ID ou la clé API change, le cache d'avis en place (jusqu'à
        // 24h) correspond encore à l'ancienne fiche : on le purge pour que le
        // changement soit visible immédiatement plutôt que dans jusqu'à 24h.
        $reviewKeys = ['google_place_id', 'google_reviews_api_key'];
        $stmt = $pdo->prepare("SELECT `value` FROM kn_settings WHERE `key` = ? LIMIT 1");
        $reviewSettingChanged = false;
        foreach ($reviewKeys as $key) {
            if (!isset($_POST[$key])) continue;
            $stmt->execute([$key]);
            $current = $stmt->fetchColumn();
            if ($current === false) $current = '';
            if (trim((string) $_POST[$key]) !== trim((string) $current)) {
                $reviewSettingChanged = true;
                break;
            }
        }
        if ($reviewSettingChanged) {
            $pdo->exec("DELETE FROM kn_settings WHERE `key` IN ('google_reviews_cache', 'google_reviews_cache_at', 'google_reviews_archive')");
        }

        $allowed = [
            'site_name', 'site_baseline', 'gtm_id',
            'head_custom_code', 'body_custom_code',
            'og_image_default', 'favicon',
            'maintenance_mode', 'maintenance_message', 'robots_global',
            'cookie_banner_enabled', 'cookie_banner_title', 'cookie_banner_text', 'cookie_policy_url',
            'social_linkedin', 'social_twitter', 'social_facebook', 'social_instagram',
            'contact_notify_email', 'contact_from_email', 'whatsapp_number', 'messenger_page',
            'booking_url', 'google_place_id', 'booking_api_url', 'booking_api_key',
            'logo_url', 'logo_light_url', 'logo_rose_url', 'logo_alt',
            'google_reviews_api_key',
            'cache_enabled',
            'footer_tagline', 'footer_phone', 'footer_legal_text', 'footer_company', 'footer_vat', 'footer_address', 'footer_hours', 'footer_show_rating',
            'sticky_cta_enabled', 'sticky_cta_threshold',
            'sticky_cta_phone_label', 'sticky_cta_phone_number', 'sticky_cta_phone_icon',
            'sticky_cta_book_label', 'sticky_cta_book_url', 'sticky_cta_book_icon', 'sticky_cta_mobile_hide',
            'topbar_enabled', 'topbar_left', 'topbar_left_icon', 'topbar_left_url', 'topbar_center', 'topbar_center_icon', 'topbar_center_url',
            'topbar_right', 'topbar_right_icon', 'topbar_right_url', 'topbar_mobile', 'topbar_note', 'topbar_avis',
            'business_type', 'business_email', 'business_street', 'business_postal_code', 'business_city',
            'business_region', 'business_country', 'business_lat', 'business_lng', 'business_price_range',
            'business_opening_hours', 'business_area_served',
        ];

        $checkboxes = ['noindex_all', 'maintenance_mode', 'cookie_banner_enabled', 'cache_enabled', 'sticky_cta_enabled', 'topbar_enabled', 'footer_show_rating'];

        $upsert = $pdo->prepare(
            "INSERT INTO kn_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?"
        );

        foreach ($checkboxes as $key) {
            $value = isset($_POST[$key]) && $_POST[$key] === '1' ? '1' : '0';
            $upsert->execute([$key, $value, $value]);
        }

        // ID GTM : espaces retirés, majuscules ; un format invalide n'est pas enregistré (l'ancien est gardé)
        $gtmError = '';
        if (isset($_POST['gtm_id'])) {
            $gtm = strtoupper(preg_replace('/\s+/', '', (string) $_POST['gtm_id']));
            if ($gtm !== '' && !preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm)) {
                $gtmError = 'ID Google Tag Manager invalide (format attendu : GTM-XXXXXXX) : il n\'a pas été modifié.';
                unset($_POST['gtm_id']);
            } else {
                $_POST['gtm_id'] = $gtm;
            }
        }

        foreach ($allowed as $key) {
            if (in_array($key, $checkboxes, true)) {
                continue;
            }
            $value = isset($_POST[$key]) ? $_POST[$key] : null;
            if ($value !== null) {
                $upsert->execute([$key, $value, $value]);
            }
        }

        if ($gtmError !== '') {
            Auth::setFlash('error', 'Réglages enregistrés, sauf : ' . $gtmError);
        } else {
            Auth::setFlash('success', $reviewSettingChanged
                ? 'Réglages enregistrés. Le cache des avis Google a été vidé suite au changement de Place ID / clé API : les nouveaux avis apparaîtront dès le prochain chargement de la page.'
                : 'Réglages enregistrés.');
        }
        $sec = preg_replace('/[^a-z]/', '', (string) ($_POST['_section'] ?? ''));
        $this->redirect('/' . ADMIN_PATH . '/settings' . ($sec !== '' ? '#' . $sec : ''));
    }

    /** Génère un nouveau jeton pour l'application interne (affiché une seule fois, seule l'empreinte est gardée). */
    public function appToken(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/settings#app-interne');
        }
        $pdo = $this->db();
        // Efface les refus de l'application : lève tout de suite le blocage de 15 minutes
        $unlock = function () use ($pdo) {
            try { $pdo->prepare("DELETE FROM kn_auth_log WHERE email = 'api:app' AND success = 0")->execute(); } catch (\Throwable $e) {}
        };
        if (isset($_POST['unlock'])) {
            $unlock();
            Auth::setFlash('success', "Application débloquée : elle peut réessayer tout de suite (bouton « Enregistrer et tester » dans l'application).");
            $this->redirect('/' . ADMIN_PATH . '/settings#app-interne');
        }
        if (isset($_POST['revoke'])) {
            $pdo->prepare("DELETE FROM kn_settings WHERE `key` IN ('app_api_token_hash', 'app_api_token_hint')")->execute();
            Auth::setFlash('success', "Jeton supprimé : l'application ne peut plus récupérer les demandes.");
            $this->redirect('/' . ADMIN_PATH . '/settings#app-interne');
        }
        $unlock();
        $token = 'kn_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $token);
        $pdo->prepare("INSERT INTO kn_settings (`key`, `value`) VALUES ('app_api_token_hash', ?) ON DUPLICATE KEY UPDATE `value` = ?")->execute([$hash, $hash]);
        $hint = substr($token, -4);
        $pdo->prepare("INSERT INTO kn_settings (`key`, `value`) VALUES ('app_api_token_hint', ?) ON DUPLICATE KEY UPDATE `value` = ?")->execute([$hint, $hint]);
        $_SESSION['app_token_once'] = $token;
        Auth::setFlash('success', "Nouveau jeton créé : copiez-le maintenant dans l'application, il ne sera plus affiché.");
        $this->redirect('/' . ADMIN_PATH . '/settings#app-interne');
    }

    public function clearCache(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/settings');
        }
        $pdo = $this->db();
        $version = (string) time();
        $pdo->prepare("INSERT INTO kn_settings (`key`, `value`) VALUES ('cache_version', ?) ON DUPLICATE KEY UPDATE `value` = ?")
            ->execute([$version, $version]);
        Auth::setFlash('success', 'Cache vidé — les navigateurs re-téléchargeront les fichiers.');
        $this->redirect('/' . ADMIN_PATH . '/settings');
    }

    /**
     * Teste la connexion à l'API Google Places en direct, avec les valeurs
     * du formulaire (pas forcément encore enregistrées) — pour valider une
     * clé API et un Place ID sans attendre l'expiration du cache 24h.
     */
    /** Teste la liaison avec la plateforme de réservation (valeurs du formulaire, ou celles enregistrées). */
    public function testBooking(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            $this->jsonResponse(['ok' => false, 'message' => 'Token CSRF invalide.'], 403);
        }
        $pdo = $this->db();
        $saved = \App\Core\BookingApi::config($pdo);
        $url = trim(isset($_POST['url']) ? (string) $_POST['url'] : '');
        $key = trim(isset($_POST['key']) ? (string) $_POST['key'] : '');
        \App\Core\BookingApi::override($url !== '' ? $url : $saved['url'], $key !== '' ? $key : $saved['key']);
        $cfg = \App\Core\BookingApi::config($pdo);
        if ($cfg['url'] === '') $this->jsonResponse(['ok' => false, 'message' => "Indiquez l'adresse de la plateforme (ex. https://booking.keepnew.be)."]);
        if (strlen($cfg['key']) < 32) $this->jsonResponse(['ok' => false, 'message' => 'Clé de liaison manquante : copiez-la depuis la plateforme (Tapis › Réglages › Liaison avec le site).']);
        if (!function_exists('curl_init')) $this->jsonResponse(['ok' => false, 'message' => "L'extension PHP cURL n'est pas disponible sur cet hébergement."]);
        $res = \App\Core\BookingApi::get($pdo, '/tapis/tarifs');
        switch (true) {
            case $res['status'] === 200:
                // Prix du site rafraîchis tout de suite (copie gardée 10 min sinon).
                try { $pdo->exec("DELETE FROM kn_settings WHERE `key` = 'rug_live_prices'"); } catch (\Throwable $e) {}
                $this->jsonResponse(['ok' => true, 'message' => 'Liaison OK : la plateforme répond' . (empty($res['data']['enabled']) ? ', mais les demandes de tapis ne sont pas encore ouvertes (Tapis › Réglages).' : ' et les demandes de tapis sont ouvertes.'),
                    'details' => $this->bookingStatusLines($pdo)]);
            case $res['status'] === 401:
                $this->jsonResponse(['ok' => false, 'message' => "Clé refusée par la plateforme : recopiez-la depuis Tapis › Réglages, ou vérifiez l'heure du serveur."]);
            case $res['status'] === 503:
                $this->jsonResponse(['ok' => false, 'message' => "La plateforme n'a pas encore de clé de liaison : créez-la dans Tapis › Réglages."]);
            case $res['status'] === 404:
                $this->jsonResponse(['ok' => false, 'message' => "Adresse incorrecte : la plateforme ne connaît pas /api/site (vérifiez l'adresse, ou envoyez la dernière version de la plateforme)."]);
            case $res['status'] === 0:
                $this->jsonResponse(['ok' => false, 'message' => "Plateforme injoignable à cette adresse (nom de domaine, certificat HTTPS ou pare-feu)."]);
            default:
                $this->jsonResponse(['ok' => false, 'message' => 'Réponse inattendue de la plateforme (code ' . $res['status'] . ').']);
        }
    }

    /**
     * Ce que le simulateur tapis peut proposer, d'après la plateforme.
     * @return array{info: string[], warnings: string[]}
     */
    private function bookingStatusLines(\PDO $pdo): array
    {
        $r = \App\Core\BookingApi::get($pdo, '/tapis/etat');
        if ($r['status'] === 404) return array('info' => array(), 'warnings' => array("Envoyez la dernière version de la plateforme pour voir ici les tournées et créneaux proposés."));
        if ($r['status'] !== 200) return array('info' => array(), 'warnings' => array('Détail des créneaux indisponible (code ' . $r['status'] . ').'));
        $d = $r['data'];
        $info = array();
        // Même appel que le simulateur (avec paramètres signés) : vérifie le chemin complet.
        $sim = \App\Core\BookingApi::get($pdo, '/tapis/creneaux', array('mode' => 'atelier', 'rugs' => '200x300'));
        if ($sim['status'] !== 200) {
            $warnSim = 'Appel du simulateur refusé par la plateforme (code ' . $sim['status'] . ($sim['status'] === 401 ? ' : signature refusée sur un appel avec paramètres' : '') . ').';
        } else {
            $info[] = 'Appel du simulateur : OK (' . count((array) ($sim['data']['slots'] ?? array())) . ' créneau(x) de dépôt reçu(s)).';
        }
        if (!empty($d['enabled'])) {
            $n = (int) ($d['open_tours'] ?? 0);
            $info[] = 'Enlèvement à domicile : ' . ($n > 0 ? $n . ' tournée' . ($n > 1 ? 's' : '') . ' ouverte' . ($n > 1 ? 's' : '') . ', prochaine ' . ($d['next_tour'] ?? '') : 'aucune tournée ouverte');
            $n = (int) ($d['drop_slots'] ?? 0);
            $info[] = "Dépôt à l'atelier : " . ($n > 0 ? $n . ' créneau' . ($n > 1 ? 'x' : '') . ', prochain ' . ($d['next_drop'] ?? '') : 'aucun créneau');
        }
        $warn = array_values(array_map('strval', (array) ($d['warnings'] ?? array())));
        if (isset($warnSim)) array_unshift($warn, $warnSim);
        return array('info' => $info, 'warnings' => $warn);
    }

    public function testGoogleReviews(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            $this->jsonResponse(['ok' => false, 'message' => 'Token CSRF invalide.'], 403);
        }

        $api_key  = trim(isset($_POST['api_key']) ? $_POST['api_key'] : '');
        $place_id = trim(isset($_POST['place_id']) ? $_POST['place_id'] : '');

        if ($api_key === '' || $place_id === '') {
            $this->jsonResponse(['ok' => false, 'message' => 'Renseignez la clé API et le Place ID avant de tester.']);
        }

        $url = 'https://maps.googleapis.com/maps/api/place/details/json'
             . '?place_id=' . rawurlencode($place_id)
             . '&fields=reviews,rating,user_ratings_total,name'
             . '&reviews_sort=newest'
             . '&key=' . rawurlencode($api_key)
             . '&language=fr';

        $ctx = stream_context_create([
            'http' => ['timeout' => 8, 'method' => 'GET', 'ignore_errors' => true],
        ]);
        $response = @file_get_contents($url, false, $ctx);

        if ($response === false) {
            $this->jsonResponse(['ok' => false, 'message' => 'Connexion à l\'API Google impossible (réseau ou délai dépassé).']);
        }

        $decoded = json_decode($response, true);
        $status  = is_array($decoded) && isset($decoded['status']) ? $decoded['status'] : 'UNKNOWN';

        if ($status !== 'OK') {
            $hints = [
                'REQUEST_DENIED'   => 'Clé refusée : vérifiez qu\'elle est valide, que l\'API « Places API » (legacy, pas « Places API (New) ») est activée sur ce projet Google Cloud, et qu\'un moyen de facturation y est associé.',
                'INVALID_REQUEST'  => 'Requête invalide : le Place ID semble mal formé.',
                'NOT_FOUND'        => 'Aucun établissement trouvé pour ce Place ID.',
                'OVER_QUERY_LIMIT' => 'Quota de requêtes dépassé pour cette clé API.',
            ];
            $message = isset($decoded['error_message']) && $decoded['error_message']
                ? $decoded['error_message']
                : ($hints[$status] ?? ('Statut inattendu renvoyé par Google : ' . $status));
            $this->jsonResponse(['ok' => false, 'status' => $status, 'message' => $message]);
        }

        $result = isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : [];
        $this->jsonResponse([
            'ok'           => true,
            'status'       => 'OK',
            'name'         => isset($result['name']) ? $result['name'] : '',
            'rating'       => isset($result['rating']) ? $result['rating'] : null,
            'total'        => isset($result['user_ratings_total']) ? $result['user_ratings_total'] : null,
            'review_count' => isset($result['reviews']) && is_array($result['reviews']) ? count($result['reviews']) : 0,
        ]);
    }
}
