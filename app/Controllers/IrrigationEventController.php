<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/IrrigationEvent.php';

/** Accès à la table `irrigation_event` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class IrrigationEventController extends Controller {

    public function addIrrigationEvent(IrrigationEvent $irrigationEvent): int {
        $sql = "INSERT INTO `irrigation_event` (`pump_id`, `plot_id`, `started_at`, `duration_min`, `volume_l`, `trigger_type`) VALUES (:pump_id, :plot_id, :started_at, :duration_min, :volume_l, :trigger_type)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'pump_id' => $irrigationEvent->getPumpId(),
            'plot_id' => $irrigationEvent->getPlotId(),
            'started_at' => $irrigationEvent->getStartedAt(),
            'duration_min' => $irrigationEvent->getDurationMin(),
            'volume_l' => $irrigationEvent->getVolumeL(),
            'trigger_type' => $irrigationEvent->getTriggerType()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllIrrigationEvents(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `irrigation_event` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getIrrigationEventById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `irrigation_event` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateIrrigationEvent(IrrigationEvent $irrigationEvent, int $id): void {
        $sql = "UPDATE `irrigation_event` SET `pump_id` = :pump_id, `plot_id` = :plot_id, `started_at` = :started_at, `duration_min` = :duration_min, `volume_l` = :volume_l, `trigger_type` = :trigger_type WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'pump_id' => $irrigationEvent->getPumpId(),
            'plot_id' => $irrigationEvent->getPlotId(),
            'started_at' => $irrigationEvent->getStartedAt(),
            'duration_min' => $irrigationEvent->getDurationMin(),
            'volume_l' => $irrigationEvent->getVolumeL(),
            'trigger_type' => $irrigationEvent->getTriggerType()
        ]);
    }

    public function deleteIrrigationEvent(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `irrigation_event` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
