<?php
// Changement de mot de passe depuis « Mon compte » (comme delete-user.php : action sans vue, POST + jeton CSRF, puis retour sur « account »).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AccountController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $msg = (new AccountController())->changePassword((int) $me['id'], (string) ($_POST['current'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm'] ?? ''));
            if ($msg) flash('err', $msg);
            else { session_regenerate_id(true); flash('ok', 'Mot de passe modifié.'); }
        } catch (PDOException $e) {
            flash('err', 'Modification impossible (base de données).');
        }
    }
}
redirect('account');
