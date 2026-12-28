<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Partner.php';

/** Accès à la table `partner` (PDO, requêtes préparées), règles de validation et gestion du logo. Les erreurs PDO remontent à la page, qui affiche un message. */
class PartnerController extends Controller {

    /** Auto-réparation : ajoute `user_id` (compte propriétaire de la fiche) si la base a été importée avant cette fonction. */
    public function __construct() {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        $db = config::getConnexion();
        try { $db->query("SELECT `user_id` FROM `partner` LIMIT 1")->closeCursor(); }
        catch (PDOException $e) { try { $db->exec("ALTER TABLE `partner` ADD COLUMN `user_id` INT NULL"); } catch (PDOException $e2) { /* table absente */ } }
    }

    /** Fiche partenaire gérée par ce compte (ou null). */
    public function getPartnerByUser(int $userId): ?array {
        $q = config::getConnexion()->prepare("SELECT * FROM `partner` WHERE user_id = :u ORDER BY id LIMIT 1");
        $q->execute(['u' => $userId]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function setOwner(int $partnerId, ?int $userId): void {
        config::getConnexion()->prepare("UPDATE `partner` SET user_id = :u WHERE id = :id")->execute(['u' => $userId, 'id' => $partnerId]);
    }

    /** Le compte est-il déjà lié à un autre partenaire ? */
    public function ownerTaken(int $userId, ?int $exceptPartnerId): bool {
        $q = config::getConnexion()->prepare("SELECT id FROM `partner` WHERE user_id = :u" . ($exceptPartnerId ? " AND id <> :id" : ""));
        $q->execute($exceptPartnerId ? ['u' => $userId, 'id' => $exceptPartnerId] : ['u' => $userId]);
        return (bool) $q->fetch();
    }

    public function addPartner(Partner $partner): int {
        $sql = "INSERT INTO `partner` (`name`, `type`, `email`, `phone`, `address`, `url`, `logo`, `description`, `advantages`, `status`) VALUES (:name, :type, :email, :phone, :address, :url, :logo, :description, :advantages, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($partner));
        return (int) $db->lastInsertId();
    }

    public function getAllPartners(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `partner` ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Annuaire public : seuls les partenaires actifs. */
    public function getActivePartners(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `partner` WHERE status = 'Actif' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnerById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `partner` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePartner(Partner $partner, int $id): void {
        $sql = "UPDATE `partner` SET `name` = :name, `type` = :type, `email` = :email, `phone` = :phone, `address` = :address, `url` = :url, `logo` = :logo, `description` = :description, `advantages` = :advantages, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($partner) + ['id' => $id]);
    }

    /** Supprime le partenaire (ses partenariats partent avec lui : ON DELETE CASCADE) puis son logo. */
    public function deletePartner(int $id): void {
        $old = $this->getPartnerById($id);
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $db->prepare("DELETE FROM `partnership` WHERE partner_id = :id")->execute(['id' => $id]);
            $db->prepare("DELETE FROM `partner` WHERE id = :id")->execute(['id' => $id]);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        if ($old) $this->deleteLogo($old['logo'] ?? null);
    }

    private function params(Partner $p): array {
        return ['name' => $p->getName(), 'type' => $p->getType(), 'email' => $p->getEmail(), 'phone' => $p->getPhone(), 'address' => $p->getAddress(),
                'url' => $p->getUrl(), 'logo' => $p->getLogo(), 'description' => $p->getDescription(), 'advantages' => $p->getAdvantages(), 'status' => $p->getStatus()];
    }

    // ---------- Règles métier ----------
    public function emailTaken(string $email, ?int $exceptId = null): bool {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT id FROM `partner` WHERE LOWER(email) = LOWER(:email)" . ($exceptId !== null ? " AND id <> :id" : ""));
        $query->execute($exceptId !== null ? ['email' => $email, 'id' => $exceptId] : ['email' => $email]);
        return (bool) $query->fetch();
    }

    /** Champs du formulaire, nettoyés (le logo vient de $_FILES, pas d'ici). */
    public function cleanInput(array $post): array {
        $d = [];
        foreach (['name', 'type', 'email', 'phone', 'address', 'url', 'description', 'advantages', 'status'] as $k) $d[$k] = trim((string) ($post[$k] ?? ''));
        $d['email'] = strtolower($d['email']);
        return $d;
    }

    /** Contrôle les champs communs (PHP, mêmes règles que le JavaScript). Renvoie [champ => message]. */
    public static function validateFields(array $d): array {
        $e = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 100)  $e['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        if (!in_array($d['type'], Partner::TYPES, true))               $e['type'] = 'Choisissez un type valide.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120) $e['email'] = 'Adresse e-mail invalide.';
        if ($d['phone'] !== '' && !preg_match('/^[0-9+() .-]{6,20}$/', $d['phone'])) $e['phone'] = 'Numéro de téléphone invalide.';
        if (mb_strlen($d['address']) > 255)                            $e['address'] = 'Adresse trop longue (255 caractères maximum).';
        if ($d['url'] !== '' && (!preg_match('~^https?://[^\s/$.?#].[^\s]*$~i', $d['url']) || !filter_var($d['url'], FILTER_VALIDATE_URL) || mb_strlen($d['url']) > 200)) $e['url'] = 'Adresse du site invalide (http:// ou https://).';
        return $e;
    }

    public function validate(array $d, ?int $id = null): array {
        $e = self::validateFields($d);
        if (!isset($e['email']) && $this->emailTaken($d['email'], $id)) $e['email'] = 'Cette adresse e-mail est déjà utilisée par un partenaire.';
        if (!in_array($d['status'], Partner::STATUSES, true))          $e['status'] = 'Statut invalide.';
        if (mb_strlen($d['description']) > 1500)                       $e['description'] = 'Description trop longue (1500 caractères maximum).';
        if (mb_strlen($d['advantages']) > 1200)                        $e['advantages'] = 'Avantages trop longs (1200 caractères maximum).';
        return $e;
    }

    public function makePartner(array $d, ?string $logo = null): Partner {
        $opt = fn(string $k) => $d[$k] !== '' ? $d[$k] : null;
        return new Partner($d['name'], $d['type'], $d['email'], $opt('phone'), $opt('address'), $opt('url'), $logo, $opt('description'), $opt('advantages'), $d['status']);
    }

    // ---------- Logo (téléversement) ----------
    private const MAX_BYTES = 2097152;   // 2 Mo

    /** Nom du logo à enregistrer : le nouveau fichier (vérifié), null si on le retire, ou l'ancien si rien ne change. Lance RuntimeException avec un message clair. */
    public function resolveLogo(?array $file, bool $remove, ?string $current): ?string {
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) return $this->storeLogo($file);
        return $remove ? null : $current;
    }

    private function storeLogo(array $f): string {
        $err = $f['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Logo trop lourd (2 Mo maximum).');
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))   throw new RuntimeException('Échec du téléversement du logo, réessayez.');
        if ($f['size'] > self::MAX_BYTES)                                   throw new RuntimeException('Logo trop lourd (2 Mo maximum).');
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Formats acceptés : PNG, JPG ou WebP.');
        if ($info[0] * $info[1] > 25000000)     throw new RuntimeException('Logo trop grand (25 mégapixels maximum).');
        $dir = dirname(__DIR__) . '/uploads/partners';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier uploads/partners introuvable.');
        $name = 'l_' . bin2hex(random_bytes(8)) . '.' . $types[$info[2]];   // le nom ne vient jamais de l'utilisateur
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Impossible d’enregistrer le logo.');
        return $name;
    }

    public function deleteLogo(?string $file): void {
        $file = $file ? basename($file) : '';   // d'anciennes données peuvent contenir « uploads/partners/xxx »
        if (preg_match('/^[A-Za-z0-9_-]{4,40}\.(jpg|png|webp)$/', $file)) @unlink(dirname(__DIR__) . '/uploads/partners/' . $file);
    }
}
