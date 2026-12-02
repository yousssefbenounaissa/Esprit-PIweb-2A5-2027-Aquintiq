<?php
namespace App\Models;

<<<<<<< HEAD
/**
 * Module Partage d'équipements – entité Équipement (table equipment).
 * Un équipement appartient à un utilisateur (owner_id) et se loue à la journée (daily_rate_dt, en DT).
 */
=======
>>>>>>> origin/AZIZ-BARBAR
class Equipment extends Model
{
    protected static string $table = 'equipment';
    protected static array $fillable = ['owner_id', 'name', 'type', 'daily_rate_dt', 'status'];
<<<<<<< HEAD

    public const TYPES    = ['Tracteur', 'Irrigation', 'Traitement', 'Labour', 'Récolte', 'Transport', 'Autre'];
    public const STATUSES = ['Disponible', 'Loué', 'Maintenance'];
    public const MAX_RATE = 5000;   // prix maximum par jour (DT)

    /** Liste avec le nom du propriétaire. Filtres facultatifs : texte, type, propriétaire, statut. */
    public static function search(string $q = '', string $type = '', ?int $ownerId = null, string $status = ''): array
    {
        $sql = 'SELECT e.*, u.name AS owner_name FROM equipment e JOIN user u ON u.id = e.owner_id WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (e.name LIKE ? OR e.type LIKE ? OR u.name LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        if ($type !== '')      { $sql .= ' AND e.type = ?';     $p[] = $type; }
        if ($status !== '')    { $sql .= ' AND e.status = ?';   $p[] = $status; }
        if ($ownerId !== null) { $sql .= ' AND e.owner_id = ?'; $p[] = $ownerId; }
        $st = self::db()->prepare($sql . ' ORDER BY e.name');
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Lit le formulaire. Le prix reste une chaîne pour pouvoir réafficher la saisie en cas d'erreur. */
    public static function fromInput(array $in): array
    {
        return [
            'name'          => trim((string) ($in['name'] ?? '')),
            'type'          => trim((string) ($in['type'] ?? '')),
            'daily_rate_dt' => str_replace(',', '.', trim((string) ($in['daily_rate_dt'] ?? ''))),
            'status'        => trim((string) ($in['status'] ?? 'Disponible')),
        ];
    }

    /** Validation PHP (identique au JS de assets/js/equipment.js). Renvoie [champ => message]. */
    public static function validate(array $d): array
    {
        $e = [];
        $len = mb_strlen($d['name']);
        if ($len < 2 || $len > 80)                                $e['name'] = 'Nom : 2 à 80 caractères.';
        elseif (!preg_match("/^[\p{L}\p{N} .,'’()\/+-]+$/u", $d['name'])) $e['name'] = 'Nom : caractères non autorisés.';
        if (!in_array($d['type'], self::TYPES, true))             $e['type'] = 'Choisissez un type dans la liste.';
        if (!preg_match('/^\d{1,4}(\.\d{1,3})?$/', $d['daily_rate_dt'])) $e['daily_rate_dt'] = 'Prix : un nombre positif (ex. 45 ou 12.5).';
        elseif ((float) $d['daily_rate_dt'] <= 0 || (float) $d['daily_rate_dt'] > self::MAX_RATE)
                                                                  $e['daily_rate_dt'] = 'Prix : entre 0,001 et ' . self::MAX_RATE . ' DT par jour.';
        if (!in_array($d['status'], self::STATUSES, true))        $e['status'] = 'Statut invalide.';
        return $e;
    }

    /** Réservations « En attente » ou « Confirmée » qui ne sont pas encore terminées (date de fin ≥ aujourd'hui). */
    public static function activeBookings(int $id, string $today): int
    {
        $st = self::db()->prepare("SELECT COUNT(*) FROM booking WHERE equipment_id = ? AND status IN ('En attente','Confirmée') AND end_date >= ?");
        $st->execute([$id, $today]);
        return (int) $st->fetchColumn();
    }

    /** Réservations confirmées à venir ou en cours (empêchent la mise en maintenance). */
    public static function confirmedUpcoming(int $id, string $today): int
    {
        $st = self::db()->prepare("SELECT COUNT(*) FROM booking WHERE equipment_id = ? AND status = 'Confirmée' AND end_date >= ?");
        $st->execute([$id, $today]);
        return (int) $st->fetchColumn();
    }

    /** Petites statistiques pour le Back Office. */
    public static function stats(): array
    {
        $r = self::db()->query("SELECT COUNT(*) AS total, SUM(status = 'Disponible') AS dispo, SUM(status = 'Maintenance') AS maint FROM equipment")->fetch();
        return ['total' => (int) $r['total'], 'dispo' => (int) $r['dispo'], 'maint' => (int) $r['maint']];
    }
=======
>>>>>>> origin/AZIZ-BARBAR
}
