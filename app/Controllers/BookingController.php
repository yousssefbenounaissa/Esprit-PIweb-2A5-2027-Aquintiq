<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Booking.php';

/** Accès à la table `booking` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class BookingController extends Controller {

    public function addBooking(Booking $booking): int {
        $sql = "INSERT INTO `booking` (`equipment_id`, `renter_id`, `start_date`, `end_date`, `status`) VALUES (:equipment_id, :renter_id, :start_date, :end_date, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'equipment_id' => $booking->getEquipmentId(),
            'renter_id' => $booking->getRenterId(),
            'start_date' => $booking->getStartDate(),
            'end_date' => $booking->getEndDate(),
            'status' => $booking->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllBookings(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `booking` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBookingById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `booking` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateBooking(Booking $booking, int $id): void {
        $sql = "UPDATE `booking` SET `equipment_id` = :equipment_id, `renter_id` = :renter_id, `start_date` = :start_date, `end_date` = :end_date, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'equipment_id' => $booking->getEquipmentId(),
            'renter_id' => $booking->getRenterId(),
            'start_date' => $booking->getStartDate(),
            'end_date' => $booking->getEndDate(),
            'status' => $booking->getStatus()
        ]);
    }

    public function deleteBooking(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `booking` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
