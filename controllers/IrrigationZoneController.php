<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/irrigation.php';
require_once __DIR__ . '/../models/IrrigationZone.php';
require_once __DIR__ . '/FarmController.php';
require_once __DIR__ . '/PlotController.php';
require_once __DIR__ . '/CropController.php';

/** Accès à la table `irrigation_zone` (PDO, requêtes préparées) et règles métier des zones d'irrigation. Les erreurs PDO remontent à la page, qui affiche un message. */
class IrrigationZoneController extends Controller {

    public function __construct() { irrigationEnsureSchema(); }

    public function addZone(IrrigationZone $z): int {
        $db = config::getConnexion();
        $db->prepare("INSERT INTO `irrigation_zone` (`farm_id`, `plot_id`, `crop_id`, `name`, `area_m2`, `min_moisture`, `target_moisture`, `max_moisture`, `max_duration_min`, `soil_moisture`)
                      VALUES (:farm_id, :plot_id, :crop_id, :name, :area_m2, :min_moisture, :target_moisture, :max_moisture, :max_duration_min, :soil_moisture)")->execute($this->params($z));
        return (int) $db->lastInsertId();
    }

    public function getAllZones(): array {
        return config::getConnexion()->query("SELECT * FROM `irrigation_zone` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getZoneById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `irrigation_zone` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateZone(IrrigationZone $z, int $id): void {
        $p = $this->params($z); $p['id'] = $id;
        config::getConnexion()->prepare("UPDATE `irrigation_zone` SET `farm_id` = :farm_id, `plot_id` = :plot_id, `crop_id` = :crop_id, `name` = :name, `area_m2` = :area_m2, `min_moisture` = :min_moisture,
            `target_moisture` = :target_moisture, `max_moisture` = :max_moisture, `max_duration_min` = :max_duration_min, `soil_moisture` = :soil_moisture WHERE id = :id")->execute($p);
    }

    /** Supprime la zone ; son historique reste (zone_id passe à NULL, le nom est conservé) et ses programmations partent avec elle. */
    public function deleteZone(int $id): void {
        $db = config::getConnexion();
        $db->prepare("UPDATE `irrigation_operation` SET zone_id = NULL WHERE zone_id = :id")->execute(['id' => $id]);   // (SQLite ne fait pas le SET NULL tout seul)
        $db->prepare("DELETE FROM `irrigation_schedule` WHERE zone_id = :id")->execute(['id' => $id]);
        $db->prepare("DELETE FROM `irrigation_zone` WHERE id = :id")->execute(['id' => $id]);
    }

    private function params(IrrigationZone $z): array {
        return ['farm_id' => $z->getFarmId(), 'plot_id' => $z->getPlotId(), 'crop_id' => $z->getCropId(), 'name' => $z->getName(), 'area_m2' => $z->getAreaM2(),
            'min_moisture' => $z->getMinMoisture(), 'target_moisture' => $z->getTargetMoisture(), 'max_moisture' => $z->getMaxMoisture(),
            'max_duration_min' => $z->getMaxDurationMin(), 'soil_moisture' => $z->getSoilMoisture()];
    }

    // ---------- Requêtes avec jointures ----------

    /** Zones avec nom de ferme, de parcelle et de culture, et l'opération en cours s'il y en a une. $farmIds : null = toutes les fermes. */
    public function getZonesWithDetails(?array $farmIds = null): array {
        if ($farmIds !== null && !$farmIds) return [];
        $sql = "SELECT z.*, f.name AS farm_name, p.label AS plot_label, c.name AS crop_name,
                    (SELECT o.id FROM `irrigation_operation` o WHERE o.zone_id = z.id AND o.status = 'En cours' ORDER BY o.id DESC LIMIT 1) AS running_op,
                    (SELECT COUNT(*) FROM `irrigation_schedule` s WHERE s.zone_id = z.id) AS schedules_count
                FROM `irrigation_zone` z JOIN `farm` f ON f.id = z.farm_id LEFT JOIN `plot` p ON p.id = z.plot_id LEFT JOIN `crop` c ON c.id = z.crop_id";
        $params = [];
        if ($farmIds !== null) { $sql .= ' WHERE z.farm_id IN (' . implode(',', array_fill(0, count($farmIds), '?')) . ')'; $params = array_values($farmIds); }
        $query = config::getConnexion()->prepare($sql . ' ORDER BY f.name, z.name');
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Parcelles de la ferme qui n'ont pas encore de zone d'irrigation. */
    public function plotsWithoutZone(int $farmId): array {
        $q = config::getConnexion()->prepare("SELECT p.id, p.label, p.crop_id, p.area_ha, p.soil_moisture, c.name AS crop_name
            FROM `plot` p LEFT JOIN `crop` c ON c.id = p.crop_id
            WHERE p.farm_id = ? AND p.id NOT IN (SELECT plot_id FROM `irrigation_zone` WHERE plot_id IS NOT NULL) ORDER BY p.id");
        $q->execute([$farmId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Crée une zone par parcelle sans zone (nom, culture, surface et humidité repris de la parcelle). Retourne le nombre de zones créées. */
    public function createFromPlots(int $farmId): int {
        $n = 0;
        foreach ($this->plotsWithoutZone($farmId) as $p) {
            $name = 'Zone ' . mb_substr((string) $p['label'], 0, 52);
            if ($this->nameExistsInFarm($name, $farmId)) $name = mb_substr($name, 0, 48) . ' #' . (int) $p['id'];
            $area = max(1.0, round((float) $p['area_ha'] * 10000, 2));
            $moist = $p['soil_moisture'] === null ? 50 : max(0, min(100, (int) $p['soil_moisture']));
            $this->addZone($this->makeZone(['farm_id' => $farmId, 'plot_id' => (int) $p['id'], 'crop_id' => $p['crop_id'] ? (int) $p['crop_id'] : '', 'name' => $name, 'area_m2' => $area,
                'min_moisture' => 40, 'target_moisture' => 60, 'max_moisture' => 80, 'max_duration_min' => 60, 'soil_moisture' => $moist]));
            $n++;
        }
        return $n;
    }

    /** Fermes que cet utilisateur peut piloter : les siennes (agriculteur), celles où il est technicien, toutes (administrateur). */
    public function farmsFor(array $me): array {
        $fc = new FarmController();
        return match ($me['role'] ?? '') {
            'Administrateur' => $fc->getFarmsWithDetails(),
            'Agriculteur'    => $fc->getFarmsWithDetails((int) $me['id']),
            'Technicien'     => $fc->getFarmsWithDetails(null, (int) $me['id']),
            default          => [],
        };
    }

    public function farmIdsFor(array $me): array { return array_map('intval', array_column($this->farmsFor($me), 'id')); }

    /** L'utilisateur peut-il piloter cette ferme ? */
    public function canUseFarm(int $farmId, array $me): bool { return in_array($farmId, $this->farmIdsFor($me), true); }

    /** L'utilisateur peut-il piloter cette zone (via sa ferme) ? */
    public function canUse(array $zone, array $me): bool { return $this->canUseFarm((int) $zone['farm_id'], $me); }

    public function nameExistsInFarm(string $name, int $farmId, ?int $exceptId = null): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `irrigation_zone` WHERE LOWER(name) = LOWER(:n) AND farm_id = :f AND id <> :id");
        $query->execute(['n' => $name, 'f' => $farmId, 'id' => $exceptId ?? 0]);
        return (int) $query->fetchColumn() > 0;
    }

    /** Une zone existe-t-elle déjà pour cette parcelle ? */
    public function plotTaken(int $plotId, ?int $exceptId = null): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `irrigation_zone` WHERE plot_id = :p AND id <> :id");
        $query->execute(['p' => $plotId, 'id' => $exceptId ?? 0]);
        return (int) $query->fetchColumn() > 0;
    }

    /** Une opération est-elle en cours dans cette zone ? */
    public function isIrrigating(int $zoneId): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `irrigation_operation` WHERE zone_id = :z AND status = 'En cours'");
        $query->execute(['z' => $zoneId]);
        return (int) $query->fetchColumn() > 0;
    }

    // ---------- Validation et règles métier ----------

    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['farm_id' => $g('farm_id'), 'plot_id' => $g('plot_id'), 'crop_id' => $g('crop_id'), 'name' => $g('name'), 'area_m2' => str_replace(',', '.', $g('area_m2')),
            'min_moisture' => $g('min_moisture'), 'target_moisture' => $g('target_moisture'), 'max_moisture' => $g('max_moisture'),
            'max_duration_min' => $g('max_duration_min'), 'soil_moisture' => $g('soil_moisture')];
    }

    private static function intIn(string $v, int $min, int $max): ?int { return ctype_digit($v) && (int) $v >= $min && (int) $v <= $max ? (int) $v : null; }

    /** Validation PHP (identique au JavaScript). Z1 nom 2-60 unique dans la ferme, Z2 surface > 0, Z3 seuils 0-100 avec min < cible < max, Z4 durée max 1-240 min,
     *  Z5 la parcelle appartient à la ferme et n'a pas déjà une zone, Z6 humidité actuelle 0-100, Z7 pas de changement de ferme pendant un arrosage. */
    public function validate(array $d, ?int $id): array {
        $e = [];
        $farm = ctype_digit($d['farm_id']) ? (new FarmController())->getFarmById((int) $d['farm_id']) : null;
        if (!$farm) $e['farm_id'] = 'Choisissez une ferme.';
        $len = mb_strlen($d['name']);
        if ($len < 2 || $len > 60) $e['name'] = 'Nom : 2 à 60 caractères.';
        elseif ($farm && $this->nameExistsInFarm($d['name'], (int) $farm['id'], $id)) $e['name'] = 'Cette ferme a déjà une zone de ce nom.';
        if (!is_numeric($d['area_m2']) || (float) $d['area_m2'] <= 0 || (float) $d['area_m2'] > 10000000) $e['area_m2'] = 'Surface : un nombre supérieur à 0 (en m²).';
        $mn = self::intIn($d['min_moisture'], 0, 100); $tg = self::intIn($d['target_moisture'], 0, 100); $mx = self::intIn($d['max_moisture'], 0, 100);
        if ($mn === null) $e['min_moisture'] = 'Humidité minimale : un entier de 0 à 100.';
        if ($tg === null) $e['target_moisture'] = 'Humidité cible : un entier de 0 à 100.';
        if ($mx === null) $e['max_moisture'] = 'Humidité maximale : un entier de 0 à 100.';
        if ($mn !== null && $tg !== null && $mn >= $tg) $e['target_moisture'] = 'La cible doit dépasser le minimum.';
        if ($tg !== null && $mx !== null && !isset($e['target_moisture']) && $tg >= $mx) $e['max_moisture'] = 'Le maximum doit dépasser la cible.';
        if (self::intIn($d['max_duration_min'], 1, 240) === null) $e['max_duration_min'] = 'Durée maximale : de 1 à 240 minutes.';
        if (self::intIn($d['soil_moisture'], 0, 100) === null) $e['soil_moisture'] = 'Humidité actuelle : un entier de 0 à 100.';
        if ($d['plot_id'] !== '') {
            $plot = ctype_digit($d['plot_id']) ? (new PlotController())->getPlotById((int) $d['plot_id']) : null;
            if (!$plot || !$farm || (int) $plot['farm_id'] !== (int) $farm['id']) $e['plot_id'] = 'Cette parcelle n’appartient pas à la ferme choisie.';
            elseif ($this->plotTaken((int) $plot['id'], $id)) $e['plot_id'] = 'Cette parcelle a déjà une zone d’irrigation.';
        }
        if ($d['crop_id'] !== '' && (!ctype_digit($d['crop_id']) || !(new CropController())->getCropById((int) $d['crop_id']))) $e['crop_id'] = 'Culture invalide.';
        if ($id !== null) {
            $old = $this->getZoneById($id);
            if (!$old) $e['name'] = 'Zone introuvable.';
            elseif ($farm && (int) $old['farm_id'] !== (int) $farm['id'] && $this->isIrrigating($id)) $e['farm_id'] = 'Arrêtez l’arrosage en cours avant de changer de ferme.';
        }
        return $e;
    }

    /** Règle de suppression : pas pendant un arrosage. Renvoie un message ou null. */
    public function deleteError(int $zoneId): ?string {
        return $this->isIrrigating($zoneId) ? 'Arrêtez l’arrosage en cours avant de supprimer cette zone.' : null;
    }

    public function makeZone(array $d): IrrigationZone {
        return new IrrigationZone((int) $d['farm_id'], $d['plot_id'] !== '' ? (int) $d['plot_id'] : null, $d['crop_id'] !== '' ? (int) $d['crop_id'] : null, $d['name'], (float) $d['area_m2'],
            (int) $d['min_moisture'], (int) $d['target_moisture'], (int) $d['max_moisture'], (int) $d['max_duration_min'], (int) $d['soil_moisture']);
    }

    /** Durée conseillée (minutes) pour atteindre l'humidité cible, plafonnée à la durée maximale de la zone. */
    public function suggestedMinutes(array $zone, int $flowLMin): int {
        $gap = max(0, (int) $zone['target_moisture'] - (int) $zone['soil_moisture']);
        if ($gap === 0 || $flowLMin <= 0) return 0;
        $litres = $gap / IRR_POINTS_PER_L_M2 * (float) $zone['area_m2'];
        return (int) max(1, min((int) $zone['max_duration_min'], ceil($litres / $flowLMin)));
    }
}
