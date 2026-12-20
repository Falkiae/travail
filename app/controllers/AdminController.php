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
        $this->view->render('admin/dashboard', ['title' => 'Dashboard', 'stats' => $stats], 'admin');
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
