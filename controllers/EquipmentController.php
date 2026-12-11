<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Equipment.php';

/** Accès à la table `equipment` (PDO, requêtes préparées) et règles métier du matériel partagé. Les erreurs PDO remontent à la page, qui affiche un message. */
class EquipmentController extends Controller {

    /** Auto-réparation : ajoute la colonne `photo` si la base a été importée avant ce module (évite « Base de données indisponible »). */
    public function __construct() {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        $db = config::getConnexion();
        try { $db->query("SELECT `photo` FROM `equipment` LIMIT 1")->closeCursor(); }
        catch (PDOException $e) { try { $db->exec("ALTER TABLE `equipment` ADD COLUMN `photo` VARCHAR(60) NULL"); } catch (PDOException $e2) { /* table absente : l'erreur sera affichée par la page */ } }
    }

    public function addEquipment(Equipment $eq): int {
        $sql = "INSERT INTO `equipment` (`owner_id`, `name`, `type`, `daily_rate_dt`, `status`, `photo`) VALUES (:owner_id, :name, :type, :daily_rate_dt, :status, :photo)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($eq));
        return (int) $db->lastInsertId();
    }

    /** Liste avec le nom du propriétaire et le nombre de réservations non annulées. Filtres facultatifs : texte, type, propriétaire, statut. */
    public function getAllEquipments(string $q = '', string $type = '', ?int $ownerId = null, string $status = ''): array {
        $sql = "SELECT e.*, u.name AS owner_name,
                       (SELECT COUNT(*) FROM `booking` b WHERE b.equipment_id = e.id AND b.status <> 'Annulée') AS total_booking
                FROM `equipment` e JOIN `user` u ON u.id = e.owner_id WHERE 1 = 1";
        $p = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (e.name LIKE ? OR e.type LIKE ? OR u.name LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        if ($type !== '')      { $sql .= ' AND e.type = ?';     $p[] = $type; }
        if ($status !== '')    { $sql .= ' AND e.status = ?';   $p[] = $status; }
        if ($ownerId !== null) { $sql .= ' AND e.owner_id = ?'; $p[] = $ownerId; }
        $query = config::getConnexion()->prepare($sql . ' ORDER BY e.name');
        $query->execute($p);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEquipmentById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `equipment` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateEquipment(Equipment $eq, int $id): void {
        $sql = "UPDATE `equipment` SET `owner_id` = :owner_id, `name` = :name, `type` = :type, `daily_rate_dt` = :daily_rate_dt, `status` = :status, `photo` = :photo WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($eq) + ['id' => $id]);
    }

    /** Supprime l'équipement et son historique de réservations (terminées ou annulées), dans une transaction. */
    public function deleteEquipment(int $id): void {
        $db = config::getConnexion();
        $old = $this->getEquipmentById($id);
        $db->beginTransaction();
        try {
            $db->prepare("DELETE FROM `booking` WHERE equipment_id = :id")->execute(['id' => $id]);
            $db->prepare("DELETE FROM `equipment` WHERE id = :id")->execute(['id' => $id]);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        if ($old) $this->deleteImage($old['photo'] ?? null);   // la photo part avec l'équipement
    }

    private function params(Equipment $eq): array {
        return ['owner_id' => $eq->getOwnerId(), 'name' => $eq->getName(), 'type' => $eq->getType(), 'daily_rate_dt' => $eq->getDailyRateDt(), 'status' => $eq->getStatus(), 'photo' => $eq->getPhoto()];
    }

    // ---------- Règles métier ----------
    public function cleanInput(array $post): array {
        return [
            'name'          => trim((string) ($post['name'] ?? '')),
            'type'          => trim((string) ($post['type'] ?? '')),
            'daily_rate_dt' => str_replace(',', '.', trim((string) ($post['daily_rate_dt'] ?? ''))),   // reste une chaîne : on réaffiche la saisie en cas d'erreur
            'status'        => trim((string) ($post['status'] ?? 'Disponible')),
        ];
    }

    /** Validation PHP (identique au JavaScript de equipment.js). Renvoie [champ => message]. */
    public function validate(array $d): array {
        $e = [];
        $len = mb_strlen($d['name']);
        if ($len < 2 || $len > 80) $e['name'] = 'Nom : 2 à 80 caractères.';
        elseif (!preg_match("/^[\p{L}\p{N} .,'’()\/+-]+$/u", $d['name'])) $e['name'] = 'Nom : caractères non autorisés.';
        if (!in_array($d['type'], Equipment::TYPES, true)) $e['type'] = 'Choisissez un type dans la liste.';
        if (!preg_match('/^\d{1,4}(\.\d{1,3})?$/', $d['daily_rate_dt'])) $e['daily_rate_dt'] = 'Prix : un nombre positif (ex. 45 ou 12.5).';
        elseif ((float) $d['daily_rate_dt'] <= 0 || (float) $d['daily_rate_dt'] > Equipment::MAX_RATE) $e['daily_rate_dt'] = 'Prix : entre 0,001 et ' . Equipment::MAX_RATE . ' DT par jour.';
        if (!in_array($d['status'], Equipment::STATUSES, true)) $e['status'] = 'Statut invalide.';
        return $e;
    }

    public function makeEquipment(array $d, int $ownerId, ?string $photo = null): Equipment {
        return new Equipment($ownerId, $d['name'], $d['type'], round((float) $d['daily_rate_dt'], 3), $d['status'], $photo);
    }

    // ---------- Photo de l'équipement (téléversement) ----------
    private const MAX_BYTES = 2097152;   // 2 Mo

    /** Nom du fichier photo à enregistrer : le nouveau fichier téléversé (vérifié), ou null si on retire la photo, ou l'ancienne si rien ne change. Lance RuntimeException avec un message clair. */
    public function resolveImage(?array $file, bool $remove, ?string $current): ?string {
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) return $this->storeImage($file);
        return $remove ? null : $current;
    }

    /** Vérifie l'image (type réel, taille), la recadre en 480×360 (si GD est disponible) et renvoie le nom du fichier créé dans uploads/equipment. */
    private function storeImage(array $f): string {
        $err = $f['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Photo trop lourde (2 Mo maximum).');
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))   throw new RuntimeException('Échec du téléversement de la photo, réessayez.');
        if ($f['size'] > self::MAX_BYTES)                                   throw new RuntimeException('Photo trop lourde (2 Mo maximum).');
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Format non pris en charge (JPG, PNG ou WebP).');
        if ($info[0] * $info[1] > 25000000)     throw new RuntimeException('Photo trop grande (25 mégapixels maximum).');
        $dir = dirname(__DIR__) . '/uploads/equipment';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier uploads/equipment introuvable.');
        $base = 'e_' . bin2hex(random_bytes(6));   // le nom ne vient jamais de l'utilisateur
        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
            if ($src) {
                $w = imagesx($src); $h = imagesy($src);
                $ratio = 4 / 3; $cw = $w; $ch = (int) round($w / $ratio);   // recadrage centré 4:3
                if ($ch > $h) { $ch = $h; $cw = (int) round($h * $ratio); }
                $dst = imagecreatetruecolor(480, 360);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, intdiv($w - $cw, 2), intdiv($h - $ch, 2), 480, 360, $cw, $ch);
                $ok = imagejpeg($dst, "$dir/$base.jpg", 85);
                imagedestroy($src); imagedestroy($dst);
                if ($ok) return "$base.jpg";
            }
        }
        $name = $base . '.' . $types[$info[2]];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Impossible d’enregistrer la photo.');
        return $name;
    }

    public function deleteImage(?string $file): void {
        if ($file && preg_match('/^e_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) @unlink(dirname(__DIR__) . '/uploads/equipment/' . $file);
    }

    /** Réservations « En attente » ou « Confirmée » pas encore terminées (date de fin ≥ aujourd'hui). */
    public function activeBookings(int $id, string $today): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `booking` WHERE equipment_id = ? AND status IN ('En attente','Confirmée') AND end_date >= ?");
        $query->execute([$id, $today]);
        return (int) $query->fetchColumn();
    }

    /** Réservations confirmées à venir ou en cours (empêchent la mise en maintenance). */
    public function confirmedUpcoming(int $id, string $today): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `booking` WHERE equipment_id = ? AND status = 'Confirmée' AND end_date >= ?");
        $query->execute([$id, $today]);
        return (int) $query->fetchColumn();
    }

    /** Règle : pas de maintenance si des locations confirmées sont prévues. Renvoie un message ou null. */
    public function maintenanceError(?array $current, string $newStatus, string $today): ?string {
        if ($current && $newStatus === 'Maintenance' && $current['status'] !== 'Maintenance' && $this->confirmedUpcoming((int) $current['id'], $today) > 0)
            return 'Des réservations confirmées sont prévues : mise en maintenance impossible.';
        return null;
    }

    /** Règle : impossible de supprimer un équipement qui a des réservations en cours ou à venir. Renvoie un message ou null. */
    public function deleteError(int $id, string $today): ?string {
        $n = $this->activeBookings($id, $today);
        return $n > 0 ? "Suppression impossible : $n réservation(s) en attente ou confirmée(s). Refusez-les ou attendez leur fin." : null;
    }

    /** Petites statistiques pour le Back Office. */
    public function stats(): array {
        $r = config::getConnexion()->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN status = 'Disponible' THEN 1 ELSE 0 END), 0) AS dispo, COALESCE(SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END), 0) AS maint FROM `equipment`")->fetch(PDO::FETCH_ASSOC);
        return ['total' => (int) $r['total'], 'dispo' => (int) $r['dispo'], 'maint' => (int) $r['maint']];
    }
}
