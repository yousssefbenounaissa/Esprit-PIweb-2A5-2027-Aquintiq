<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/FarmController.php';
require_once __DIR__ . '/CropController.php';
require_once __DIR__ . '/../models/Plot.php';

/** Accès à la table `plot` (PDO, requêtes préparées) + règles métier. Les erreurs PDO remontent à la page, qui affiche un message. */
class PlotController extends Controller {

    public function addPlot(Plot $plot): int {
        $sql = "INSERT INTO `plot` (`farm_id`, `crop_id`, `label`, `area_ha`, `soil_moisture`, `soil_type`, `irrigation_type`, `ph`, `planting_date`, `notes`) VALUES (:farm_id, :crop_id, :label, :area_ha, :soil_moisture, :soil_type, :irrigation_type, :ph, :planting_date, :notes)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'farm_id' => $plot->getFarmId(),
            'crop_id' => $plot->getCropId(),
            'label' => $plot->getLabel(),
            'area_ha' => $plot->getAreaHa(),
            'soil_moisture' => $plot->getSoilMoisture(),
            'soil_type' => $plot->getSoilType(),
            'irrigation_type' => $plot->getIrrigationType(),
            'ph' => $plot->getPh(),
            'planting_date' => $plot->getPlantingDate(),
            'notes' => $plot->getNotes()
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
        $sql = "UPDATE `plot` SET `farm_id` = :farm_id, `crop_id` = :crop_id, `label` = :label, `area_ha` = :area_ha, `soil_moisture` = :soil_moisture, `soil_type` = :soil_type, `irrigation_type` = :irrigation_type, `ph` = :ph, `planting_date` = :planting_date, `notes` = :notes WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'farm_id' => $plot->getFarmId(),
            'crop_id' => $plot->getCropId(),
            'label' => $plot->getLabel(),
            'area_ha' => $plot->getAreaHa(),
            'soil_moisture' => $plot->getSoilMoisture(),
            'soil_type' => $plot->getSoilType(),
            'irrigation_type' => $plot->getIrrigationType(),
            'ph' => $plot->getPh(),
            'planting_date' => $plot->getPlantingDate(),
            'notes' => $plot->getNotes()
        ]);
    }

    public function deletePlot(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `plot` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    // ---------- Requêtes avec jointures ----------

    /** Parcelles avec nom de la ferme et de la culture. $farmId filtre, $farmIds limite à un ensemble de fermes (accès Front Office). */
    public function getPlotsWithDetails(?int $farmId = null, ?array $farmIds = null): array {
        if ($farmIds !== null && !$farmIds) return [];
        $sql = "SELECT p.*, f.name AS farm_name, c.name AS crop_name
                FROM `plot` p JOIN `farm` f ON f.id = p.farm_id LEFT JOIN `crop` c ON c.id = p.crop_id";
        $where = []; $params = [];
        if ($farmId !== null) { $where[] = 'p.farm_id = ?'; $params[] = $farmId; }
        if ($farmIds)         { $where[] = 'p.farm_id IN (' . implode(',', array_fill(0, count($farmIds), '?')) . ')'; array_push($params, ...$farmIds); }
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $query = config::getConnexion()->prepare($sql . ' ORDER BY p.farm_id, p.id');
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Ce libellé existe-t-il déjà dans la ferme ? (hors la parcelle $exceptId en modification) */
    public function labelExistsInFarm(string $label, int $farmId, ?int $exceptId = null): bool {
        $query = config::getConnexion()->prepare("SELECT id FROM `plot` WHERE farm_id = :farm AND LOWER(label) = LOWER(:label)");
        $query->execute(['farm' => $farmId, 'label' => $label]);
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) if ((int) $row['id'] !== (int) $exceptId) return true;
        return false;
    }

    /** Surface (ha) déjà prise par les autres parcelles de la ferme. */
    public function areaUsed(int $farmId, ?int $exceptId = null): float {
        $query = config::getConnexion()->prepare("SELECT COALESCE(SUM(area_ha), 0) FROM `plot` WHERE farm_id = :farm AND id <> :except");
        $query->execute(['farm' => $farmId, 'except' => (int) $exceptId]);
        return (float) $query->fetchColumn();
    }

    // ---------- Validation et règles métier ----------

    /** Validation PHP (la même que le JS). $d : farm_id, crop_id, label, area_ha, soil_moisture (déjà nettoyés). Renvoie [champ => message]. */
    public function validate(array $d, ?int $id): array {
        $e = [];
        $farm = $d['farm_id'] ? (new FarmController())->getFarmById((int) $d['farm_id']) : null;
        if (!$farm) $e['farm_id'] = 'Ferme invalide.';
        if (mb_strlen($d['label']) < 1 || mb_strlen($d['label']) > 40) $e['label'] = 'Nom de la parcelle : 1 à 40 caractères.';
        if (!is_numeric($d['area_ha']) || (float) $d['area_ha'] <= 0) $e['area_ha'] = 'Surface : un nombre supérieur à 0.';
        if ($d['soil_moisture'] !== '' && (!ctype_digit((string) $d['soil_moisture']) || (int) $d['soil_moisture'] > 100)) $e['soil_moisture'] = 'Humidité du sol : un entier entre 0 et 100.';
        if ($d['soil_type'] !== '' && !in_array($d['soil_type'], Plot::SOIL_TYPES, true)) $e['soil_type'] = 'Type de sol invalide.';
        if ($d['irrigation_type'] !== '' && !in_array($d['irrigation_type'], Plot::IRRIGATION_TYPES, true)) $e['irrigation_type'] = 'Type d’irrigation invalide.';
        if ($d['ph'] !== '' && (!is_numeric($d['ph']) || (float) $d['ph'] < 0 || (float) $d['ph'] > 14)) $e['ph'] = 'pH du sol : un nombre entre 0 et 14.';
        if ($d['planting_date'] !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $d['planting_date']);
            if (!$dt || $dt->format('Y-m-d') !== $d['planting_date'] || $dt->format('Y') < 2000 || $dt->format('Y') > 2100) $e['planting_date'] = 'Date de plantation invalide.';
        }
        if (mb_strlen($d['notes']) > 255) $e['notes'] = 'Remarques : 255 caractères maximum.';
        if ($d['crop_id'] && !(new CropController())->getCropById((int) $d['crop_id'])) $e['crop_id'] = 'Culture invalide.';
        if ($farm && !isset($e['label']) && $this->labelExistsInFarm($d['label'], (int) $farm['id'], $id)) $e['label'] = 'Cette ferme a déjà une parcelle de ce nom.';
        // La somme des parcelles ne peut pas dépasser la superficie de la ferme.
        if ($farm && !isset($e['area_ha'])) {
            $libre = (float) $farm['area_ha'] - $this->areaUsed((int) $farm['id'], $id);
            if ((float) $d['area_ha'] > $libre + 0.0001) $e['area_ha'] = 'Surface trop grande : il reste ' . rtrim(rtrim(number_format(max($libre, 0), 2, '.', ''), '0'), '.') . ' ha libres dans cette ferme.';
        }
        return $e;
    }


    // ---------- Aides communes (pages Back Office et Front Office) ----------

    /** Nettoie les champs du formulaire parcelle (tableau $_POST). */
    public function cleanInput(array $post): array {
        return [
            'farm_id'         => (int) ($post['farm_id'] ?? 0),
            'crop_id'         => (int) ($post['crop_id'] ?? 0),
            'label'           => trim((string) ($post['label'] ?? '')),
            'area_ha'         => str_replace(',', '.', trim((string) ($post['area_ha'] ?? ''))),
            'soil_moisture'   => trim((string) ($post['soil_moisture'] ?? '')),
            'soil_type'       => trim((string) ($post['soil_type'] ?? '')),
            'irrigation_type' => trim((string) ($post['irrigation_type'] ?? '')),
            'ph'              => str_replace(',', '.', trim((string) ($post['ph'] ?? ''))),
            'planting_date'   => trim((string) ($post['planting_date'] ?? '')),
            'notes'           => trim((string) ($post['notes'] ?? '')),
        ];
    }

    /** Construit l'objet Plot à partir des données validées. */
    public function makePlot(array $d): Plot {
        $n = fn(string $k) => $d[$k] === '' ? null : $d[$k];
        return new Plot($d['farm_id'], $d['crop_id'] ?: null, $d['label'], round((float) $d['area_ha'], 2),
                        $d['soil_moisture'] === '' ? null : (int) $d['soil_moisture'], $n('soil_type'), $n('irrigation_type'),
                        $d['ph'] === '' ? null : round((float) $d['ph'], 1), $n('planting_date'), $n('notes'));
    }
}
