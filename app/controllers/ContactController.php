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

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kn_contact_messages WHERE ip_hash = ? AND created_at >= ?");
        $stmt->execute(array($ipHash, date('Y-m-d H:i:s', time() - 3600)));
        $perIp = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM kn_contact_messages WHERE created_at >= ?");
        $stmt->execute(array(date('Y-m-d H:i:s', time() - 86400)));
        $perDay = (int) $stmt->fetchColumn();
        if ($perIp >= self::MAX_PER_IP_HOUR || $perDay >= self::MAX_PER_DAY) {
            $this->reply(false, array('error' => 'Vous avez envoyé plusieurs messages à la suite. Merci de réessayer un peu plus tard, ou appelez-nous directement.'), 429);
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

        $errors = array();
        if (mb_strlen($name) < 2) $errors['name'] = 'Indiquez votre nom.';
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Indiquez une adresse e-mail valide.';
        if ($phone !== '' && !preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) $errors['phone'] = 'Numéro de téléphone invalide.';
        $len = mb_strlen($message);
        if ($len < 10) $errors['message'] = 'Décrivez votre demande en quelques mots (10 caractères minimum).';
        if ($len > 3000) $errors['message'] = 'Votre message est trop long (3000 caractères maximum).';
        if (empty($_POST['consent'])) $errors['consent'] = 'Merci de cocher la case pour que nous puissions vous répondre.';
        if ($errors) {
            $this->reply(false, array('errors' => $errors, 'error' => 'Merci de vérifier les champs signalés.'), 422);
        }
        if ($subject === '') $subject = 'Autre';

        $pdo->prepare(
            "INSERT INTO kn_contact_messages (name, email, phone, subject, message, page_url, ip_hash, mail_sent, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'new', ?)"
        )->execute(array($name, $email, $phone === '' ? null : $phone, $subject, $message, $page === '' ? null : $page, $ipHash, date('Y-m-d H:i:s')));
        $id = (int) $pdo->lastInsertId();

        $sent = $this->notify($pdo, $name, $email, $phone, $subject, $message, $page);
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
        $address = $this->clean(isset($_POST['address']) ? (string) $_POST['address'] : '', 200);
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

        $errors = array();
        if (!$rugs || $q['total'] <= 0) $errors['rugs'] = 'Indiquez les dimensions de votre tapis.';
        if (mb_strlen($name) < 2) $errors['name'] = 'Indiquez votre nom.';
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Indiquez une adresse e-mail valide.';
        if (!preg_match('/^[0-9 +().\-]{6,30}$/', $phone)) $errors['phone'] = 'Indiquez un numéro de téléphone.';
        $dates = $home ? knRugDates($cfg) : array();
        $okDate = null;
        if ($home) {
            if (mb_strlen($address) < 8) $errors['address'] = "Indiquez l'adresse d'enlèvement complète.";
            elseif (!knRugInZone($cfg, $address)) $errors['zone'] = $cfg['txt']['zone_out'];
            foreach ($dates as $d) if ($d['date'] === $date) $okDate = $d;
            if ($dates) {
                if ($okDate === null) $errors['date'] = 'Choisissez un jour de passage parmi ceux proposés.';
                elseif (!in_array($slot, $okDate['slots'], true)) $errors['slot'] = 'Choisissez un créneau parmi ceux proposés.';
            }
            if (empty($_POST['engagement'])) $errors['engagement'] = "Cette case est nécessaire pour confirmer l'enlèvement.";
        } else {
            $address = '';
            // Créneau de dépôt à l'atelier (jours et horaires modifiables dans Admin › Simulateur tapis)
            $dropDates = knRugDropDates($cfg);
            foreach ($dropDates as $d) if ($d['date'] === $dDate) $okDate = $d;
            if ($dropDates) {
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
        if ($okDate) {
            $when = knRugWhen($okDate, $slot);
        } elseif (!$home) {
            $when = 'à convenir par téléphone (aucun créneau de dépôt proposé en ligne)';
        } else {
            $when = 'à convenir par téléphone (aucune date proposée en ligne)';
        }
        $message = ($home ? "DEMANDE D'ENLÈVEMENT DE TAPIS" : "DEMANDE DE NETTOYAGE DE TAPIS (DÉPÔT À L'ATELIER)") . "\n\n"
                 . implode("\n", $lines) . "\n"
                 . ($q['discount'] ? "- Dépôt et retrait à l'atelier : −" . $q['discount'] . " €\n" : '')
                 . 'Total TVAC : ' . $q['total'] . ' €' . ($q['min_applied'] ? ' (forfait minimum appliqué)' : '') . "\n\n"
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
            'tapis' => $rugItems, 'sous_total' => (int) $q['sum'], 'remise' => (int) $q['discount'], 'total' => (int) $q['total'],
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
            if ($q['min_applied']) $rugLabels[] = array('Forfait minimum', ($q['total'] + $q['discount']) . ' €');
            if ($q['discount']) $rugLabels[] = array("Dépôt et retrait à l'atelier", '−' . $q['discount'] . ' €');
            $mail = knRugMail($cfg, array(
                'prenom' => $first ? $first[0] : $name, 'nom' => $name, 'rugs' => $rugLabels, 'total' => $q['total'] . ' €',
                'passage' => $when, 'adresse' => $address, 'telephone' => $phone, 'remarques' => $notes !== '' ? $notes : '—', 'mode' => $mode,
            ), $this->mailIdentity($pdo));
            $this->sendHtmlMail($pdo, $email, $mail['subject'], $mail['html'], $mail['text']);
        }
        $this->reply(true, array('message' => 'ok'));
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

    /** Identité d'envoi, réutilisée par l'admin (aperçu et e-mail de test). */
    public function identity(\PDO $pdo): array { return $this->mailIdentity($pdo); }

    private function notify(\PDO $pdo, string $name, string $email, string $phone, string $subject, string $message, string $page): bool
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
              . "—\r\nVous pouvez répondre directement à cet e-mail. Le message est aussi conservé dans l'admin (Messages).";

        return (bool) @mail($to, $subjectLine, $body, implode("\r\n", $headers));
    }
}
