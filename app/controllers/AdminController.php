<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

class AdminController extends BaseController
{
    public function dashboard(): void
    {
        $this->requireLogin();
        $pdo = $this->db();
        $stats = [
            'pages'    => $pdo->query("SELECT COUNT(*) FROM kn_pages WHERE status = 'published'")->fetchColumn(),
            'posts'    => $pdo->query("SELECT COUNT(*) FROM kn_posts WHERE status = 'published'")->fetchColumn(),
            'projects' => $pdo->query("SELECT COUNT(*) FROM kn_projects WHERE status = 'published'")->fetchColumn(),
        ];
        $stats['errors404'] = \App\Core\NotFoundLog::summary($pdo);
        $stats['logins'] = Auth::recentAttempts(8);
        // Messages pas encore arrivés sur la plateforme : on réessaie à l'ouverture de l'admin.
        ContactController::retryPending($pdo, 5);
        $stats['push'] = ContactController::pushSummary($pdo);
        try {
            $stats['old_messages'] = (int) $pdo->query("SELECT COUNT(*) FROM kn_contact_messages WHERE status = 'new' AND push_status IS NULL")->fetchColumn();
        } catch (\Throwable $e) {
            $stats['old_messages'] = 0;
        }
        // Simulateur canapé retiré de l'admin : pages qui contiennent encore le bloc.
        try {
            $stats['sofa_pages'] = $pdo->query("SELECT id, title, slug, status FROM kn_pages WHERE content LIKE '%\"sofa-simulator\"%' ORDER BY title")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $stats['sofa_pages'] = array();
        }
        $stats['home'] = $this->homeData($pdo);
        $this->view->render('admin/dashboard', ['title' => 'Accueil', 'stats' => $stats], 'admin');
    }

    /** Données de l'accueil : brouillons, contenu récent, santé du site, liaison plateforme. */
    private function homeData(\PDO $pdo): array
    {
        $one = function (string $sql) use ($pdo) {
            try { return $pdo->query($sql)->fetchColumn(); } catch (\Throwable $e) { return 0; }
        };
        $mail = (string) ($_SESSION['user_email'] ?? '');
        $first = preg_split('/[._+\-]/', (string) strstr($mail . '@', '@', true))[0] ?? '';
        $home = array(
            'name'          => $first !== '' && !preg_match('/^(admin|info|contact|hello|bonjour|demo|web|site)$/i', $first) ? ucfirst(strtolower($first)) : '',
            'drafts'        => (int) $one("SELECT COUNT(*) FROM kn_pages WHERE status <> 'published'"),
            'no_meta'       => (int) $one("SELECT COUNT(*) FROM kn_pages WHERE status = 'published' AND (meta_description IS NULL OR TRIM(meta_description) = '')"),
            'no_alt'        => (int) $one("SELECT COUNT(*) FROM kn_media WHERE mime_type LIKE 'image/%' AND (alt IS NULL OR TRIM(alt) = '')"),
            'maintenance'   => (string) $one("SELECT `value` FROM kn_settings WHERE `key` = 'maintenance_mode'") === '1',
            'noindex'       => stripos((string) $one("SELECT `value` FROM kn_settings WHERE `key` = 'robots_global'"), 'noindex') !== false,
            'booking'       => \App\Core\BookingApi::enabled($pdo),
            'booking_admin' => '',
            'recent'        => array(),
        );
        if ($home['booking']) {
            try { $home['booking_admin'] = ContactController::platformAdminUrl($pdo); } catch (\Throwable $e) {}
        }
        try {
            $home['recent'] = $pdo->query(
                "(SELECT 'page' AS kind, id, title, status, updated_at FROM kn_pages ORDER BY updated_at DESC LIMIT 5)
                 UNION ALL (SELECT 'post', id, title, status, updated_at FROM kn_posts ORDER BY updated_at DESC LIMIT 5)
                 UNION ALL (SELECT 'project', id, title, status, updated_at FROM kn_projects ORDER BY updated_at DESC LIMIT 5)
                 ORDER BY updated_at DESC LIMIT 6"
            )->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}
        return $home;
    }

    public function loginForm(): void
    {
        if (Auth::isLoggedIn()) {
            $this->redirect('/' . ADMIN_PATH);
        }
        $csrfToken = Auth::generateCsrfToken();
        $this->view->render('admin/login', ['title' => 'Connexion', 'csrf_token' => $csrfToken], 'admin');
    }

    public function loginPost(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!Auth::verifyCsrfToken($token)) {
            $this->redirect('/' . ADMIN_PATH . '/login');
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (Auth::login($email, $password)) {
            $this->redirect('/' . ADMIN_PATH);
        }

        $csrfToken = Auth::generateCsrfToken();
        $this->view->render('admin/login', [
            'title'      => 'Connexion',
            'csrf_token' => $csrfToken,
            'error'      => Auth::$lastError !== '' ? Auth::$lastError : 'Email ou mot de passe incorrect.',
        ], 'admin');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/' . ADMIN_PATH . '/login');
    }
}
