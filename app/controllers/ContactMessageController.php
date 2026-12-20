<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

/**
 * Messages du formulaire de contact restés sur le site : ils arrivent normalement
 * dans l'app booking (Demandes) ; ici ne restent que ceux en attente d'envoi
 * (plateforme injoignable) et les anciens messages. Page hors menu, ouverte
 * depuis l'alerte de l'accueil.
 */
class ContactMessageController extends BaseController
{
    public function index(): void
    {
        $this->requireLogin();
        $pdo = $this->db();
        ContactController::ensureTable($pdo);
        ContactController::retryPending($pdo, 5);
        $messages = $pdo->query(
            "SELECT id, name, email, phone, subject, message, page_url, mail_sent, status, created_at,
                    push_status, push_tries, push_error, pushed_at
             FROM kn_contact_messages ORDER BY (push_status IN ('pending','failed')) DESC, (status = 'new') DESC, created_at DESC, id DESC LIMIT 300"
        )->fetchAll(\PDO::FETCH_ASSOC);
        $this->view->render('admin/messages/index', [
            'title'      => 'Messages',
            'messages'   => $messages,
            'synced'     => ApiController::syncedMessageIds($pdo),
            'push'       => ContactController::pushSummary($pdo),
            'csrf_token' => Auth::generateCsrfToken(),
        ], 'admin');
    }

    private function guard(): void
    {
        $this->requireLogin();
        if (!Auth::verifyCsrfToken(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '')) {
            Auth::setFlash('error', 'Token CSRF invalide.');
            $this->redirect('/' . ADMIN_PATH . '/messages');
        }
    }

    public function status(string $id): void
    {
        $this->guard();
        $status = isset($_POST['status']) && $_POST['status'] === 'new' ? 'new' : 'done';
        $this->db()->prepare("UPDATE kn_contact_messages SET status = ? WHERE id = ?")->execute(array($status, (int) $id));
        $this->redirect('/' . ADMIN_PATH . '/messages');
    }

    /** « Réessayer maintenant » : renvoie tout de suite les messages en attente (et ceux refusés, après correction). */
    public function retry(): void
    {
        $this->guard();
        $pdo = $this->db();
        ContactController::ensureTable($pdo);
        $pdo->exec("UPDATE kn_contact_messages SET push_status = 'pending', push_tried_at = NULL WHERE push_status IN ('pending','failed')");
        $sent = ContactController::retryPending($pdo, 20);
        $left = ContactController::pushSummary($pdo);
        if ($left['pending'] + $left['failed'] === 0) {
            Auth::setFlash('success', $sent > 0 ? $sent . ' message(s) arrivé(s) sur la plateforme.' : 'Rien en attente.');
        } else {
            Auth::setFlash('error', ($sent > 0 ? $sent . ' message(s) envoyé(s), ' : '') . ($left['pending'] + $left['failed']) . ' toujours en attente : la plateforme ne répond pas ou refuse le message (voir la colonne Statut). Le site réessaiera tout seul.');
        }
        $this->redirect('/' . ADMIN_PATH . '/messages');
    }

    public function delete(string $id): void
    {
        $this->guard();
        $this->db()->prepare("DELETE FROM kn_contact_messages WHERE id = ?")->execute(array((int) $id));
        Auth::setFlash('success', 'Message supprimé.');
        $this->redirect('/' . ADMIN_PATH . '/messages');
    }
}
