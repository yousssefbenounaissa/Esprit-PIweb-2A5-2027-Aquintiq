<?php
require_once __DIR__ . '/PlotController.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/PlantingPlan.php';
require_once __DIR__ . '/FarmController.php';
require_once __DIR__ . '/CropController.php';
require_once __DIR__ . '/PlanTaskController.php';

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

    // ---------- Requêtes avec jointures ----------
    /** Plans avec nom de ferme, de culture et avancement des tâches. $userId = null : tous (administrateur) ; sinon fermes dont l'utilisateur est propriétaire ou technicien. */
    public function getPlansWithDetails(?int $userId = null): array {
        $sql = "SELECT p.*, f.name AS farm_name, f.owner_id AS farm_owner_id, c.name AS crop_name,
                    (SELECT COUNT(*) FROM `plan_task` t WHERE t.plan_id = p.id) AS tasks_total,
                    (SELECT COUNT(*) FROM `plan_task` t WHERE t.plan_id = p.id AND t.done = 1) AS tasks_done
                FROM `planting_plan` p JOIN `farm` f ON f.id = p.farm_id JOIN `crop` c ON c.id = p.crop_id";
        $params = [];
        if ($userId !== null) {
            $sql .= " WHERE f.owner_id = ? OR f.technician_id = ? OR EXISTS (SELECT 1 FROM `farm_technician` ft WHERE ft.farm_id = f.id AND ft.user_id = ?)";
            $params = [$userId, $userId, $userId];
        }
        $query = config::getConnexion()->prepare($sql . " ORDER BY p.start_date DESC, p.id DESC");
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un plan existe-t-il déjà (hors $exceptId) pour la même ferme et la même culture sur une période qui chevauche ? */
    public function overlaps(int $farmId, int $cropId, string $start, string $end, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `planting_plan` WHERE farm_id = ? AND crop_id = ? AND start_date <= ? AND end_date >= ? AND id <> ?");
        $query->execute([$farmId, $cropId, $end, $start, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    /** L'utilisateur peut-il suivre ce plan (propriétaire / technicien de la ferme, ou administrateur) ? */
    public function canFollow(array $plan, array $me): bool {
        if (($me['role'] ?? '') === 'Administrateur') return true;
        $farmC = new FarmController(); $farm = $farmC->getFarmById((int) $plan['farm_id']);
        if (!$farm) return false;
        $uid = (int) $me['id'];
        return (int) $farm['owner_id'] === $uid || (int) ($farm['technician_id'] ?? 0) === $uid || $farmC->isLinkedTechnician((int) $farm['id'], $uid);
    }

    /** Fermes que cet utilisateur peut planifier : les siennes (agriculteur) ou celles qui lui sont affectées (technicien) ; toutes pour l'administrateur. */
    public function planningFarms(array $me): array {
        $fc = new FarmController();
        return match ($me['role'] ?? '') {
            'Administrateur' => $fc->getFarmsWithDetails(),
            'Agriculteur'    => $fc->getFarmsWithDetails((int) $me['id']),
            'Technicien'     => $fc->getFarmsWithDetails(null, (int) $me['id']),
            default          => [],
        };
    }

    /** Résout la culture depuis la parcelle choisie (la parcelle doit appartenir à la ferme). Renvoie [crop_id, erreur]. */
    public function cropFromPlot(string $plotId, int $farmId): array {
        if ($plotId === '' || !ctype_digit($plotId)) return ['', 'Choisissez une parcelle.'];
        $pl = (new PlotController())->getPlotById((int) $plotId);
        if (!$pl || (int) $pl['farm_id'] !== $farmId) return ['', 'Parcelle invalide pour cette ferme.'];
        if (empty($pl['crop_id'])) return ['', 'Cette parcelle n’a pas de culture : ajoutez-en une dans la parcelle.'];
        return [(string) $pl['crop_id'], null];
    }

    // ---------- Règles métier ----------
    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['farm_id' => $g('farm_id'), 'crop_id' => $g('crop_id'), 'season' => $g('season'), 'start_date' => $g('start_date'), 'end_date' => $g('end_date')];
    }

    public static function validDate(string $v): bool {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v;
    }

    /** Validation PHP (identique au JavaScript). P1 fin après début, P2 pas de chevauchement (même ferme + culture), P3 les tâches restent dans la période. */
    public function validate(array $d, int $id = 0): array {
        $e = [];
        if (!ctype_digit($d['farm_id']) || !(new FarmController())->getFarmById((int) $d['farm_id'])) $e['farm_id'] = 'Ferme invalide.';
        if (!ctype_digit($d['crop_id']) || !(new CropController())->getCropById((int) $d['crop_id'])) $e['crop_id'] = 'Culture invalide.';
        if (!in_array($d['season'], PlantingPlan::SEASONS, true)) $e['season'] = 'Saison invalide.';
        $okS = self::validDate($d['start_date']); $okE = self::validDate($d['end_date']);
        if (!$okS) $e['start_date'] = 'Date de début invalide.';
        if (!$okE) $e['end_date'] = 'Date de fin invalide.';
        if ($okS && $okE && $d['end_date'] <= $d['start_date']) $e['end_date'] = 'La date de fin doit être après la date de début.';
        if ($id > 0 && !$this->getPlantingPlanById($id)) $e['farm_id'] = 'Plan introuvable.';
        if (!$e && $this->overlaps((int) $d['farm_id'], (int) $d['crop_id'], $d['start_date'], $d['end_date'], $id)) $e['start_date'] = 'Un plan existe déjà pour cette ferme et cette culture sur cette période.';
        if (!$e && $id > 0) {
            foreach ((new PlanTaskController())->getTasksByPlan($id) as $t) {
                if ($t['due_date'] !== null && ($t['due_date'] < $d['start_date'] || $t['due_date'] > $d['end_date'])) { $e['end_date'] = 'La tâche « ' . $t['title'] . ' » sortirait de ces dates : modifiez-la d’abord.'; break; }
            }
        }
        return $e;
    }

    public function makePlan(array $d): PlantingPlan {
        return new PlantingPlan((int) $d['farm_id'], (int) $d['crop_id'], $d['season'], $d['start_date'], $d['end_date']);
    }
}
