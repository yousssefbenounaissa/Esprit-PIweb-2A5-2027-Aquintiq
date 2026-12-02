<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/RoleController.php';

/**
 * Connexion et inscription (pas de table propre : utilise `user` et `role`).
 * Les pages app/Views/pages/login.php et logout.php l'appellent.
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

    /** Crée le compte. Le rôle n'est jamais choisi par le formulaire : tout nouveau compte est « Agriculteur ». Renvoie ['user' => ...] ou ['error' => ...]. */
    public function register(string $name, string $email, string $password): array {
        $users = new UserController();
        if ($users->emailExists($email)) return ['error' => 'Cette adresse e-mail est déjà utilisée.'];
        $role = (new RoleController())->getRoleByName('Agriculteur');
        if (!$role) return ['error' => 'Rôles introuvables : importez database/schema.sql.'];
        $id = $users->addUser(new User((int) $role['id'], $name, $email, password_hash($password, PASSWORD_DEFAULT), null, null));
        return ['user' => ['id' => $id, 'name' => $name, 'email' => $email, 'photo' => null]];
    }

    /** Ouvre la session (nouvel identifiant : contre la fixation de session) puis redirige selon le rôle. */
    public static function openSession(array $user, string $role): never {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $role, 'photo' => $user['photo'] ?? null];
        self::redirectByRole($role);
    }

    public static function redirectByRole(string $role): never {
        redirect($role === 'Administrateur' ? 'admin-dashboard' : 'home');
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « login » (vue : app/Views/pages/login.php) */
    public function login(): void {
        $auth = new AuthController();
        $mode = 'login'; $error = null; $old = [];
        csrfToken();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if (!empty($_SESSION['user'])) AuthController::redirectByRole($_SESSION['user']['role']);   // déjà connecté
        } elseif (!csrfValid()) {
            $error = 'Session expirée, veuillez réessayer.';
        } else {
            $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            try {
                if (($_POST['form_type'] ?? 'login') === 'register') {
                    $mode = 'register';
                    $name = trim((string) ($_POST['name'] ?? ''));
                    $old  = ['name' => $name, 'email' => $email];
                    $error = $auth->validateRegistration($name, $email, $password);   // validation PHP
                    if (!$error) {
                        $res = $auth->register($name, $email, $password);
                        if (isset($res['user'])) AuthController::openSession($res['user'], 'Agriculteur');
                        $error = $res['error'];
                    }
                } else {
                    $old = ['email' => $email];
                    $res = $auth->authenticate($email, $password);
                    if ($res) AuthController::openSession($res['user'], $res['role']);
                    $error = 'E-mail ou mot de passe incorrect.';
                }
            } catch (PDOException $e) {
                $error = 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.';
            }
        }
        $flash = takeFlash();
        if ($flash && !$error) $error = $flash['text'];   // ex. « Session expirée après 30 minutes »
        $csrf  = csrfToken();
        $title = 'Connexion | AQUINTIQ';
        $isReg = $mode === 'register';
        $this->render('login', get_defined_vars(), null, 'none');
    }

    /** Action « logout » (aucune vue : traitement puis redirection) */
    public function logout(): void {
        // Déconnexion uniquement par POST + jeton CSRF (un simple lien ne suffit pas)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) redirect('home');
        destroySession();
        redirect('login');
    }
}
