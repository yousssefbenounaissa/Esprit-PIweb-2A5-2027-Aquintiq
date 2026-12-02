<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Plot.php';

/** Accès à la table `plot` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PlotController extends Controller {

    public function addPlot(Plot $plot): int {
        $sql = "INSERT INTO `plot` (`farm_id`, `crop_id`, `label`, `area_ha`, `soil_moisture`) VALUES (:farm_id, :crop_id, :label, :area_ha, :soil_moisture)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'farm_id' => $plot->getFarmId(),
            'crop_id' => $plot->getCropId(),
            'label' => $plot->getLabel(),
            'area_ha' => $plot->getAreaHa(),
            'soil_moisture' => $plot->getSoilMoisture()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPlots(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `plot` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlotById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `plot` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePlot(Plot $plot, int $id): void {
        $sql = "UPDATE `plot` SET `farm_id` = :farm_id, `crop_id` = :crop_id, `label` = :label, `area_ha` = :area_ha, `soil_moisture` = :soil_moisture WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'farm_id' => $plot->getFarmId(),
            'crop_id' => $plot->getCropId(),
            'label' => $plot->getLabel(),
            'area_ha' => $plot->getAreaHa(),
            'soil_moisture' => $plot->getSoilMoisture()
        ]);
    }

    public function deletePlot(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `plot` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
