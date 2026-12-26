<?php
declare(strict_types=1);

namespace App\Controllers;

/**
 * Formulaire de contact public (bloc « contact »).
 * Protections : même origine, jeton CSRF dédié, champ piège, délai minimum
 * signé, limite d'envois par IP, validation stricte, anti injection d'en-têtes.
 */
class ContactController extends BaseController
{
    private const MIN_SECONDS      = 3;
    private const MAX_SECONDS      = 43200;
    private const MAX_PER_IP_HOUR  = 5;
    private const MAX_PER_DAY      = 100;

    // Jeton de session propre au formulaire (distinct du jeton admin).
    public static function token(): string
    {
        if (empty($_SESSION['contact_csrf']) || !is_string($_SESSION['contact_csrf'])) {
            $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['contact_csrf'];
    }

    // Horodatage signé, rendu dans le formulaire pour mesurer le temps de remplissage.
    public static function stamp(): array
    {
        $ts = (string) time();
        return array('ts' => $ts, 'sig' => hash_hmac('sha256', $ts, self::token()));
    }

    // Le déploiement se fait par git sans migration : table créée à la demande.
    public static function ensureTable(\PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `kn_contact_messages` (
              `id` int NOT NULL AUTO_INCREMENT,
              `name` varchar(100) NOT NULL,
              `email` varchar(190) NOT NULL,
              `phone` varchar(30) DEFAULT NULL,
              `subject` varchar(80) DEFAULT NULL,
              `message` text NOT NULL,
              `page_url` varchar(255) DEFAULT NULL,
              `ip_hash` char(64) DEFAULT NULL,
              `mail_sent` tinyint NOT NULL DEFAULT 0,
              `status` enum('new','done') NOT NULL DEFAULT 'new',
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_ip_time` (`ip_hash`,`created_at`),
              KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        // Renvoi vers la plateforme (ajouté sans migration : colonnes créées si absentes).
        static $checked = false;
        if ($checked) return;
        $checked = true;
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `kn_contact_hits` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `ip_hash` char(64) NOT NULL,
              `created_at` datetime NOT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_ip_date` (`ip_hash`, `created_at`),
              KEY `idx_date` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        try {
            $has = $pdo->query("SHOW COLUMNS FROM `kn_contact_messages` LIKE 'push_status'")->fetch();
            if (!$has) {
                $pdo->exec("ALTER TABLE `kn_contact_messages`
                    ADD COLUMN `push_status` varchar(10) DEFAULT NULL,
                    ADD COLUMN `push_path` varchar(40) DEFAULT NULL,
                    ADD COLUMN `push_payload` mediumtext DEFAULT NULL,
                    ADD COLUMN `push_tries` smallint NOT NULL DEFAULT 0,
                    ADD COLUMN `push_error` varchar(255) DEFAULT NULL,
                    ADD COLUMN `push_tried_at` datetime DEFAULT NULL,
                    ADD COLUMN `pushed_at` datetime DEFAULT NULL,
                    ADD KEY `idx_push` (`push_status`)");
            }
        } catch (\Throwable $e) {
            error_log('[Keepnew] kn_contact_messages : colonnes de renvoi non créées : ' . $e->getMessage());
        }
    }

    /** Demande gardée ici parce que la plateforme n'a pas répondu (renvoyée plus tard). */
    private $pendingPush = null;

    /**
     * Renvoie à la plateforme les messages restés sur le site (plateforme
     * injoignable au moment de l'envoi). Appelé à l'ouverture de l'admin et
     * après chaque envoi du formulaire, au plus toutes les 10 minutes par message.
     *
     * @return int nombre de messages arrivés sur la plateforme
     */
    public static function retryPending(\PDO $pdo, int $limit = 5): int
    {
        if (!\App\Core\BookingApi::enabled($pdo)) return 0;
        self::ensureTable($pdo);
        try {
            $st = $pdo->prepare("SELECT id, push_path, push_payload, push_tries FROM kn_contact_messages
                WHERE push_status = 'pending' AND (push_tried_at IS NULL OR push_tried_at < ?) ORDER BY id ASC LIMIT " . max(1, min(20, $limit)));
            $st->execute(array(date('Y-m-d H:i:s', time() - 600)));
            $rows = $st->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return 0;
        }
        $ok = 0;
        foreach ($rows as $row) {
            $body = json_decode((string) $row['push_payload'], true);
            $path = in_array($row['push_path'], array('/demandes'), true) ? (string) $row['push_path'] : '';
            if (!is_array($body) || $path === '') {
                $pdo->prepare("UPDATE kn_contact_messages SET push_status = 'failed', push_error = ? WHERE id = ?")->execute(array('Contenu illisible', (int) $row['id']));
                continue;
            }
            $res = \App\Core\BookingApi::post($pdo, $path, $body);
            $now = date('Y-m-d H:i:s');
            if ($res['status'] === 201) {
                $pdo->prepare("UPDATE kn_contact_messages SET push_status = 'sent', pushed_at = ?, push_tried_at = ?, push_error = NULL, status = 'done', push_tries = push_tries + 1 WHERE id = ?")
                    ->execute(array($now, $now, (int) $row['id']));
                $ok++;
            } elseif ($res['status'] === 422) {
                $msg = (string) ($res['data']['message'] ?? 'Refusé par la plateforme');
                $pdo->prepare("UPDATE kn_contact_messages SET push_status = 'failed', push_error = ?, push_tried_at = ?, push_tries = push_tries + 1 WHERE id = ?")
                    ->execute(array(mb_substr($msg, 0, 255), $now, (int) $row['id']));
            } else {
                $pdo->prepare("UPDATE kn_contact_messages SET push_error = ?, push_tried_at = ?, push_tries = push_tries + 1 WHERE id = ?")
                    ->execute(array('Plateforme injoignable (code ' . (int) $res['status'] . ')', $now, (int) $row['id']));
            }
        }
        return $ok;
    }

    /**
     * Messages pas encore arrivés sur la plateforme (pour l'alerte de l'accueil).
     *
     * @return array{pending:int, failed:int, oldest:?string}
     */
    public static function pushSummary(\PDO $pdo): array
    {
        try {
            self::ensureTable($pdo);
            $row = $pdo->query("SELECT SUM(push_status = 'pending') AS p, SUM(push_status = 'failed' AND status = 'new') AS f, MIN(CASE WHEN push_status = 'pending' THEN created_at END) AS o FROM kn_contact_messages")->fetch(\PDO::FETCH_ASSOC);
            return array('pending' => (int) ($row['p'] ?? 0), 'failed' => (int) ($row['f'] ?? 0), 'oldest' => $row['o'] ?? null);
        } catch (\Throwable $e) {
            return array('pending' => 0, 'failed' => 0, 'oldest' => null);
        }
    }

    private function wantsJson(): bool
    {
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || strpos($accept, 'application/json') !== false;
    }

    private function host(): string
    {
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
        return strtolower(preg_replace('/:\d+$/', '', $host));
    }

    private function sameOrigin(): bool
    {
        $host = $this->host();
        if ($host === '') return false;
        $src = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : (isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '');
        if ($src === '') return false;
        $h = parse_url($src, PHP_URL_HOST);
        return is_string($h) && strtolower($h) === $host;
    }

    // Retour : JSON si appel AJAX, sinon redirection vers la page d'origine.
    private function reply(bool $ok, array $data, int $status = 200): void
    {
        if ($this->wantsJson()) {
            $this->jsonResponse(array_merge(array('ok' => $ok), $data), $status);
        }
        $back = '/';
        $ref  = isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '';
        if ($ref !== '' && ($h = parse_url($ref, PHP_URL_HOST)) && strtolower((string) $h) === $this->host()) {
            $path  = (string) parse_url($ref, PHP_URL_PATH);
            $back  = ($path !== '' ? $path : '/');
        }
        $this->redirect($back . '?contact=' . ($ok ? 'ok' : 'err') . '#contact');
    }

    const LINK_MESSAGE = "Ce champ ne peut pas contenir de lien ni d'adresse web.";

    /**
     * Lien ou adresse web glissé dans un nom ou une adresse : signe d'un robot
     * (spam). Les .be et .fr ne sont pas visés, pour ne pas gêner un vrai client.
     */
    public static function hasLink(string $value): bool
    {
        return (bool) preg_match('~(?:https?:|ftp:)?//\S|\bwww\.|\]\s*\(|<\s*a[\s>]|\b[\p{L}0-9-]{2,}\.(?:com|net|org|info|biz|io|co|xyz|top|link|click|site|online|shop|store|app|ly|me|ru|cn|tk|ml|ga|cf|gq|live|club|vip|win|bid|loan|work|icu|cyou|buzz|rest|sbs|cfd)\b~iu', $value);
    }

    private function clean(string $value, int $max): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value);
        return trim(mb_substr((string) $value, 0, $max));
    }

    public function send(): void
    {
        if (!$this->sameOrigin()) {
            $this->reply(false, array('error' => 'Requête refusée.'), 403);
        }

        $token = isset($_POST['_token']) ? (string) $_POST['_token'] : '';
        $sess  = isset($_SESSION['contact_csrf']) ? (string) $_SESSION['contact_csrf'] : '';
        if ($sess === '' || !hash_equals($sess, $token)) {
            $this->reply(false, array('error' => 'Session expirée : rechargez la page puis réessayez.'), 403);
        }

        // Robots : champ piège rempli, horodatage falsifié ou envoi trop rapide/trop ancien.
        // Réponse de succès factice : on n'apprend rien aux robots, rien n'est enregistré.
        $ts  = isset($_POST['ts'])  ? (string) $_POST['ts']  : '';
        $sig = isset($_POST['sig']) ? (string) $_POST['sig'] : '';
        $age = ctype_digit($ts) ? time() - (int) $ts : -1;
        $okSig = $sig !== '' && hash_equals(hash_hmac('sha256', $ts, $sess), $sig);
        if (!empty($_POST['website']) || !$okSig || $age < self::MIN_SECONDS || $age > self::MAX_SECONDS) {
            $this->reply(true, array('message' => 'ok'));
        }

        $pdo = $this->db();
        self::ensureTable($pdo);

        $ip     = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        $ipHash = hash('sha256', $ip . '|kn_contact|' . (defined('DB_NAME') ? DB_NAME : ''));

        // Limites d'envoi : comptées sur kn_contact_hits (empreinte d'IP et date seulement), car les
        // demandes arrivées sur la plateforme ne sont plus enregistrées sur le site.
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kn_contact_hits WHERE ip_hash = ? AND created_at >= ?");
        $stmt->execute(array($ipHash, date('Y-m-d H:i:s', time() - 3600)));
        $perIp = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kn_contact_hits WHERE created_at >= ?");
        $stmt->execute(array(date('Y-m-d H:i:s', time() - 86400)));
        $perDay = (int) $stmt->fetchColumn();
        if ($perIp >= self::MAX_PER_IP_HOUR || $perDay >= self::MAX_PER_DAY) {
            $this->reply(false, array('error' => 'Vous avez envoyé plusieurs messages à la suite. Merci de réessayer un peu plus tard, ou appelez-nous directement.'), 429);
        }
        $pdo->prepare("INSERT INTO kn_contact_hits (ip_hash, created_at) VALUES (?, ?)")->execute(array($ipHash, date('Y-m-d H:i:s')));
        if (mt_rand(1, 50) === 1) {
            $pdo->prepare("DELETE FROM kn_contact_hits WHERE created_at < ?")->execute(array(date('Y-m-d H:i:s', time() - 172800)));
        }

        if (isset($_POST['form']) && $_POST['form'] === 'rug') {
            $this->sendRug($pdo, $ipHash);
        }

        $name    = $this->clean(isset($_POST['name']) ? (string) $_POST['name'] : '', 100);
        $email   = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
        $phone   = $this->clean(isset($_POST['phone']) ? (string) $_POST['phone'] : '', 30);
        $subject = $this->clean(isset($_POST['subject']) ? (string) $_POST['subject'] : '', 80);
        $message = isset($_POST['message']) ? trim(str_replace("\0", '', (string) $_POST['message'])) : '';
        $page    = $this->clean(isset($_POST['page']) ? (string) $_POST['page'] : '', 255);

        $form    = isset($_POST['form']) ? (string) $_POST['form'] : '';
        $variant = in_array($form, array('caravan', 'polish'), true);

        $errors = array();
        if (mb_strlen($name) < 2) $errors['name'] = 'Indiquez votre nom.';
        elseif (self::hasLink($name)) $errors['name'] = self::LINK_MESSAGE;
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Indiquez une adresse e-mail valide.';
        if ($phone !== '' && !preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) $errors['phone'] = 'Numéro de téléphone invalide.';
        $len = mb_strlen($message);
        if ($variant) {
            if ($phone === '') $errors['phone'] = 'Indiquez un numéro pour fixer le rendez-vous.';
            $vr = $this->variantRequest($form);
            $errors += $vr['errors'];
        } elseif ($len < 10) {
            $errors['message'] = 'Décrivez votre demande en quelques mots (10 caractères minimum).';
        }
        if ($len > 3000) $errors['message'] = 'Votre message est trop long (3000 caractères maximum).';
        if (empty($_POST['consent'])) $errors['consent'] = 'Merci de cocher la case pour que nous puissions vous répondre.';
        if ($errors) {
            $this->reply(false, array('errors' => $errors, 'error' => 'Merci de vérifier les champs signalés.'), 422);
        }
        if ($subject === '') $subject = 'Autre';

        // Simulateur terrasse et formulaires de devis : demande créée sur la plateforme de réservation.
        // Si elle est injoignable, le message est gardé ici comme avant.
        $photos = array();
        if ($variant) {
            $photos = $this->photosFromUpload();
            $this->sendRequestLive($pdo, 'quote', array('title' => $vr['title'], 'message' => $message, 'details' => $vr['details'],
                'name' => $name, 'email' => $email, 'phone' => $phone, 'city' => $vr['city'], 'page' => $page, 'photos' => $photos,
                'address' => $vr['address'], 'service_slug' => $vr['slugs'], 'service_hint' => $vr['hints']));
            // Plateforme injoignable : message lisible dans « Messages » du site
            $subject = $vr['title'];
            $lines = array();
            foreach ($vr['details'] as $d) $lines[] = $d[0] . ' : ' . $d[1];
            $message = implode("\n", $lines) . ($message !== '' ? "\n\nPrécisions :\n" . $message : '');
        } elseif ($form === 'terrace') {
            $num = function ($k) { return isset($_POST[$k]) && is_numeric($_POST[$k]) ? (float) $_POST[$k] : 0.0; };
            $commune = $this->clean(isset($_POST['commune']) ? (string) $_POST['commune'] : '', 120);
            $m2 = max(0.0, min(100000.0, $num('t_m2')));
            $total = max(0.0, min(1000000.0, $num('t_total')));
            $details = array(
                array('Revêtement', $this->clean(isset($_POST['t_surface']) ? (string) $_POST['t_surface'] : '', 120)),
                array('Superficie', rtrim(rtrim(number_format($m2, 1, ',', ''), '0'), ',') . ' m²'),
                array('Options', $this->clean(isset($_POST['t_options']) ? (string) $_POST['t_options'] : '', 300) ?: 'Aucune'),
                array('Commune', $commune),
                array('Estimation du simulateur', number_format($total, 0, ',', ' ') . ' €' . (!empty($_POST['t_min']) ? ' (tarif minimum)' : '')),
            );
            $extra = isset($_POST['extra']) ? trim(mb_substr(str_replace("\0", '', (string) $_POST['extra']), 0, 1200)) : '';
            $this->sendRequestLive($pdo, 'terrace', array('title' => 'Nettoyage de terrasse', 'message' => $extra, 'details' => $details,
                'name' => $name, 'email' => $email, 'phone' => $phone, 'city' => $commune, 'page' => $page, 'estimate_cents' => (int) round($total * 100)));
        } elseif ($form === 'fleet') {
            // Calculateur d'abonnement flotte : la demande part avec son chiffrage HTVA,
            // la plateforme prépare le devis et l'abonnement à partir de ces prix.
            $fp = $this->fleetPricing(isset($_POST['f_pricing']) && is_string($_POST['f_pricing']) ? $_POST['f_pricing'] : '');
            if ($fp !== null) {
                $this->sendRequestLive($pdo, 'quote', array('title' => 'Abonnement flotte professionnelle', 'message' => '', 'details' => $fp['details'],
                    'name' => $name, 'email' => $email, 'phone' => $phone, 'city' => '', 'page' => $page,
                    'service_slug' => array('keepnew-flotte-pro'), 'pricing' => $fp['pricing']));
            }
        } elseif ($form === 'quote') {
            $commune = $this->clean(isset($_POST['commune']) ? (string) $_POST['commune'] : '', 120);
            $title = $this->clean(isset($_POST['qt']) ? (string) $_POST['qt'] : '', 120);
            $photos = $this->photosFromUpload();
            $details = array(array('Demande', $subject));
            if ($commune !== '') $details[] = array('Commune', $commune);
            $this->sendRequestLive($pdo, 'quote', array('title' => $title !== '' ? $title : $subject, 'message' => $message, 'details' => $details,
                'name' => $name, 'email' => $email, 'phone' => $phone, 'city' => $commune, 'page' => $page, 'photos' => $photos));
            if ($commune !== '') $message = 'Commune : ' . $commune . "\n\n" . $message;
        } else {
            // Formulaire de contact : le message arrive dans Demandes (type « Message ») sur la plateforme.
            $this->sendRequestLive($pdo, 'message', array('title' => $subject !== 'Autre' ? $subject : 'Message depuis le site', 'message' => $message,
                'details' => array(array('Sujet', $subject)), 'name' => $name, 'email' => $email, 'phone' => $phone, 'city' => '', 'page' => $page));
        }
        if ($photos) $message .= "\n\n(" . count($photos) . ' photo(s) jointe(s) au formulaire : non conservées ici, demandez-les au client si besoin.)';

        $push = $this->pendingPush;
        $pdo->prepare(
            "INSERT INTO kn_contact_messages (name, email, phone, subject, message, page_url, ip_hash, mail_sent, status, created_at, push_status, push_path, push_payload)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'new', ?, ?, ?, ?)"
        )->execute(array($name, $email, $phone === '' ? null : $phone, $subject, $message, $page === '' ? null : $page, $ipHash, date('Y-m-d H:i:s'),
            $push ? 'pending' : null, $push ? $push['path'] : null, $push ? json_encode($push['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null));
        $id = (int) $pdo->lastInsertId();

        $sent = $this->notify($pdo, $name, $email, $phone, $subject, $message, $page, $push ? 'pending' : '');
        if ($sent) {
            $pdo->prepare("UPDATE kn_contact_messages SET mail_sent = 1 WHERE id = ?")->execute(array($id));
        }

        $this->reply(true, array('message' => 'ok'));
    }

    /**
     * Demande d'enlèvement de tapis (bloc rug-simulator) : prix recalculé côté serveur,
     * jour et créneau vérifiés parmi ceux proposés, engagement de présence obligatoire.
     */
    private function sendRug(\PDO $pdo, string $ipHash): void
    {
        require_once APP_PATH . '/views/blocks/_rug_config.php';
        $cfg = knRugLoad();

        $name    = $this->clean(isset($_POST['name']) ? (string) $_POST['name'] : '', 100);
        $email   = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
        $phone   = $this->clean(isset($_POST['phone']) ? (string) $_POST['phone'] : '', 30);
        $street  = $this->clean(isset($_POST['street']) ? (string) $_POST['street'] : '', 150);
        $number  = $this->clean(isset($_POST['number']) ? (string) $_POST['number'] : '', 20);
        $postal  = $this->clean(isset($_POST['postal_code']) ? (string) $_POST['postal_code'] : '', 10);
        $city    = $this->clean(isset($_POST['city']) ? (string) $_POST['city'] : '', 100);
        $address = isset($_POST['address']) ? $this->clean((string) $_POST['address'], 200)
                 : trim(trim($street . ' ' . $number) . ', ' . trim($postal . ' ' . $city), ', ');
        $notes   = isset($_POST['notes']) ? trim(mb_substr(str_replace("\0", '', (string) $_POST['notes']), 0, 1500)) : '';
        $date    = isset($_POST['date']) ? (string) $_POST['date'] : '';
        $slot    = $this->clean(isset($_POST['slot']) ? (string) $_POST['slot'] : '', 40);
        $dDate   = isset($_POST['drop_date']) ? (string) $_POST['drop_date'] : '';
        $dSlot   = $this->clean(isset($_POST['drop_slot']) ? (string) $_POST['drop_slot'] : '', 40);
        $page    = $this->clean(isset($_POST['page']) ? (string) $_POST['page'] : '', 255);
        $mode    = isset($_POST['mode']) && $_POST['mode'] === 'atelier' && (int) $cfg['dropoff_discount'] > 0 ? 'atelier' : 'home';
        $home    = $mode === 'home';

        $rugs = array();
        foreach (array_slice(explode(',', isset($_POST['rugs']) ? (string) $_POST['rugs'] : ''), 0, 10) as $part) {
            if (preg_match('/^\s*(\d{2,4})\s*x\s*(\d{2,4})\s*$/i', $part, $m) && (int) $m[1] <= 2000 && (int) $m[2] <= 2000) $rugs[] = array((int) $m[1], (int) $m[2]);
        }
        $q = knRugQuote($cfg, $rugs, $mode);

        // Plateforme de réservation branchée : la demande y est créée (prix, passage, e-mail au client).
        // Plateforme injoignable : la demande est gardée ici comme avant (Messages + e-mail), rien n'est perdu.
        $liveWhen = null;
        if (\App\Core\BookingApi::enabled($pdo)) {
            $this->sendRugLive($pdo, compact('name', 'email', 'phone', 'street', 'number', 'postal', 'city', 'notes', 'page', 'mode', 'rugs', 'cfg'));
            $label = $this->clean(isset($_POST['slot_label']) ? (string) $_POST['slot_label'] : '', 120);
            $liveWhen = $label !== '' ? $label . ' (choisi en ligne, à confirmer : plateforme injoignable au moment de la demande)' : 'à convenir par téléphone';
        }

        $errors = array();
        if (!$rugs || $q['total'] <= 0) $errors['rugs'] = 'Indiquez les dimensions de votre tapis.';
        if (mb_strlen($name) < 2) $errors['name'] = 'Indiquez votre nom.';
        elseif (self::hasLink($name)) $errors['name'] = self::LINK_MESSAGE;
        if (self::hasLink($address . ' ' . $street . ' ' . $city)) $errors['address'] = self::LINK_MESSAGE;
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Indiquez une adresse e-mail valide.';
        if (!preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) $errors['phone'] = 'Indiquez un numéro de téléphone.';
        $dates = $home ? knRugDates($cfg) : array();
        $okDate = null;
        if ($home) {
            if (mb_strlen($address) < 8) $errors['address'] = "Indiquez l'adresse d'enlèvement complète.";
            elseif (!knRugInZone($cfg, $address)) $errors['zone'] = $cfg['txt']['zone_out'];
            foreach ($dates as $d) if ($d['date'] === $date) $okDate = $d;
            if ($dates && $liveWhen === null) {
                if ($okDate === null) $errors['date'] = 'Choisissez un jour de passage parmi ceux proposés.';
                elseif (!in_array($slot, $okDate['slots'], true)) $errors['slot'] = 'Choisissez un créneau parmi ceux proposés.';
            }
            if (empty($_POST['engagement'])) $errors['engagement'] = "Cette case est nécessaire pour confirmer l'enlèvement.";
        } else {
            $address = '';
            // Créneau de dépôt à l'atelier (jours et horaires modifiables dans Admin › Simulateur tapis)
            $dropDates = knRugDropDates($cfg);
            foreach ($dropDates as $d) if ($d['date'] === $dDate) $okDate = $d;
            if ($dropDates && $liveWhen === null) {
                if ($okDate === null) $errors['drop_date'] = 'Choisissez un jour de dépôt parmi ceux proposés.';
                elseif (!in_array($dSlot, $okDate['slots'], true)) $errors['drop_slot'] = 'Choisissez un créneau de dépôt.';
            }
            $slot = $dSlot;
        }
        if (empty($_POST['consent'])) $errors['consent'] = 'Merci de cocher la case pour que nous puissions traiter votre demande.';
        if ($errors) {
            $this->reply(false, array('errors' => $errors, 'error' => isset($errors['rugs']) ? $errors['rugs'] : (isset($errors['zone']) ? $errors['zone'] : 'Merci de vérifier les champs signalés.')), 422);
        }

        $lines = array();
        foreach ($rugs as $i => $r) {
            $lines[] = '- Tapis ' . ($i + 1) . ' : ' . min($r) . ' × ' . max($r) . ' cm (' . number_format($r[0] * $r[1] / 10000, 2, ',', '') . ' m²) : ' . $q['lines'][$i] . ' €';
        }
        if ($liveWhen !== null) {
            $okDate = null;
            $when = $liveWhen;
        } elseif ($okDate) {
            $when = knRugWhen($okDate, $slot);
        } elseif (!$home) {
            $when = 'à convenir par téléphone (aucun créneau de dépôt proposé en ligne)';
        } else {
            $when = 'à convenir par téléphone (aucune date proposée en ligne)';
        }
        $eu = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',') . ' €'; };
        $message = ($home ? "DEMANDE D'ENLÈVEMENT DE TAPIS" : "DEMANDE DE NETTOYAGE DE TAPIS (DÉPÔT À L'ATELIER)") . "\n\n"
                 . implode("\n", $lines) . "\n"
                 . ($q['multi'] > 0 ? '- Remise dès le 2e tapis : −' . $eu($q['multi']) . "\n" : '')
                 . ($q['discount'] ? "- Dépôt et retrait à l'atelier : −" . $q['discount'] . " €\n" : '')
                 . 'Total TVAC : ' . $eu($q['total']) . ($q['min_applied'] ? ' (forfait minimum appliqué)' : '') . "\n\n"
                 . 'Mode : ' . ($home ? 'enlèvement et retour à domicile' : "DÉPÔT ET RETRAIT À L'ATELIER (client)") . "\n"
                 . ($home ? 'Adresse : ' . $address . "\n" : '')
                 . ($home ? 'Passage souhaité : ' . $when . "\n\n" : 'Dépôt prévu : ' . $when . "\n\n")
                 . 'Remarques : ' . ($notes !== '' ? $notes : '—')
                 . ($home ? "\n\n" . 'Engagement de présence accepté le ' . date('d/m/Y à H:i') . ' : « ' . $cfg['txt']['engagement'] . ' »' : '');
        $subject = $home ? 'Nettoyage tapis' : 'Nettoyage tapis (dépôt atelier)';

        $pdo->prepare(
            "INSERT INTO kn_contact_messages (name, email, phone, subject, message, page_url, ip_hash, mail_sent, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'new', ?)"
        )->execute(array($name, $email, $phone, $subject, $message, $page === '' ? null : $page, $ipHash, date('Y-m-d H:i:s')));
        $id = (int) $pdo->lastInsertId();

        // Copie structurée pour l'application interne (récupérée via /api/tapis/demandes)
        $rugItems = array();
        foreach ($rugs as $i => $r) $rugItems[] = array('longueur' => max($r), 'largeur' => min($r), 'm2' => round($r[0] * $r[1] / 10000, 2), 'prix' => (int) $q['lines'][$i]);
        ApiController::storeRugRequest($pdo, $id, array(
            'type' => 'tapis', 'nom' => $name, 'telephone' => $phone, 'email' => $email, 'adresse' => $address,
            'mode' => $mode, 'date' => $okDate ? $okDate['date'] : null, 'creneau' => $okDate ? $slot : null,
            'tapis' => $rugItems, 'sous_total' => (int) $q['sum'], 'remise_multi' => (float) $q['multi'], 'remise' => (int) $q['discount'], 'total' => (float) $q['total'],
            'minimum_applique' => (bool) $q['min_applied'], 'remarques' => $notes,
            'engagement' => $home ? array('texte' => $cfg['txt']['engagement'], 'accepte_le' => date('c')) : null,
            'page' => $page,
        ));

        if ($this->notify($pdo, $name, $email, $phone, $subject, $message, $page)) {
            $pdo->prepare("UPDATE kn_contact_messages SET mail_sent = 1 WHERE id = ?")->execute(array($id));
        }

        // E-mail de confirmation au client (texte modifiable dans Admin › Simulateur tapis)
        if ($cfg['txt']['mail_enabled'] === '1') {
            $first = preg_split('/\s+/u', $name);
            $rugLabels = array();
            foreach ($rugs as $i => $r) $rugLabels[] = array(min($r) . ' × ' . max($r) . ' cm (' . number_format($r[0] * $r[1] / 10000, 2, ',', '') . ' m²)', $q['lines'][$i] . ' €');
            if ($q['multi'] > 0) $rugLabels[] = array('Remise dès le 2e tapis', '−' . $eu($q['multi']));
            if ($q['min_applied']) $rugLabels[] = array('Forfait minimum', $eu($q['total'] + $q['discount']));
            if ($q['discount']) $rugLabels[] = array("Dépôt et retrait à l'atelier", '−' . $q['discount'] . ' €');
            $mail = knRugMail($cfg, array(
                'prenom' => $first ? $first[0] : $name, 'nom' => $name, 'rugs' => $rugLabels, 'total' => $eu($q['total']),
                'passage' => $when, 'adresse' => $address, 'telephone' => $phone, 'remarques' => $notes !== '' ? $notes : '—', 'mode' => $mode,
            ), $this->mailIdentity($pdo));
            $this->sendHtmlMail($pdo, $email, $mail['subject'], $mail['html'], $mail['text']);
        }
        $this->reply(true, array('message' => 'ok'));
    }

    /**
     * Demande de tapis créée sur la plateforme de réservation. Répond au navigateur (succès, erreurs de saisie,
     * passage complet) ; revient seulement si la plateforme est injoignable, pour garder la demande ici.
     */
    private function sendRugLive(\PDO $pdo, array $v): void
    {
        $home = $v['mode'] === 'home';
        $errors = array();
        if (!$v['rugs']) $errors['rugs'] = 'Indiquez les dimensions de votre tapis.';
        if (mb_strlen($v['name']) < 2) $errors['name'] = 'Indiquez votre nom.';
        elseif (self::hasLink($v['name'])) $errors['name'] = self::LINK_MESSAGE;
        if ($v['email'] === '' || strlen($v['email']) > 190 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Indiquez une adresse e-mail valide.';
        if (!preg_match('/^[0-9 +().\-]{6,30}$/', $v['phone'])) $errors['phone'] = 'Indiquez un numéro de téléphone.';
        if ($home) {
            if (mb_strlen($v['street']) < 3) $errors['address'] = "Indiquez la rue de l'adresse d'enlèvement.";
            elseif (!preg_match('/^\d{4}$/', $v['postal']) || mb_strlen($v['city']) < 2) $errors['address'] = 'Indiquez le code postal et la commune.';
            elseif (self::hasLink($v['street'] . ' ' . $v['city'])) $errors['address'] = self::LINK_MESSAGE;
            if (empty($_POST['engagement'])) $errors['engagement'] = "Cette case est nécessaire pour confirmer l'enlèvement.";
        }
        if (empty($_POST['consent'])) $errors['consent'] = 'Merci de cocher la case pour que nous puissions traiter votre demande.';
        if ($errors) {
            $this->reply(false, array('errors' => $errors, 'error' => isset($errors['rugs']) ? $errors['rugs'] : 'Merci de vérifier les champs signalés.'), 422);
        }

        $body = array(
            'mode'        => $v['mode'],
            'customer'    => \App\Core\BookingApi::splitName($v['name']) + array('email' => $v['email'], 'phone' => $v['phone']),
            'address'     => $home ? array('street' => $v['street'], 'number' => $v['number'], 'postal_code' => $v['postal'], 'city' => $v['city']) : (object) array(),
            'rugs'        => array_map(function ($r) { return array('length' => max($r), 'width' => min($r)); }, $v['rugs']),
            'notes'       => trim($v['notes'] . ($home ? "\n\nEngagement de présence accepté le " . date('d/m/Y à H:i') . ' : « ' . $v['cfg']['txt']['engagement'] . ' »' : '')),
            'source_page' => $v['page'],
        );
        $slotKey = (string) ($home ? (isset($_POST['slot']) ? $_POST['slot'] : '') : (isset($_POST['drop_slot']) ? $_POST['drop_slot'] : ''));
        if ($home && preg_match('/^t:(\d+)$/', $slotKey, $m)) $body['tour_id'] = (int) $m[1];
        if (!$home && preg_match('/^s:(\d{4}-\d{2}-\d{2})\|(\d{2}:\d{2})\|(\d{2}:\d{2})$/', $slotKey, $m)) $body['slot'] = array('date' => $m[1], 'from' => $m[2], 'to' => $m[3]);

        $res = \App\Core\BookingApi::post($pdo, '/tapis', $body);
        if ($res['status'] === 201) {
            $this->reply(true, array('message' => 'ok', 'manage_url' => (string) ($res['data']['manage_url'] ?? '')));
        }
        if ($res['status'] === 409) {
            $f = $home ? 'slot' : 'drop_slot';
            $this->reply(false, array('errors' => array($f => 'Ce passage vient d\'être complet : choisissez-en un autre.'), 'error' => 'Ce passage vient d\'être complet : choisissez-en un autre.'), 409);
        }
        if ($res['status'] === 422) {
            $errs = \App\Core\BookingApi::mapErrors((array) ($res['data']['errors'] ?? array()), array(
                'customer.first_name' => 'name', 'customer.last_name' => 'name', 'customer.email' => 'email', 'customer.phone' => 'phone',
                'customer' => 'name', 'address' => 'address', 'rugs' => 'rugs', 'tour_id' => 'slot', 'slot' => 'drop_slot', 'zone' => 'zone',
            ));
            $msg = (string) ($res['data']['message'] ?? 'Merci de vérifier les champs signalés.');
            $this->reply(false, array('errors' => $errs, 'error' => $msg), 422);
        }
        // 0 (injoignable), 401 (clé), 503 (tapis fermés), 5xx : on garde la demande sur le site.
    }

    /**
     * Demande « terrasse » ou « devis sur mesure » envoyée à la plateforme.
     * Retourne true si la plateforme l'a enregistrée (la réponse au navigateur est alors faite).
     */
    private function sendRequestLive(\PDO $pdo, string $kind, array $v): bool
    {
        if (!\App\Core\BookingApi::enabled($pdo)) return false;
        $body = array(
            'kind'        => $kind,
            'title'       => $v['title'],
            'message'     => $v['message'],
            'details'     => $v['details'],
            'customer'    => \App\Core\BookingApi::splitName($v['name']) + array('email' => $v['email'], 'phone' => $v['phone']),
            'city'        => $v['city'],
            'source_page' => $v['page'],
        );
        if (!empty($v['estimate_cents'])) $body['estimate_cents'] = (int) $v['estimate_cents'];
        if (!empty($v['address'])) $body['address'] = $v['address'];
        if (!empty($v['service_slug'])) $body['service_slug'] = $v['service_slug'];
        if (!empty($v['service_hint'])) $body['service_hint'] = $v['service_hint'];
        if (!empty($v['photos'])) $body['photos'] = $v['photos'];
        if (!empty($v['pricing'])) $body['pricing'] = $v['pricing'];
        $res = \App\Core\BookingApi::post($pdo, '/demandes', $body);
        if ($res['status'] === 201) {
            if ($kind === 'message') {
                // Copie à l'équipe, comme avant : la réponse se fait depuis la plateforme.
                $this->notify($pdo, $v['name'], $v['email'], $v['phone'], $v['title'], $v['message'], $v['page'], 'sent', (int) ($res['data']['request_id'] ?? 0));
            }
            self::retryPending($pdo, 2);
            $this->reply(true, array('message' => 'ok'));
        }
        if ($res['status'] === 422) {
            $errs = \App\Core\BookingApi::mapErrors((array) ($res['data']['errors'] ?? array()), array(
                'customer.first_name' => 'name', 'customer.last_name' => 'name', 'customer.email' => 'email', 'customer.phone' => 'phone', 'customer' => 'name', 'photos' => 'photos',
            'address.street' => 'street', 'address.postal_code' => 'postal_code', 'address.city' => 'city',
            ), 'message');
            $this->reply(false, array('errors' => $errs, 'error' => (string) ($res['data']['message'] ?? 'Merci de vérifier les champs signalés.')), 422);
        }
        // Injoignable (0), clé refusée (401), indisponible (503), 5xx : gardé ici et renvoyé plus tard (sans les photos).
        unset($body['photos']);
        if (!empty($v['photos'])) $body['message'] = trim((string) $body['message'] . "\n\n(" . count($v['photos']) . ' photo(s) envoyée(s) avec le formulaire : non transmises, demandez-les au client si besoin.)');
        $this->pendingPush = array('path' => '/demandes', 'body' => $body);
        return false;
    }

    /**
     * Formulaires de devis dédiés (bloc Contact) : camping-car / caravane et polissage.
     * Vérifie les choix et prépare l'intitulé, le tableau de détails et le service visé sur la plateforme.
     */
    /**
     * Chiffrage envoyé par le calculateur flotte, borné et relu : détails lisibles
     * pour la demande + prix structurés (HTVA, en centimes) pour la plateforme.
     */
    private function fleetPricing(string $json): ?array
    {
        $raw = json_decode($json, true);
        if (!is_array($raw) || !isset($raw['vehicles']) || !is_array($raw['vehicles'])) return null;
        $vehicles = array();
        foreach (array_slice($raw['vehicles'], 0, 12) as $v) {
            if (!is_array($v)) continue;
            $label = $this->clean(isset($v['label']) && is_scalar($v['label']) ? (string) $v['label'] : '', 80);
            $qty = max(0, min(500, (int) ($v['qty'] ?? 0)));
            $unit = max(0, min(1000000, (int) ($v['unit_cents'] ?? 0)));
            if ($label !== '' && $qty > 0) $vehicles[] = array('label' => $label, 'qty' => $qty, 'unit_cents' => $unit);
        }
        if (!$vehicles) return null;
        $pct = function ($v) { return max(0.0, min(90.0, round((float) $v, 2))); };
        $txt = function ($k) use ($raw) { return $this->clean(isset($raw[$k]) && is_scalar($raw[$k]) ? (string) $raw[$k] : '', 80); };
        $p = array(
            'type' => 'fleet', 'vehicles' => $vehicles,
            'per_month' => max(1, min(31, (int) ($raw['per_month'] ?? 1))), 'freq_label' => $txt('freq_label'),
            'months' => max(1, min(60, (int) ($raw['months'] ?? 12))), 'eng_label' => $txt('eng_label'),
            'eng_pct' => $pct($raw['eng_pct'] ?? 0), 'fleet_pct' => $pct($raw['fleet_pct'] ?? 0),
            'fleet_threshold' => max(0, min(500, (int) ($raw['fleet_threshold'] ?? 0))),
        );
        $count = 0; $base = 0;
        foreach ($vehicles as $v) { $count += $v['qty']; $base += $v['qty'] * $v['unit_cents']; }
        $fleet = $count >= $p['fleet_threshold'] ? $p['fleet_pct'] : 0.0;
        $perPass = (int) round(round($base * (1 - $fleet / 100)) * (1 - $p['eng_pct'] / 100));
        $eur = function ($c) { return number_format($c / 100, 2, ',', ' ') . ' € HTVA'; };
        $list = array();
        foreach ($vehicles as $v) $list[] = $v['qty'] . ' × ' . $v['label'] . ' (' . $eur($v['unit_cents']) . ')';
        $details = array(
            array('Flotte', implode(', ', $list)),
            array('Fréquence', $p['freq_label']),
            array('Engagement', $p['eng_label'] . ($p['eng_pct'] > 0 ? ' (−' . str_replace('.', ',', (string) $p['eng_pct']) . ' %)' : '')),
            array('Remise flotte', $fleet > 0 ? '−' . str_replace('.', ',', (string) $fleet) . ' %' : 'aucune'),
            array('Prix par passage', $eur($perPass)),
            array('Par mois', $eur($perPass * $p['per_month'])),
            array('Total sur ' . $p['months'] . ' mois', $eur($perPass * $p['per_month'] * $p['months'])),
        );
        return array('details' => $details, 'pricing' => $p);
    }

    private function variantRequest(string $form): array
    {
        $p = function ($k, $max = 120) { return $this->clean(isset($_POST[$k]) && is_scalar($_POST[$k]) ? (string) $_POST[$k] : '', $max); };
        $pick = function ($k, array $allowed) use ($p) { $v = $p($k); return in_array($v, $allowed, true) ? $v : ''; };
        $many = function ($k, $max = 12) {
            $out = array();
            foreach (isset($_POST[$k]) && is_array($_POST[$k]) ? $_POST[$k] : array() as $v) {
                $v = $this->clean(is_scalar($v) ? (string) $v : '', 60);
                if ($v !== '' && !in_array($v, $out, true)) $out[] = $v;
                if (count($out) >= $max) break;
            }
            return $out;
        };
        $errors = array();

        if ($form === 'caravan') {
            $type    = $pick('cv_type', array('Caravane', 'Camping-car', 'Van aménagé'));
            $length  = $pick('cv_length', array('moins de 6 m', '6 à 7 m', '7 à 8 m', 'plus de 8 m'));
            $service = $pick('cv_service', array('Extérieur', 'Intérieur', 'Complet'));
            $options = $many('cv_options');
            $street  = $p('street', 150);
            $postal  = $p('postal_code', 10);
            $city    = $p('city', 120);
            if ($type === '') $errors['cv_type'] = 'Choisissez le type de véhicule.';
            if ($length === '') $errors['cv_length'] = 'Choisissez la longueur approximative.';
            if ($service === '') $errors['cv_service'] = 'Choisissez la prestation.';
            if (mb_strlen($street) < 3) $errors['street'] = 'Indiquez la rue et le numéro.';
            elseif (self::hasLink($street)) $errors['street'] = self::LINK_MESSAGE;
            if (!preg_match('/^\d{4}$/', $postal)) $errors['postal_code'] = 'Code postal à 4 chiffres.';
            if (mb_strlen($city) < 2) $errors['city'] = 'Indiquez la commune.';
            elseif (self::hasLink($city)) $errors['city'] = self::LINK_MESSAGE;
            $details = array(
                array('Véhicule', $type),
                array('Longueur', $length),
                array('Prestation', $service),
            );
            if ($options) $details[] = array('Options', implode(', ', $options));
            $details[] = array('Lieu', trim($street . ', ' . $postal . ' ' . $city, ', '));
            $details[] = array('Eau sur place', !empty($_POST['cv_water']) ? 'Oui' : 'Non');
            $details[] = array('Prise électrique', !empty($_POST['cv_power']) ? 'Oui' : 'Non');
            // « Rue Exemple 12 » : le numéro est séparé de la rue pour la fiche client de la plateforme
            $number = '';
            if (preg_match('/^(.*?)[\s,]+(\d+[A-Za-z]?(?:\s*(?:bte|boîte|bus|\/)\s*\w+)?)$/u', $street, $m)) { $street = trim($m[1]); $number = trim($m[2]); }
            return array(
                'errors'  => $errors,
                'title'   => implode(' · ', array_filter(array($type ?: 'Camping-car', $length, $service))),
                'details' => $details,
                'city'    => trim($postal . ' ' . $city),
                'address' => array('street' => $street, 'number' => $number, 'postal_code' => $postal, 'city' => $city),
                'slugs'   => array('keepnew-camping-car'),
                'hints'   => array('camping', 'caravane'),
            );
        }

        $brand   = $p('brand', 60);
        $model   = $p('model', 60);
        $year    = $p('year', 4);
        $color   = $p('color', 60);
        $formula = $pick('po_formula', array('cire', 'ceramique', 'conseil'));
        $states  = array_values(array_intersect($many('po_state'), array('Micro-rayures', 'Rayures', 'Peinture terne', 'Traces')));
        if (mb_strlen($brand) < 2) $errors['brand'] = 'Indiquez la marque.';
        if ($model === '') $errors['model'] = 'Indiquez le modèle.';
        if ($year !== '' && !preg_match('/^(19|20)\d{2}$/', $year)) $errors['year'] = 'Année sur 4 chiffres.';
        if ($formula === '') $errors['po_formula'] = 'Choisissez une formule.';
        $labels = array('cire' => 'Polissage 1 step + cire', 'ceramique' => 'Polissage 1 step + céramique', 'conseil' => 'À conseiller (le client ne sait pas)');
        $vehicle = trim($brand . ' ' . $model);
        $details = array(
            array('Véhicule', $vehicle . ($year !== '' ? ' (' . $year . ')' : '')),
            array('Couleur', $color !== '' ? $color : 'Non précisée'),
            array('Formule', $formula !== '' ? $labels[$formula] : ''),
            array('État de la peinture', $states ? implode(', ', $states) : 'Non précisé'),
            array('Lieu', 'Atelier (dépôt par le client)'),
        );
        $slugs = $formula === 'ceramique' ? array('keepnew-polissage-ceramique', 'keepnew-polissage-cire') : array('keepnew-polissage-cire', 'keepnew-polissage-ceramique');
        return array(
            'errors'  => $errors,
            'title'   => implode(' · ', array_filter(array('Polissage', $vehicle, $color))),
            'details' => $details,
            'city'    => '',
            'address' => array(),
            'slugs'   => $slugs,
            'hints'   => array($formula === 'ceramique' ? 'céramique' : 'polissage', 'polissage'),
        );
    }

    /** Photos jointes (photos[]) : 5 au plus, images de 8 Mo maximum, encodées pour l'API. */
    private function photosFromUpload(): array
    {
        if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name'])) return array();
        $out = array();
        $fi = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
        foreach ($_FILES['photos']['name'] as $i => $n) {
            if (count($out) >= 5) break;
            if ((int) $_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
            $tmp = (string) $_FILES['photos']['tmp_name'][$i];
            if (!is_uploaded_file($tmp) || filesize($tmp) > 8 * 1024 * 1024) continue;
            $mime = $fi ? (string) finfo_file($fi, $tmp) : '';
            if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'), true)) continue;
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $n);
            $out[] = array('name' => $name !== '' ? $name : 'photo-' . ($i + 1) . '.jpg', 'data' => base64_encode((string) file_get_contents($tmp)));
        }
        return $out;
    }

    /** Nom du site, adresse d'expédition et adresse de réponse (celle qui reçoit les notifications). */
    private function mailIdentity(\PDO $pdo): array
    {
        $set = array();
        try {
            foreach ($pdo->query("SELECT `key`, `value` FROM kn_settings WHERE `key` IN ('contact_notify_email','contact_from_email','site_name','footer_phone')")->fetchAll(\PDO::FETCH_ASSOC) as $r) $set[$r['key']] = (string) $r['value'];
        } catch (\Throwable $e) {}
        $site = isset($set['site_name']) && $set['site_name'] !== '' ? $set['site_name'] : 'Keepnew';
        $site = trim(preg_replace('/[\x00-\x1F\x7F"<>]+/u', ' ', $site));
        $from = isset($set['contact_from_email']) ? trim($set['contact_from_email']) : '';
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $h = preg_replace('/[^a-z0-9.\-]/', '', $this->host());
            $from = 'no-reply@' . ($h !== '' ? $h : 'localhost');
        }
        $to = isset($set['contact_notify_email']) ? trim($set['contact_notify_email']) : '';
        $host = preg_replace('/[^a-z0-9.\-]/', '', $this->host());
        return array('site' => $site, 'from' => $from, 'notify' => filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : '',
            'phone' => isset($set['footer_phone']) ? trim($set['footer_phone']) : '', 'url' => $host !== '' ? 'https://' . $host : '');
    }

    /** E-mail HTML avec version texte (multipart/alternative). */
    public function sendHtmlMail(\PDO $pdo, string $to, string $subject, string $html, string $text): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
        $id = $this->mailIdentity($pdo);
        $subject = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $subject));
        $boundary = 'kn_' . bin2hex(random_bytes(12));
        $headers = array(
            'From: ' . mb_encode_mimeheader($id['site'], 'UTF-8', 'B', "\r\n") . ' <' . $id['from'] . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: Keepnew-contact',
        );
        if ($id['notify'] !== '') $headers[] = 'Reply-To: ' . $id['notify'];
        $nl = function ($t) { return str_replace(array("\r\n", "\r", "\n"), "\r\n", $t); };
        $body = '--' . $boundary . "\r\n" . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($nl($text)))
              . '--' . $boundary . "\r\n" . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($html))
              . '--' . $boundary . "--\r\n";
        return (bool) @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n"), $body, implode("\r\n", $headers));
    }

    /** « https://booking.keepnew.be/api/site » → « https://booking.keepnew.be ». */
    public static function platformAdminUrl(\PDO $pdo): string
    {
        $c = \App\Core\BookingApi::config($pdo);
        return (string) preg_replace('#/api/site$#', '', (string) $c['url']);
    }

    /** Identité d'envoi, réutilisée par l'admin (aperçu et e-mail de test). */
    public function identity(\PDO $pdo): array { return $this->mailIdentity($pdo); }

    private function notify(\PDO $pdo, string $name, string $email, string $phone, string $subject, string $message, string $page, string $platform = '', int $requestId = 0): bool
    {
        try {
            $rows = $pdo->query("SELECT `key`, `value` FROM kn_settings WHERE `key` IN ('contact_notify_email','contact_from_email','site_name')")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return false;
        }
        $set = array();
        foreach ($rows as $r) $set[$r['key']] = (string) $r['value'];

        $to = isset($set['contact_notify_email']) ? trim($set['contact_notify_email']) : '';
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

        $site = isset($set['site_name']) && $set['site_name'] !== '' ? $set['site_name'] : 'Keepnew';
        $site = trim(preg_replace('/[\x00-\x1F\x7F"<>]+/u', ' ', $site));
        $from = isset($set['contact_from_email']) ? trim($set['contact_from_email']) : '';
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $h = preg_replace('/[^a-z0-9.\-]/', '', $this->host());
            $from = 'no-reply@' . ($h !== '' ? $h : 'localhost');
        }

        $subjectLine = mb_encode_mimeheader('[' . $site . '] Nouveau message : ' . $subject, 'UTF-8', 'B', "\r\n");
        $headers = array(
            'From: ' . mb_encode_mimeheader($site, 'UTF-8', 'B', "\r\n") . ' <' . $from . '>',
            'Reply-To: ' . $email,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: Keepnew-contact',
        );
        $body = "Nouveau message reçu via le formulaire de contact\r\n\r\n"
              . 'Nom : ' . $name . "\r\n"
              . 'E-mail : ' . $email . "\r\n"
              . 'Téléphone : ' . ($phone !== '' ? $phone : '—') . "\r\n"
              . 'Sujet : ' . $subject . "\r\n"
              . 'Page : ' . ($page !== '' ? $page : '—') . "\r\n\r\n"
              . str_replace(array("\r\n", "\r"), "\n", $message) . "\r\n\r\n"
              . "—\r\n" . ($platform === 'sent'
                  ? "Ce message est dans l'app booking (Demandes) : répondez de préférence depuis la plateforme, pour garder le suivi."
                      . ($requestId > 0 && ($base = self::platformAdminUrl($pdo)) !== '' ? "\r\n" . $base . '/admin/demande/' . $requestId : '')
                  : ($platform === 'pending'
                      ? "La plateforme ne répondait pas : le site le lui renverra automatiquement. Vous pouvez aussi répondre directement à cet e-mail."
                      : "Vous pouvez répondre directement à cet e-mail."));

        return (bool) @mail($to, $subjectLine, $body, implode("\r\n", $headers));
    }
}
