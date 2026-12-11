<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/UserController.php';
require_once __DIR__ . '/../../controllers/RoleController.php';

$me = requireRole('Administrateur');   // Back Office réservé aux administrateurs
$userC = new UserController();
$roleC = new RoleController();

// Changement de rôle (liste déroulante de chaque ligne) : POST → Redirect → GET
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user = $userC->getUserById((int) ($_POST['id'] ?? 0));
        $role = $roleC->getRoleById((int) ($_POST['role_id'] ?? 0));
        if (!csrfValid())            flash('err', 'Session expirée, veuillez réessayer.');
        elseif (!$user || !$role)    flash('err', 'Utilisateur ou rôle invalide.');
        elseif ($msg = $userC->roleChangeError($user, $role, (int) $me['id'])) flash('err', $msg);
        else { $userC->updateRole((int) $user['id'], (int) $role['id']); flash('ok', 'Rôle de ' . $user['name'] . ' : ' . $role['name'] . '.'); }
    } catch (PDOException $e) {
        flash('err', 'Erreur base de données.');
    }
    redirect('admin-users');
}

try {
    $roles = $roleC->getAllRoles();
    $users = $userC->getAllUsers();
} catch (PDOException $e) {
    $roles = $users = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$title = 'Admin – Utilisateurs | AQUINTIQ'; $currentPage = 'admin-users';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('users', 28) ?></span><div><h1>Utilisateurs</h1><p>Créer, modifier, supprimer les comptes et changer les rôles.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
    <a class="btn-add" href="<?= e(url('admin-user-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Rôle</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
      <tr>
        <td><?= (int) $u['id'] ?></td>
        <td><?= e($u['name']) ?><?= $self ? ' <small>(vous)</small>' : '' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['phone'] ?? '') ?></td>
        <td>
          <form class="inline-form" method="post" action="<?= e(url('admin-users')) ?>"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <select class="role-sel" name="role_id" aria-label="Rôle de <?= e($u['name']) ?>" data-autosubmit>
              <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) $u['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
            </select><noscript><button>OK</button></noscript>
          </form>
        </td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-user-form', ['id' => (int) $u['id']])) ?>">Modifier</a>
          <?php if (!$self): ?>
          <form class="inline-form" method="post" action="<?= e(url('admin-user-delete')) ?>" data-confirm="Supprimer <?= e($u['name']) ?> ?"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">Aucun utilisateur.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
