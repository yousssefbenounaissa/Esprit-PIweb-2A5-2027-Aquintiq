<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un utilisateur : même page, comme activite-form.php chez le prof.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/UserController.php';
require_once __DIR__ . '/../../controllers/RoleController.php';

$me = requireRole('Administrateur');
$userC = new UserController();
$roleC = new RoleController();
$errors = []; $edit = null;
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $roles = $roleC->getAllRoles();
    if ($id !== null) {
        $edit = $userC->getUserById($id);
        if (!$edit) { flash('err', 'Utilisateur introuvable.'); redirect('admin-users'); }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $d = [
            'name'    => trim((string) ($_POST['name'] ?? '')),
            'email'   => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone'   => trim((string) ($_POST['phone'] ?? '')),
            'role_id' => (int) ($_POST['role_id'] ?? 0),
        ];
        $password = (string) ($_POST['password'] ?? '');

        if (!csrfValid()) {
            flash('err', 'Session expirée, veuillez réessayer.');
            redirect('admin-user-form', $id ? ['id' => $id] : []);
        }
        $errors = $userC->validate($d, $id, $password);   // validation PHP (la même que le JS)
        if ($id !== null && !$errors && (int) $d['role_id'] !== (int) $edit['role_id']) {
            $newRole = $roleC->getRoleById((int) $d['role_id']);
            if ($msg = $userC->roleChangeError($edit, $newRole, (int) $me['id'])) $errors['role_id'] = $msg;
        }

        if (!$errors) {
            $phone = $d['phone'] === '' ? null : $d['phone'];
            if ($id === null) {
                $userC->addUser(new User($d['role_id'], $d['name'], $d['email'], password_hash($password, PASSWORD_DEFAULT), $phone, null));
                flash('ok', 'Utilisateur créé.');
            } else {
                $userC->updateUser(new User($d['role_id'], $d['name'], $d['email'], $edit['password_hash'], $phone, $edit['photo']), $id);
                if ($password !== '') $userC->updatePassword($id, $password);
                if ($id === (int) $me['id']) {   // met à jour la session de l'admin lui-même
                    $_SESSION['user']['name'] = $d['name']; $_SESSION['user']['email'] = $d['email'];
                    $_SESSION['user']['role'] = $roleC->getRoleById($d['role_id'])['name'];
                }
                flash('ok', 'Utilisateur modifié.');
            }
            redirect('admin-users');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $roles = $roles ?? [];
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}

$old = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($d ?? []) : [];
$f   = fn(string $k) => $old[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un utilisateur | AQUINTIQ'; $currentPage = 'admin-users';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('users', 28) ?></span><div><h1><?= $edit ? 'Modifier l’utilisateur #' . (int) $edit['id'] : 'Ajouter un utilisateur' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouveau compte' ?></h2>
    <a class="btn-sec" href="<?= e(url('admin-users')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-user-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom complet<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>E-mail<input type="email" name="email" value="<?= e((string) $f('email')) ?>" required data-label="L’e-mail" data-type="email" data-max="120" class="<?= $cls('email') ?>"><?= $err('email') ?></label>
    <label>Téléphone<input name="phone" value="<?= e((string) $f('phone')) ?>" data-label="Le téléphone" data-type="phone" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
    <label>Rôle<select name="role_id" required data-label="Le rôle" class="<?= $cls('role_id') ?>">
      <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) $f('role_id') === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
    </select><?= $err('role_id') ?></label>
    <label>Mot de passe <?= $edit ? '(laisser vide = inchangé)' : '' ?><input type="password" name="password" autocomplete="new-password" <?= $edit ? '' : 'required' ?> data-label="Le mot de passe" data-min="8" class="<?= $cls('password') ?>"><?= $err('password') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
