<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Farm.php';

/** Accès à la table `farm` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class FarmController extends Controller {

    public function addFarm(Farm $farm): int {
        $sql = "INSERT INTO `farm` (`owner_id`, `technician_id`, `name`, `region`, `area_ha`) VALUES (:owner_id, :technician_id, :name, :region, :area_ha)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'owner_id' => $farm->getOwnerId(),
            'technician_id' => $farm->getTechnicianId(),
            'name' => $farm->getName(),
            'region' => $farm->getRegion(),
            'area_ha' => $farm->getAreaHa()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllFarms(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `farm` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFarmById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `farm` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateFarm(Farm $farm, int $id): void {
        $sql = "UPDATE `farm` SET `owner_id` = :owner_id, `technician_id` = :technician_id, `name` = :name, `region` = :region, `area_ha` = :area_ha WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'owner_id' => $farm->getOwnerId(),
            'technician_id' => $farm->getTechnicianId(),
            'name' => $farm->getName(),
            'region' => $farm->getRegion(),
            'area_ha' => $farm->getAreaHa()
        ]);
    }

    public function deleteFarm(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `farm` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
