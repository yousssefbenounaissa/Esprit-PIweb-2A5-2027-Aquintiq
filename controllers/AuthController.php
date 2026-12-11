<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/RoleController.php';

/**
 * Connexion et inscription (pas de table propre : utilise `user` et `role`).
 * Les pages views/FrontOffice/login.php et logout.php l'appellent.
 */
class AuthController extends Controller {

    /** E-mail + mot de passe corrects ? Renvoie ['user' => ligne user, 'role' => nom du rôle] ou null. */
    public function authenticate(string $email, string $password): ?array {
        $user = $email !== '' ? (new UserController())->getUserByEmail($email) : null;
        if (!$user || !password_verify($password, $user['password_hash'])) return null;   // même message pour e-mail ou mot de passe faux
        $role = (new RoleController())->getRoleById((int) $user['role_id']);
        return ['user' => $user, 'role' => $role['name'] ?? 'Agriculteur'];
    }

    /** Validation PHP de l'inscription (la même que login.js). Renvoie un message d'erreur ou null. */
    public function validateRegistration(string $name, string $email, string $password): ?string {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80)  return 'Entrez votre nom complet.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))     return 'Entrez une adresse e-mail valide.';
        if (mb_strlen($email) > 120)                        return 'Adresse e-mail trop longue.';
        if (strlen($password) < 8)                          return 'Le mot de passe doit contenir au moins 8 caractères.';
        return null;
    }

    /** Types de compte proposés à l'inscription (jamais Technicien ni Administrateur : ces rôles sont donnés par l'administrateur). */
    public const SIGNUP_ROLES = ['Agriculteur', 'Acheteur'];

    /** Crée le compte avec le type choisi (Agriculteur ou Acheteur). Renvoie ['user' => ..., 'role' => ...] ou ['error' => ...]. */
    public function register(string $name, string $email, string $password, string $roleName): array {
        if (!in_array($roleName, self::SIGNUP_ROLES, true)) return ['error' => 'Choisissez un type de compte : Agriculteur ou Acheteur.'];
        $users = new UserController();
        if ($users->emailExists($email)) return ['error' => 'Cette adresse e-mail est déjà utilisée.'];
        $roles = new RoleController();
        $role = $roles->getRoleByName($roleName);
        if (!$role && $roleName === 'Acheteur') {   // base ancienne : le rôle Acheteur est créé automatiquement
            $roles->addRole(new Role('Acheteur'));
            $role = $roles->getRoleByName('Acheteur');
        }
        if (!$role) return ['error' => 'Rôle introuvable : exécutez database/update-marketplace.sql (rôle Acheteur) ou importez schema.sql.'];
        $id = $users->addUser(new User((int) $role['id'], $name, $email, password_hash($password, PASSWORD_DEFAULT), null, null));
        return ['user' => ['id' => $id, 'name' => $name, 'email' => $email, 'photo' => null], 'role' => $roleName];
    }

    /** Ouvre la session (nouvel identifiant : contre la fixation de session) puis redirige selon le rôle. */
    public static function openSession(array $user, string $role): never {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $role, 'photo' => $user['photo'] ?? null];
        self::redirectByRole($role);
    }

    public static function redirectByRole(string $role): never {
        redirect($role === 'Administrateur' ? 'admin-dashboard' : ($role === 'Acheteur' ? 'marketplace' : 'home'));
    }
}
