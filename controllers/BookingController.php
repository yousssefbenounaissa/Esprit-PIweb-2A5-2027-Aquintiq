<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/EquipmentController.php';
require_once __DIR__ . '/UserController.php';

/** Accès à la table `booking` (PDO, requêtes préparées) et règles métier des réservations : chevauchement, maintenance, décisions du propriétaire. */
class BookingController extends Controller {

    public function addBooking(Booking $b): int {
        $sql = "INSERT INTO `booking` (`equipment_id`, `renter_id`, `start_date`, `end_date`, `status`) VALUES (:equipment_id, :renter_id, :start_date, :end_date, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($b));
        return (int) $db->lastInsertId();
    }

    /** Réservations avec équipement, propriétaire, locataire, nombre de jours et total (DT). Filtres : renter_id, owner_id, equipment_id, status. */
    public function getBookingsWithDetails(array $f = []): array {
        $sql = "SELECT b.*, e.name AS equipment_name, e.type AS equipment_type, e.daily_rate_dt, e.owner_id, o.name AS owner_name, r.name AS renter_name
                FROM `booking` b
                JOIN `equipment` e ON e.id = b.equipment_id
                JOIN `user` o ON o.id = e.owner_id
                JOIN `user` r ON r.id = b.renter_id WHERE 1 = 1";
        $p = [];
        foreach (['renter_id' => 'b.renter_id', 'owner_id' => 'e.owner_id', 'equipment_id' => 'b.equipment_id', 'status' => 'b.status'] as $k => $col) {
            if (isset($f[$k]) && $f[$k] !== '') { $sql .= " AND $col = ?"; $p[] = $f[$k]; }
        }
        $query = config::getConnexion()->prepare($sql . ' ORDER BY b.start_date DESC, b.id DESC');
        $query->execute($p);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {   // jours et total calculés en PHP (même résultat sur tous les serveurs SQL)
            $r['days'] = self::days($r['start_date'], $r['end_date']);
            $r['total'] = $r['days'] * (float) $r['daily_rate_dt'];
        }
        return $rows;
    }

    public function getBookingById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `booking` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Une réservation avec le propriétaire et le nom de l'équipement. */
    public function getBookingDetails(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT b.*, e.owner_id, e.name AS equipment_name FROM `booking` b JOIN `equipment` e ON e.id = b.equipment_id WHERE b.id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateBooking(Booking $b, int $id): void {
        $sql = "UPDATE `booking` SET `equipment_id` = :equipment_id, `renter_id` = :renter_id, `start_date` = :start_date, `end_date` = :end_date, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($b) + ['id' => $id]);
    }

    public function setStatus(int $id, string $status): void {
        $query = config::getConnexion()->prepare("UPDATE `booking` SET status = :status WHERE id = :id");
        $query->execute(['id' => $id, 'status' => $status]);
    }

    public function deleteBooking(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `booking` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    private function params(Booking $b): array {
        return ['equipment_id' => $b->getEquipmentId(), 'renter_id' => $b->getRenterId(), 'start_date' => $b->getStartDate(), 'end_date' => $b->getEndDate(), 'status' => $b->getStatus()];
    }

    // ---------- Dates ----------
    /** Date du jour (Tunisie), au format Y-m-d. */
    public static function today(): string { return (new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')))->format('Y-m-d'); }

    public static function validDate(string $s): bool {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s;
    }

    /** Nombre de jours facturés (début et fin inclus). */
    public static function days(string $start, string $end): int { return (int) (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days + 1; }

    // ---------- Règles métier ----------
    public function cleanInput(array $post): array {
        return [
            'equipment_id' => (int) ($post['equipment_id'] ?? 0),
            'renter_id'    => (int) ($post['renter_id'] ?? 0),
            'start_date'   => trim((string) ($post['start_date'] ?? '')),
            'end_date'     => trim((string) ($post['end_date'] ?? '')),
            'status'       => trim((string) ($post['status'] ?? 'En attente')),
        ];
    }

    /** Vrai si une réservation CONFIRMÉE du même équipement chevauche [start, end] (hors réservation $exceptId). */
    public function overlapsConfirmed(int $equipmentId, string $start, string $end, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `booking` WHERE equipment_id = ? AND status = 'Confirmée' AND start_date <= ? AND end_date >= ? AND id <> ?");
        $query->execute([$equipmentId, $end, $start, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    /** Quand une demande est confirmée, les autres demandes en attente sur les mêmes dates sont refusées. */
    public function cancelPendingOverlaps(int $equipmentId, string $start, string $end, int $exceptId): int {
        $query = config::getConnexion()->prepare("UPDATE `booking` SET status = 'Annulée' WHERE equipment_id = ? AND status = 'En attente' AND start_date <= ? AND end_date >= ? AND id <> ?");
        $query->execute([$equipmentId, $end, $start, $exceptId]);
        return $query->rowCount();
    }

    /** Règles d'une réservation (Front et Back Office). Renvoie [champ => message]. $forbidPast : vrai pour une demande faite par un agriculteur (pas de date passée). */
    public function validate(array $d, int $id = 0, bool $forbidPast = true): array {
        $e = [];
        $eq = $d['equipment_id'] ? (new EquipmentController())->getEquipmentById($d['equipment_id']) : null;
        if (!$eq) $e['equipment_id'] = 'Équipement introuvable.';
        if (!$d['renter_id'] || !(new UserController())->getUserById($d['renter_id'])) $e['renter_id'] = 'Locataire introuvable.';
        if (!in_array($d['status'], Booking::STATUSES, true)) $e['status'] = 'Statut invalide.';

        $okStart = self::validDate($d['start_date']);
        $okEnd = self::validDate($d['end_date']);
        if (!$okStart) $e['start_date'] = 'Date de début invalide.';
        if (!$okEnd)   $e['end_date'] = 'Date de fin invalide.';
        if ($okStart && $okEnd) {
            if ($d['end_date'] < $d['start_date']) $e['end_date'] = 'La date de fin doit être après la date de début.';
            elseif (self::days($d['start_date'], $d['end_date']) > Booking::MAX_DAYS) $e['end_date'] = 'Durée maximale : ' . Booking::MAX_DAYS . ' jours.';
            if ($forbidPast && $d['start_date'] < self::today()) $e['start_date'] = 'La date de début ne peut pas être dans le passé.';
        }
        if ($eq && !isset($e['renter_id']) && (int) $eq['owner_id'] === $d['renter_id']) $e['renter_id'] = 'Le propriétaire ne peut pas réserver son propre équipement.';

        $active = in_array($d['status'], Booking::ACTIVE, true);
        if ($eq && $active && $eq['status'] === 'Maintenance') $e['equipment_id'] = 'Cet équipement est en maintenance : réservation impossible.';
        if ($eq && $active && !isset($e['start_date']) && !isset($e['end_date']) && $this->overlapsConfirmed((int) $eq['id'], $d['start_date'], $d['end_date'], $id))
            $e['start_date'] = 'Déjà réservé (réservation confirmée) sur ces dates.';
        return $e;
    }

    public function makeBooking(array $d): Booking {
        return new Booking($d['equipment_id'], $d['renter_id'], $d['start_date'], $d['end_date'], $d['status']);
    }

    // ---------- Actions du locataire ----------
    /** Annuler (en attente, ou confirmée avant son début) ou supprimer de son historique. Renvoie [succès, message]. */
    public function renterAction(int $renterId, int $id, string $action): array {
        $b = $this->getBookingById($id);
        if (!$b || (int) $b['renter_id'] !== $renterId) return [false, 'Réservation introuvable.'];
        if ($action === 'cancel') {
            if ($b['status'] === 'En attente' || ($b['status'] === 'Confirmée' && $b['start_date'] > self::today())) {
                $this->setStatus($id, 'Annulée');
                return [true, 'Réservation annulée.'];
            }
            return [false, 'Annulation impossible : la location a déjà commencé ou est terminée.'];
        }
        if ($b['status'] === 'Confirmée') return [false, 'Annulez d’abord cette réservation confirmée.'];
        $this->deleteBooking($id);
        return [true, 'Réservation supprimée de votre historique.'];
    }

    // ---------- Décisions du propriétaire ----------
    /** Confirmer, refuser ou terminer une demande reçue. Renvoie [succès, message]. */
    public function ownerDecision(int $ownerId, int $id, string $decision): array {
        $b = $this->getBookingDetails($id);
        $today = self::today();
        if (!$b || (int) $b['owner_id'] !== $ownerId) return [false, 'Demande introuvable.'];
        $db = config::getConnexion();

        if ($decision === 'confirm') {
            $eq = (new EquipmentController())->getEquipmentById((int) $b['equipment_id']);
            if ($b['status'] !== 'En attente')    return [false, 'Seule une demande « En attente » peut être confirmée.'];
            if ($b['start_date'] < $today)       return [false, 'La date de début est passée : refusez cette demande.'];
            if ($eq['status'] === 'Maintenance') return [false, 'Votre équipement est en maintenance : repassez-le « Disponible » d’abord.'];
            $db->beginTransaction();
            try {
                if ($this->overlapsConfirmed((int) $b['equipment_id'], $b['start_date'], $b['end_date'], $id)) { $db->rollBack(); return [false, 'Une autre réservation confirmée occupe déjà ces dates.']; }
                $mark = $db->prepare("UPDATE `booking` SET status = 'Confirmée' WHERE id = :id AND status = 'En attente'");
                $mark->execute(['id' => $id]);
                if ($mark->rowCount() !== 1) { $db->rollBack(); return [false, 'Cette demande n’est plus disponible.']; }
                $n = $this->cancelPendingOverlaps((int) $b['equipment_id'], $b['start_date'], $b['end_date'], $id);
                $db->commit();
            } catch (Throwable $ex) { if ($db->inTransaction()) $db->rollBack(); throw $ex; }
            return [true, 'Réservation confirmée.' . ($n ? " $n autre(s) demande(s) sur les mêmes dates refusée(s) automatiquement." : '')];
        }
        if ($decision === 'refuse') {
            if ($b['status'] !== 'En attente') return [false, 'Seule une demande « En attente » peut être refusée.'];
            $this->setStatus($id, 'Annulée');
            return [true, 'Demande refusée.'];
        }
        if ($decision === 'finish') {
            if ($b['status'] !== 'Confirmée' || $b['start_date'] > $today) return [false, 'Seule une location confirmée et commencée peut être terminée.'];
            $this->setStatus($id, 'Terminée');
            return [true, 'Location terminée : l’équipement est de retour.'];
        }
        return [false, 'Action inconnue.'];
    }

    public function stats(): array {
        $rows = config::getConnexion()->query("SELECT b.status, b.start_date, b.end_date, e.daily_rate_dt FROM `booking` b JOIN `equipment` e ON e.id = b.equipment_id")->fetchAll(PDO::FETCH_ASSOC);
        $s = ['pending' => 0, 'confirmed' => 0, 'revenue' => 0.0];
        foreach ($rows as $r) {
            if ($r['status'] === 'En attente') $s['pending']++;
            if ($r['status'] === 'Confirmée') $s['confirmed']++;
            if ($r['status'] === 'Confirmée' || $r['status'] === 'Terminée') $s['revenue'] += self::days($r['start_date'], $r['end_date']) * (float) $r['daily_rate_dt'];
        }
        return $s;
    }
}
