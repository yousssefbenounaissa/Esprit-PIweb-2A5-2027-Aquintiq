<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/UserController.php';

/** « Mot de passe oublié » : jeton aléatoire à usage unique envoyé par e-mail (lien valable 1 heure). Le mot de passe lui-même n'est jamais envoyé : il est haché, donc introuvable. */
class PasswordResetController extends Controller {

    private const TTL = 3600;   // 1 heure
    private const WAIT = 60;    // un seul e-mail par minute et par compte

    /** Crée un jeton pour l'utilisateur (les anciens sont supprimés) et renvoie sa valeur en clair ; seul le hachage SHA-256 est stocké. */
    public function createToken(int $userId): string {
        $db = config::getConnexion();
        $db->prepare("DELETE FROM `password_reset` WHERE user_id = :u")->execute(['u' => $userId]);
        $token = bin2hex(random_bytes(32));
        $db->prepare("INSERT INTO `password_reset` (user_id, token_hash, expires_at) VALUES (:u, :h, :e)")
           ->execute(['u' => $userId, 'h' => hash('sha256', $token), 'e' => date('Y-m-d H:i:s', time() + self::TTL)]);
        return $token;
    }

    /** Ligne du jeton s'il existe et n'est pas expiré, sinon null. */
    public function findValid(string $token): ?array {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $query = config::getConnexion()->prepare("SELECT * FROM `password_reset` WHERE token_hash = :h AND expires_at > :now");
        $query->execute(['h' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function deleteForUser(int $userId): void {
        config::getConnexion()->prepare("DELETE FROM `password_reset` WHERE user_id = :u")->execute(['u' => $userId]);
    }

    /** Un e-mail vient-il déjà d'être envoyé à ce compte il y a moins d'une minute ? */
    public function recentlySent(int $userId): bool {
        $query = config::getConnexion()->prepare("SELECT 1 FROM `password_reset` WHERE user_id = :u AND expires_at > :limit");
        $query->execute(['u' => $userId, 'limit' => date('Y-m-d H:i:s', time() + self::TTL - self::WAIT)]);
        return (bool) $query->fetchColumn();
    }

    /** Validation du nouveau mot de passe (la même règle que l'inscription). Renvoie un message d'erreur ou null. */
    public static function passwordError(string $password, string $confirm): ?string {
        if (strlen($password) < 8)    return 'Le mot de passe doit contenir au moins 8 caractères.';
        if ($password !== $confirm)   return 'Les deux mots de passe ne sont pas identiques.';
        return null;
    }

    /**
     * Traite une demande « mot de passe oublié ». Ne révèle jamais si l'e-mail existe : renvoie null si rien n'a été envoyé
     * (e-mail invalide, inconnu, ou demande trop rapprochée), sinon ['link' => lien, 'sent' => e-mail réellement parti ?].
     */
    public function request(string $email): ?array {
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? (new UserController())->getUserByEmail($email) : null;
        if (!$user || $this->recentlySent((int) $user['id'])) return null;
        $link = absoluteUrl('reset', ['token' => $this->createToken((int) $user['id'])]);
        $sent = sendMail($user['email'], 'Réinitialisation de votre mot de passe ' . APP_NAME,
            "Bonjour " . $user['name'] . ",\n\nVous avez demandé à réinitialiser votre mot de passe.\nCliquez sur ce lien (valable 1 heure, utilisable une seule fois) :\n\n" . $link . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe actuel reste valable.\n\n" . APP_NAME);
        return ['link' => $link, 'sent' => $sent];
    }
}
