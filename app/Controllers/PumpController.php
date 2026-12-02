<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Pump.php';

/** Accès à la table `pump` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PumpController extends Controller {

    public function addPump(Pump $pump): int {
        $sql = "INSERT INTO `pump` (`farm_id`, `model`, `power_w`, `mode`, `status`) VALUES (:farm_id, :model, :power_w, :mode, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'farm_id' => $pump->getFarmId(),
            'model' => $pump->getModel(),
            'power_w' => $pump->getPowerW(),
            'mode' => $pump->getMode(),
            'status' => $pump->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPumps(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `pump` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPumpById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `pump` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePump(Pump $pump, int $id): void {
        $sql = "UPDATE `pump` SET `farm_id` = :farm_id, `model` = :model, `power_w` = :power_w, `mode` = :mode, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'farm_id' => $pump->getFarmId(),
            'model' => $pump->getModel(),
            'power_w' => $pump->getPowerW(),
            'mode' => $pump->getMode(),
            'status' => $pump->getStatus()
        ]);
    }

    public function deletePump(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `pump` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
