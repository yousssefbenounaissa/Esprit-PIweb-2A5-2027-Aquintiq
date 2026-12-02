<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/PlantingPlan.php';

/** Accès à la table `planting_plan` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PlantingPlanController extends Controller {

    public function addPlantingPlan(PlantingPlan $plantingPlan): int {
        $sql = "INSERT INTO `planting_plan` (`farm_id`, `crop_id`, `season`, `start_date`, `end_date`) VALUES (:farm_id, :crop_id, :season, :start_date, :end_date)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'farm_id' => $plantingPlan->getFarmId(),
            'crop_id' => $plantingPlan->getCropId(),
            'season' => $plantingPlan->getSeason(),
            'start_date' => $plantingPlan->getStartDate(),
            'end_date' => $plantingPlan->getEndDate()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPlantingPlans(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `planting_plan` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlantingPlanById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `planting_plan` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePlantingPlan(PlantingPlan $plantingPlan, int $id): void {
        $sql = "UPDATE `planting_plan` SET `farm_id` = :farm_id, `crop_id` = :crop_id, `season` = :season, `start_date` = :start_date, `end_date` = :end_date WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'farm_id' => $plantingPlan->getFarmId(),
            'crop_id' => $plantingPlan->getCropId(),
            'season' => $plantingPlan->getSeason(),
            'start_date' => $plantingPlan->getStartDate(),
            'end_date' => $plantingPlan->getEndDate()
        ]);
    }

    public function deletePlantingPlan(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `planting_plan` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
