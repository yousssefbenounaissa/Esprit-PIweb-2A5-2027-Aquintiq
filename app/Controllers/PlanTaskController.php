<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/PlanTask.php';

/** Accès à la table `plan_task` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PlanTaskController extends Controller {

    public function addPlanTask(PlanTask $planTask): int {
        $sql = "INSERT INTO `plan_task` (`plan_id`, `title`, `due_date`, `done`) VALUES (:plan_id, :title, :due_date, :done)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'plan_id' => $planTask->getPlanId(),
            'title' => $planTask->getTitle(),
            'due_date' => $planTask->getDueDate(),
            'done' => $planTask->getDone() ? 1 : 0
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPlanTasks(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `plan_task` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlanTaskById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `plan_task` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePlanTask(PlanTask $planTask, int $id): void {
        $sql = "UPDATE `plan_task` SET `plan_id` = :plan_id, `title` = :title, `due_date` = :due_date, `done` = :done WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'plan_id' => $planTask->getPlanId(),
            'title' => $planTask->getTitle(),
            'due_date' => $planTask->getDueDate(),
            'done' => $planTask->getDone() ? 1 : 0
        ]);
    }

    public function deletePlanTask(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `plan_task` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
