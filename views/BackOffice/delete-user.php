<?php
// Suppression d'un utilisateur (comme delete-activite.php chez le prof), mais en POST + jeton CSRF : un simple lien ne peut pas supprimer.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/UserController.php';

$me = requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $userC = new UserController();
            $user  = $userC->getUserById((int) ($_POST['id'] ?? 0));
            if (!$user)                                              flash('err', 'Utilisateur introuvable.');
            elseif ($msg = $userC->deleteError($user, (int) $me['id'])) flash('err', $msg);
            else { $userC->deleteUser((int) $user['id']); flash('ok', 'Utilisateur supprimé.'); }
        } catch (PDOException $e) {
            flash('err', ($e->errorInfo[1] ?? 0) === 1451 ? 'Suppression impossible : cet utilisateur possède des données liées.' : 'Erreur base de données.');
        }
    }
}
redirect('admin-users');
