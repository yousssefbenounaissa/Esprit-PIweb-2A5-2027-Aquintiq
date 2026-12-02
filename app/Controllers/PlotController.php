<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/FarmController.php';
require_once __DIR__ . '/CropController.php';
require_once __DIR__ . '/ErrorController.php';
require_once __DIR__ . '/../Models/Plot.php';

/** Accès à la table `plot` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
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

    /** Lit et nettoie les champs du formulaire parcelle envoyé en POST. */
    private function readPost(): array {
        return [
            'farm_id'         => (int) ($_POST['farm_id'] ?? 0),
            'crop_id'         => (int) ($_POST['crop_id'] ?? 0),
            'label'           => trim((string) ($_POST['label'] ?? '')),
            'area_ha'         => str_replace(',', '.', trim((string) ($_POST['area_ha'] ?? ''))),
            'soil_moisture'   => trim((string) ($_POST['soil_moisture'] ?? '')),
            'soil_type'       => trim((string) ($_POST['soil_type'] ?? '')),
            'irrigation_type' => trim((string) ($_POST['irrigation_type'] ?? '')),
            'ph'              => str_replace(',', '.', trim((string) ($_POST['ph'] ?? ''))),
            'planting_date'   => trim((string) ($_POST['planting_date'] ?? '')),
            'notes'           => trim((string) ($_POST['notes'] ?? '')),
        ];
    }

    /** Construit l'objet Plot à partir des données validées. */
    private function makePlot(array $d): Plot {
        $n = fn(string $k) => $d[$k] === '' ? null : $d[$k];
        return new Plot($d['farm_id'], $d['crop_id'] ?: null, $d['label'], round((float) $d['area_ha'], 2),
                        $d['soil_moisture'] === '' ? null : (int) $d['soil_moisture'], $n('soil_type'), $n('irrigation_type'),
                        $d['ph'] === '' ? null : round((float) $d['ph'], 1), $n('planting_date'), $n('notes'));
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Action « delete-plot » (aucune vue : traitement puis redirection) */
    public function delete(): void {
        // Suppression d'une parcelle : POST + jeton CSRF.

        requireRole('Administrateur');
        $farmId = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $plotC = new PlotController();
                    $plot  = $plotC->getPlotById((int) ($_POST['id'] ?? 0));
                    if (!$plot) flash('err', 'Parcelle introuvable.');
                    else { $farmId = (int) $plot['farm_id']; $plotC->deletePlot((int) $plot['id']); flash('ok', 'Parcelle « ' . $plot['label'] . ' » supprimée.'); }
                } catch (PDOException $e) {
                    flash('err', 'Suppression impossible : cette parcelle est liée à d’autres données (événements d’irrigation…).');
                }
            }
        }
        redirect('admin-plots', $farmId ? ['farm' => $farmId] : []);
    }

    /** Page « plot-form » (vue : app/Views/pages/plot-form.php) */
    public function form(): void {
        // Ajouter (sans ?id=, ou avec ?farm=ID pour présélectionner la ferme) ou modifier (?id=3) une parcelle.

        requireRole('Administrateur');
        $plotC = new PlotController();
        $errors = []; $edit = null; $d = [];
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

        try {
            $farms = (new FarmController())->getAllFarms();
            $crops = (new CropController())->getAllCrops();
            if ($id !== null) {
                $edit = $plotC->getPlotById($id);
                if (!$edit) { flash('err', 'Parcelle introuvable.'); redirect('admin-plots'); }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-plot-form', $id ? ['id' => $id] : []); }
                $d = $this->readPost();
                $errors = $plotC->validate($d, $id);   // validation PHP (la même que le JS)
                if (!$errors) {
                    $plot = $this->makePlot($d);
                    if ($id === null) { $plotC->addPlot($plot); flash('ok', 'Parcelle créée.'); }
                    else              { $plotC->updatePlot($plot, $id); flash('ok', 'Parcelle modifiée.'); }
                    redirect('admin-plots', ['farm' => $d['farm_id']]);   // POST → Redirect → GET
                }
            }
        } catch (PDOException $e) {
            $farms = $farms ?? []; $crops = $crops ?? [];
            $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
        }

        $preFarm = isset($_GET['farm']) ? (int) $_GET['farm'] : 0;
        $f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'farm_id' && $preFarm ? $preFarm : ''));
        $err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
        $cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
        $flash = takeFlash();
        $title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une parcelle | AQUINTIQ'; $currentPage = 'admin-farms';
        $extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
        $this->render('plot-form', get_defined_vars(), null, 'back');
    }

    /** Page « plots-liste » (vue : app/Views/pages/plots-liste.php) */
    public function index(): void {
        // Module Fermes & Parcelles (Back Office) : liste des parcelles, filtrable par ferme (?farm=ID).

        requireRole('Administrateur');
        $farmId = isset($_GET['farm']) && (int) $_GET['farm'] > 0 ? (int) $_GET['farm'] : null;
        try {
            $farms = (new FarmController())->getAllFarms();
            $plots = (new PlotController())->getPlotsWithDetails($farmId);
        } catch (PDOException $e) {
            $farms = $plots = [];
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }
        $flash = takeFlash();
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $title = 'Admin – Parcelles | AQUINTIQ'; $currentPage = 'admin-farms';
        $extraScripts = '<script src="' . asset('js/users.js') . '"></script>';   // confirmation avant suppression (data-confirm)
        $this->render('plots-liste', get_defined_vars(), null, 'back');
    }

    /** Page « plot-form » Front Office (vue : my-plot-form.php) : l'agriculteur ajoute (?farm=ID) ou modifie (?id=3) une parcelle de SA ferme. */
    public function frontForm(): void {
        $me = requireAuth();
        if (($me['role'] ?? '') === 'Administrateur') redirect('admin-plot-form', isset($_GET['id']) ? ['id' => (int) $_GET['id']] : (isset($_GET['farm']) ? ['farm' => (int) $_GET['farm']] : []));
        $farmC = new FarmController();
        $errors = []; $edit = null; $d = [];
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        try {
            if ($id !== null) {
                $edit = $this->getPlotById($id);
                $farm = $edit ? $farmC->getFarmById((int) $edit['farm_id']) : null;
            } else {
                $farm = $farmC->getFarmById((int) ($_GET['farm'] ?? 0));
            }
            if (!$farm) { (new ErrorController())->notFound(); return; }
            if (!$farmC->canManage($farm, $me)) { (new ErrorController())->forbidden(); return; }
            $crops = (new CropController())->getAllCrops();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('plot-form', $id ? ['id' => $id] : ['farm' => (int) $farm['id']]); }
                $d = $this->readPost();
                $d['farm_id'] = (int) $farm['id'];     // la ferme est imposée : on ne peut pas ajouter de parcelle chez quelqu'un d'autre
                $errors = $this->validate($d, $id);
                if (!$errors) {
                    $plot = $this->makePlot($d);
                    if ($id === null) { $this->addPlot($plot); flash('ok', 'Parcelle ajoutée.'); }
                    else              { $this->updatePlot($plot, $id); flash('ok', 'Parcelle modifiée.'); }
                    redirect('farm', ['id' => (int) $farm['id']]);   // POST → Redirect → GET
                }
            }
        } catch (PDOException $e) {
            $farm = $farm ?? ['id' => 0, 'name' => '', 'area_ha' => 0]; $crops = $crops ?? [];
            $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
        }
        $free = max((float) $farm['area_ha'] - $this->areaUsed((int) $farm['id'], $id), 0);
        $f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
        $err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
        $cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
        $flash = takeFlash();
        $title = ($edit ? 'Modifier la parcelle' : 'Ajouter une parcelle') . ' | AQUINTIQ'; $currentPage = 'farms';
        $extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
        $this->render('my-plot-form', get_defined_vars(), null, 'front');
    }

    /** Action « plot-delete » Front Office : l'agriculteur supprime une parcelle de sa ferme (POST + jeton CSRF). */
    public function frontDelete(): void {
        $me = requireAuth();
        $farmId = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $plot = $this->getPlotById((int) ($_POST['id'] ?? 0));
                    $farm = $plot ? (new FarmController())->getFarmById((int) $plot['farm_id']) : null;
                    if (!$plot || !$farm || !(new FarmController())->canManage($farm, $me)) flash('err', 'Parcelle introuvable.');
                    else { $farmId = (int) $farm['id']; $this->deletePlot((int) $plot['id']); flash('ok', 'Parcelle « ' . $plot['label'] . ' » supprimée.'); }
                } catch (PDOException $e) {
                    flash('err', 'Suppression impossible : cette parcelle est liée à d’autres données (événements d’irrigation…).');
                }
            }
        }
        $farmId ? redirect('farm', ['id' => $farmId]) : redirect('farms');
    }
}
