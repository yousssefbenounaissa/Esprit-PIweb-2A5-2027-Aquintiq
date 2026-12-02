<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Partnership.php';

/** Accès à la table `partnership` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PartnershipController extends Controller {

    public function addPartnership(Partnership $partnership): int {
        $sql = "INSERT INTO `partnership` (`partner_id`, `title`, `start_date`, `end_date`, `status`) VALUES (:partner_id, :title, :start_date, :end_date, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'partner_id' => $partnership->getPartnerId(),
            'title' => $partnership->getTitle(),
            'start_date' => $partnership->getStartDate(),
            'end_date' => $partnership->getEndDate(),
            'status' => $partnership->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPartnerships(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `partnership` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnershipById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `partnership` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePartnership(Partnership $partnership, int $id): void {
        $sql = "UPDATE `partnership` SET `partner_id` = :partner_id, `title` = :title, `start_date` = :start_date, `end_date` = :end_date, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'partner_id' => $partnership->getPartnerId(),
            'title' => $partnership->getTitle(),
            'start_date' => $partnership->getStartDate(),
            'end_date' => $partnership->getEndDate(),
            'status' => $partnership->getStatus()
        ]);
    }

    public function deletePartnership(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `partnership` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
