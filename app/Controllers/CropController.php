<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Crop.php';

/** Accès à la table `crop` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class CropController extends Controller {

    public function addCrop(Crop $crop): int {
        $sql = "INSERT INTO `crop` (`name`, `water_need_mm`) VALUES (:name, :water_need_mm)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'name' => $crop->getName(),
            'water_need_mm' => $crop->getWaterNeedMm()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllCrops(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `crop` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCropById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `crop` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateCrop(Crop $crop, int $id): void {
        $sql = "UPDATE `crop` SET `name` = :name, `water_need_mm` = :water_need_mm WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'name' => $crop->getName(),
            'water_need_mm' => $crop->getWaterNeedMm()
        ]);
    }

    public function deleteCrop(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `crop` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
