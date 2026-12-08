<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

/** Mon compte (e-mail, mot de passe) et mot de passe oublié. */
class AccountController extends BaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $this->view->render('admin/account/index', array(
            'title'      => 'Mon compte',
            'email'      => isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '',
            'csrf_token' => Auth::generateCsrfToken(),
        ), 'admin');
    }

    public function update(): void
    {
        $this->requireLogin();
        $back = '/' . ADMIN_PATH . '/account';
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Session expirée, réessayez.');
            $this->redirect($back);
        }
        $uid  = (int) $_SESSION['user_id'];
        $pdo  = $this->db();
        $st   = $pdo->prepare('SELECT id, email, password_hash FROM kn_users WHERE id = ? LIMIT 1');
        $st->execute(array($uid));
        $user = $st->fetch(\PDO::FETCH_ASSOC);
        $current = isset($_POST['current_password']) ? (string) $_POST['current_password'] : '';
        if (!$user || !password_verify($current, $user['password_hash'])) {
            usleep(700000);
            Auth::setFlash('error', 'Mot de passe actuel incorrect : aucune modification enregistrée.');
            $this->redirect($back);
        }

        $email = strtolower(trim(isset($_POST['email']) ? (string) $_POST['email'] : ''));
        $new   = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
        $conf  = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';
        $done  = array();

        if ($email !== '' && $email !== strtolower($user['email'])) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Auth::setFlash('error', 'Adresse e-mail invalide.');
                $this->redirect($back);
            }
            $chk = $pdo->prepare('SELECT COUNT(*) FROM kn_users WHERE email = ? AND id <> ?');
            $chk->execute(array($email, $uid));
            if ((int) $chk->fetchColumn() > 0) {
                Auth::setFlash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
                $this->redirect($back);
            }
            $pdo->prepare('UPDATE kn_users SET email = ? WHERE id = ?')->execute(array($email, $uid));
            $_SESSION['user_email'] = $email;
            $done[] = 'e-mail de connexion modifié';
        }

        if ($new !== '' || $conf !== '') {
            if ($new !== $conf) {
                Auth::setFlash('error', 'Les deux nouveaux mots de passe ne correspondent pas.');
                $this->redirect($back);
            }
            $err = Auth::passwordError($new);
            if ($err !== '') {
                Auth::setFlash('error', $err);
                $this->redirect($back);
            }
            Auth::setPassword($uid, $new);
            Auth::revokeSessions($uid, true);
            $done[] = 'mot de passe modifié (vos autres sessions ont été déconnectées)';
        }

        Auth::setFlash('success', $done ? ucfirst(implode(', ', $done)) . '.' : 'Aucune modification.');
        $this->redirect($back);
    }

    // ── Mot de passe oublié ─────────────────────────────────────
    public function forgotForm(): void
    {
        $this->view->render('admin/account/forgot', array('title' => 'Mot de passe oublié', 'csrf_token' => Auth::generateCsrfToken(), 'sent' => false), 'admin');
    }

    public function forgotPost(): void
    {
        if (Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            $email = trim(isset($_POST['email']) ? (string) $_POST['email'] : '');
            $res = Auth::createResetToken($email);
            if ($res) $this->sendResetMail($res[1], $res[0]);
            else usleep(400000); // même temps de réponse, compte connu ou non
        }
        // Toujours le même message : on ne révèle pas si un compte existe.
        $this->view->render('admin/account/forgot', array('title' => 'Mot de passe oublié', 'csrf_token' => Auth::generateCsrfToken(), 'sent' => true), 'admin');
    }

    public function resetForm(): void
    {
        $token = isset($_GET['t']) ? (string) $_GET['t'] : '';
        header('Referrer-Policy: no-referrer');
        $this->view->render('admin/account/reset', array(
            'title' => 'Nouveau mot de passe', 'token' => $token, 'valid' => Auth::checkResetToken($token) > 0,
            'csrf_token' => Auth::generateCsrfToken(), 'error' => '',
        ), 'admin');
    }

    public function resetPost(): void
    {
        $token = isset($_POST['t']) ? (string) $_POST['t'] : '';
        $uid   = Auth::checkResetToken($token);
        $error = '';
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            $error = 'Session expirée, réessayez.';
        } elseif ($uid > 0) {
            $new  = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
            $conf = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';
            if ($new !== $conf) $error = 'Les deux mots de passe ne correspondent pas.';
            elseif (($e = Auth::passwordError($new)) !== '') $error = $e;
            else {
                Auth::setPassword($uid, $new);
                Auth::consumeResetToken($token);
                Auth::revokeSessions($uid, false);
                Auth::setFlash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
                $this->redirect('/' . ADMIN_PATH . '/login');
            }
        }
        $this->view->render('admin/account/reset', array(
            'title' => 'Nouveau mot de passe', 'token' => $token, 'valid' => $uid > 0,
            'csrf_token' => Auth::generateCsrfToken(), 'error' => $error,
        ), 'admin');
    }

    private function sendResetMail(string $to, string $token): void
    {
        $host = strtolower(preg_replace('/[^a-z0-9.\-:]/i', '', isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost'));
        $link = 'https://' . $host . '/' . ADMIN_PATH . '/reset?t=' . $token;
        $from = '';
        try {
            $st = $this->db()->prepare("SELECT `value` FROM kn_settings WHERE `key` = 'contact_from_email' LIMIT 1");
            $st->execute();
            $from = trim((string) $st->fetchColumn());
        } catch (\Throwable $e) {}
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) $from = 'no-reply@' . preg_replace('/:\d+$/', '', $host);
        $body = "Bonjour,\r\n\r\nUne demande de réinitialisation du mot de passe de l'administration Keepnew a été faite pour cette adresse.\r\n\r\n"
              . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 30 minutes, utilisable une seule fois) :\r\n" . $link . "\r\n\r\n"
              . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail : votre mot de passe actuel reste valable.\r\n\r\n"
              . "Demande faite depuis l'adresse IP " . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '?') . ' le ' . date('d/m/Y à H:i') . ".";
        $headers = array('From: Keepnew <' . $from . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit');
        if (!@mail($to, mb_encode_mimeheader('Keepnew : réinitialisation de votre mot de passe', 'UTF-8', 'B', "\r\n"), $body, implode("\r\n", $headers))) {
            error_log('[Keepnew] Envoi de l\'e-mail de réinitialisation impossible.');
        }
    }
}
