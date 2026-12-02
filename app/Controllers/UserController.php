<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/RoleController.php';

/** Accès à la table `user` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class UserController extends Controller {

    public function addUser(User $user): int {
        $sql = "INSERT INTO `user` (`role_id`, `name`, `email`, `password_hash`, `phone`, `photo`) VALUES (:role_id, :name, :email, :password_hash, :phone, :photo)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'role_id' => $user->getRoleId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'phone' => $user->getPhone(),
            'photo' => $user->getPhoto()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllUsers(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `user` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `user` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function deleteUser(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `user` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    // L'objet User sert à créer un compte. La modification ne touche ni au mot de passe ni à la photo (méthodes dédiées plus bas).
    public function updateUser(User $user, int $id): void {
        $sql = "UPDATE `user` SET role_id = :role_id, name = :name, email = :email, phone = :phone WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id, 'role_id' => $user->getRoleId(), 'name' => $user->getName(), 'email' => $user->getEmail(), 'phone' => $user->getPhone()]);
    }

    public function getUserByEmail(string $email): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `user` WHERE email = :email");
        $query->execute(['email' => $email]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** L'adresse e-mail est-elle déjà prise par un autre compte ? */
    public function emailExists(string $email, ?int $exceptId = null): bool {
        $other = $this->getUserByEmail($email);
        return $other !== null && (int) $other['id'] !== (int) $exceptId;
    }

    public function updateRole(int $id, int $roleId): void {
        $query = config::getConnexion()->prepare("UPDATE `user` SET role_id = :role_id WHERE id = :id");
        $query->execute(['id' => $id, 'role_id' => $roleId]);
    }

    public function updatePassword(int $id, string $password): void {
        $query = config::getConnexion()->prepare("UPDATE `user` SET password_hash = :hash WHERE id = :id");
        $query->execute(['id' => $id, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }

    /** Profil du compte connecté : nom, téléphone et (si $setPhoto) photo. */
    public function updateProfile(int $id, string $name, ?string $phone, bool $setPhoto = false, ?string $photo = null): void {
        $sql = "UPDATE `user` SET name = :name, phone = :phone" . ($setPhoto ? ", photo = :photo" : "") . " WHERE id = :id";
        $params = ['id' => $id, 'name' => $name, 'phone' => $phone];
        if ($setPhoto) $params['photo'] = $photo;
        config::getConnexion()->prepare($sql)->execute($params);
    }

    public function countByRole(int $roleId): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `user` WHERE role_id = :role_id");
        $query->execute(['role_id' => $roleId]);
        return (int) $query->fetchColumn();
    }

    // ---------- Validation et règles métier (utilisées par les pages du Back Office) ----------

    /** Validation PHP d'un formulaire utilisateur (la même que validate.js). Renvoie un tableau [champ => message]. */
    public function validate(array $d, ?int $id, string $password): array {
        $e = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 80)  $e['name'] = 'Nom : 2 à 80 caractères.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120) $e['email'] = 'Adresse e-mail invalide.';
        if ($d['phone'] !== '' && !preg_match('/^[0-9+\s().-]{8,20}$/', $d['phone'])) $e['phone'] = 'Numéro de téléphone invalide.';
        if (!(new RoleController())->getRoleById((int) $d['role_id'])) $e['role_id'] = 'Rôle invalide.';
        if ($id === null && strlen($password) < 8)                     $e['password'] = 'Mot de passe : 8 caractères minimum.';
        if ($id !== null && $password !== '' && strlen($password) < 8) $e['password'] = 'Mot de passe : 8 caractères minimum.';
        if ($id !== null && !$this->getUserById($id))                  $e['name'] = 'Utilisateur introuvable.';
        if (!isset($e['email']) && $this->emailExists($d['email'], $id)) $e['email'] = 'Cette adresse e-mail est déjà utilisée.';
        return $e;
    }

    /** Cet utilisateur est-il le dernier administrateur ? */
    public function isLastAdmin(array $user): bool {
        $admin = (new RoleController())->getRoleByName('Administrateur');
        if (!$admin || (int) $user['role_id'] !== (int) $admin['id']) return false;
        return $this->countByRole((int) $admin['id']) <= 1;
    }

    /** Règles de suppression. Renvoie un message d'erreur, ou null si la suppression est permise. */
    public function deleteError(array $user, int $currentUserId): ?string {
        if ((int) $user['id'] === $currentUserId) return 'Vous ne pouvez pas supprimer votre propre compte.';
        if ($this->isLastAdmin($user))            return 'Impossible de supprimer le dernier administrateur.';
        return null;
    }

    /** Règles de changement de rôle. Renvoie un message d'erreur, ou null si le changement est permis. */
    public function roleChangeError(array $user, array $newRole, int $currentUserId): ?string {
        if ((int) $user['id'] === $currentUserId && $newRole['name'] !== 'Administrateur') return 'Vous ne pouvez pas retirer votre propre rôle d’administrateur.';
        if ($newRole['name'] !== 'Administrateur' && $this->isLastAdmin($user))            return 'Il doit rester au moins un administrateur.';
        return null;
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Action « delete-user » (aucune vue : traitement puis redirection) */
    public function delete(): void {
        // Suppression d'un utilisateur (comme delete-activite.php chez le prof), mais en POST + jeton CSRF : un simple lien ne peut pas supprimer.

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
    }

    /** Page « user-form » (vue : app/Views/pages/user-form.php) */
    public function form(): void {
        // Ajouter (sans ?id=) ou modifier (?id=3) un utilisateur : même page, comme activite-form.php chez le prof.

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
        $extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
        $this->render('user-form', get_defined_vars(), null, 'back');
    }

    /** Page « users-liste » (vue : app/Views/pages/users-liste.php) */
    public function index(): void {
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
        $extraScripts = '<script src="' . asset('js/users.js') . '"></script>';
        $this->render('users-liste', get_defined_vars(), null, 'back');
    }
}
