<?php
// L'agriculteur ajoute un technicien à SA ferme : e-mail + mot de passe qu'il choisit. Le compte est créé s'il n'existe pas.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';
require_once __DIR__ . '/../../controllers/UserController.php';
require_once __DIR__ . '/../../controllers/RoleController.php';
require_once __DIR__ . '/../../models/User.php';

$me = requireAuth();
$farmId = (int) ($_POST['farm_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $farmC = new FarmController();
            $farm = $farmC->getFarmById($farmId);
            if (!$farm || !$farmC->canManage($farm, $me)) forbidden();
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $userC = new UserController();
            $existing = filter_var($email, FILTER_VALIDATE_EMAIL) ? $userC->getUserByEmail($email) : null;
            if ($msg = $farmC->technicianError($farm, $name, $email, $password, $existing)) {
                flash('err', $msg);
            } else {
                if ($existing) { $techId = (int) $existing['id']; $techName = $existing['name']; }
                else {
                    $role = (new RoleController())->getRoleByName('Technicien');
                    $techName = $name !== '' ? $name : ucfirst(strstr($email, '@', true));
                    $techId = $userC->addUser(new User((int) $role['id'], $techName, $email, password_hash($password, PASSWORD_DEFAULT), null, null));
                }
                $farmC->linkTechnician($farmId, $techId);
                flash('ok', ($existing ? 'Technicien existant ajouté : ' : 'Compte technicien créé : ') . $techName . '. ' . ($existing ? '' : 'Communiquez-lui son e-mail et le mot de passe choisi.'));
            }
        } catch (PDOException $e) {
            flash('err', 'Impossible d’ajouter le technicien (base de données).');
        }
    }
}
redirect('farm', ['id' => $farmId]);
