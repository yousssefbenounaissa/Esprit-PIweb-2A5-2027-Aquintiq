<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/PlanTask.php';
require_once __DIR__ . '/PlantingPlanController.php';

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

    // ---------- Requêtes avec jointures ----------
    /** Toutes les tâches avec le plan, la ferme et la culture (Back Office). */
    public function getAllWithPlan(): array {
        return config::getConnexion()->query("SELECT t.*, p.season, p.start_date AS plan_start, p.end_date AS plan_end, f.name AS farm_name, c.name AS crop_name
            FROM `plan_task` t JOIN `planting_plan` p ON p.id = t.plan_id JOIN `farm` f ON f.id = p.farm_id JOIN `crop` c ON c.id = p.crop_id
            ORDER BY t.due_date ASC, t.id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTasksByPlan(int $planId): array {
        $query = config::getConnexion()->prepare("SELECT * FROM `plan_task` WHERE plan_id = ? ORDER BY due_date ASC, id ASC");
        $query->execute([$planId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Tâches regroupées par plan. */
    public function getTasksByPlanIds(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) return [];
        $query = config::getConnexion()->prepare("SELECT * FROM `plan_task` WHERE plan_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY due_date ASC, id ASC");
        $query->execute($ids);
        $out = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int) $row['plan_id']][] = $row;
        return $out;
    }

    public function titleExists(int $planId, string $title, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `plan_task` WHERE plan_id = ? AND LOWER(title) = LOWER(?) AND id <> ?");
        $query->execute([$planId, $title, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    public function deleteTasksOfPlan(int $planId): void {
        config::getConnexion()->prepare("DELETE FROM `plan_task` WHERE plan_id = ?")->execute([$planId]);
    }

    public function setDone(int $id, bool $done): void {
        config::getConnexion()->prepare("UPDATE `plan_task` SET done = ? WHERE id = ?")->execute([$done ? 1 : 0, $id]);
    }

    // ---------- Règles métier ----------
    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['plan_id' => $g('plan_id'), 'title' => $g('title'), 'due_date' => $g('due_date'), 'done' => isset($post['done']) ? '1' : ''];
    }

    /** Validation PHP (identique au JavaScript). T1 titre 3-120, T2 échéance dans la période du plan, T3 titre unique dans le plan. */
    public function validate(array $d, int $id = 0): array {
        $e = [];
        $plan = ctype_digit($d['plan_id']) ? (new PlantingPlanController())->getPlantingPlanById((int) $d['plan_id']) : null;
        if (!$plan) $e['plan_id'] = 'Plan invalide.';
        $len = mb_strlen($d['title']);
        if ($len < 3 || $len > 120) $e['title'] = 'Titre : 3 à 120 caractères.';
        if (!PlantingPlanController::validDate($d['due_date'])) $e['due_date'] = 'Date d’échéance invalide.';
        elseif ($plan && ($d['due_date'] < $plan['start_date'] || $d['due_date'] > $plan['end_date'])) $e['due_date'] = 'L’échéance doit être entre le ' . $plan['start_date'] . ' et le ' . $plan['end_date'] . '.';
        if ($id > 0 && !$this->getPlanTaskById($id)) $e['title'] = 'Tâche introuvable.';
        if (!isset($e['plan_id']) && !isset($e['title']) && $this->titleExists((int) $d['plan_id'], $d['title'], $id)) $e['title'] = 'Une tâche avec ce titre existe déjà dans ce plan.';
        return $e;
    }

    public function makeTask(array $d): PlanTask {
        return new PlanTask((int) $d['plan_id'], $d['title'], $d['due_date'], $d['done'] === '1');
    }
}
