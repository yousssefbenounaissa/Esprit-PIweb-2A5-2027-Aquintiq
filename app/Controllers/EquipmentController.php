<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Equipment.php';

/** Accès à la table `equipment` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class EquipmentController extends Controller {

    public function addEquipment(Equipment $equipment): int {
        $sql = "INSERT INTO `equipment` (`owner_id`, `name`, `type`, `daily_rate_dt`, `status`) VALUES (:owner_id, :name, :type, :daily_rate_dt, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'owner_id' => $equipment->getOwnerId(),
            'name' => $equipment->getName(),
            'type' => $equipment->getType(),
            'daily_rate_dt' => $equipment->getDailyRateDt(),
            'status' => $equipment->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllEquipments(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `equipment` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEquipmentById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `equipment` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateEquipment(Equipment $equipment, int $id): void {
        $sql = "UPDATE `equipment` SET `owner_id` = :owner_id, `name` = :name, `type` = :type, `daily_rate_dt` = :daily_rate_dt, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'owner_id' => $equipment->getOwnerId(),
            'name' => $equipment->getName(),
            'type' => $equipment->getType(),
            'daily_rate_dt' => $equipment->getDailyRateDt(),
            'status' => $equipment->getStatus()
        ]);
    }

    public function deleteEquipment(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `equipment` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
