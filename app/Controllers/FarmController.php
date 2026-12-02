<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/PlotController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/RoleController.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/ErrorController.php';
require_once __DIR__ . '/../Models/Farm.php';

/** Accès à la table `farm` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class FarmController extends Controller {

    public function addFarm(Farm $farm): int {
        $sql = "INSERT INTO `farm` (`owner_id`, `technician_id`, `name`, `region`, `area_ha`, `water_source`, `description`) VALUES (:owner_id, :technician_id, :name, :region, :area_ha, :water_source, :description)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'owner_id' => $farm->getOwnerId(),
            'technician_id' => $farm->getTechnicianId(),
            'name' => $farm->getName(),
            'region' => $farm->getRegion(),
            'area_ha' => $farm->getAreaHa(),
            'water_source' => $farm->getWaterSource(),
            'description' => $farm->getDescription()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllFarms(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `farm` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFarmById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `farm` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateFarm(Farm $farm, int $id): void {
        $sql = "UPDATE `farm` SET `owner_id` = :owner_id, `technician_id` = :technician_id, `name` = :name, `region` = :region, `area_ha` = :area_ha, `water_source` = :water_source, `description` = :description WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'owner_id' => $farm->getOwnerId(),
            'technician_id' => $farm->getTechnicianId(),
            'name' => $farm->getName(),
            'region' => $farm->getRegion(),
            'area_ha' => $farm->getAreaHa(),
            'water_source' => $farm->getWaterSource(),
            'description' => $farm->getDescription()
        ]);
    }

    public function deleteFarm(int $id): void {
        $db = config::getConnexion();
        $db->prepare("DELETE FROM `farm_technician` WHERE farm_id = :id")->execute(['id' => $id]);
        $query = $db->prepare("DELETE FROM `farm` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    // ---------- Requêtes avec jointures ----------

    /** Fermes avec nom du propriétaire, du technicien, nombre de parcelles et surface déjà répartie. $ownerId / $technicianId filtrent. */
    public function getFarmsWithDetails(?int $ownerId = null, ?int $technicianId = null): array {
        $sql = "SELECT f.*, o.name AS owner_name, t.name AS technician_name,
                       (SELECT COUNT(*) FROM `plot` p WHERE p.farm_id = f.id) AS plots_count,
                       (SELECT COALESCE(SUM(p.area_ha), 0) FROM `plot` p WHERE p.farm_id = f.id) AS plots_area
                FROM `farm` f
                JOIN `user` o ON o.id = f.owner_id
                LEFT JOIN `user` t ON t.id = f.technician_id";
        $where = []; $params = [];
        if ($ownerId !== null)      { $where[] = 'f.owner_id = :owner';      $params['owner'] = $ownerId; }
        if ($technicianId !== null) { $where[] = '(f.technician_id = :tech OR EXISTS (SELECT 1 FROM `farm_technician` ft WHERE ft.farm_id = f.id AND ft.user_id = :tech2))'; $params['tech'] = $technicianId; $params['tech2'] = $technicianId; }
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $query = config::getConnexion()->prepare($sql . ' ORDER BY f.id');
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Ce propriétaire a-t-il déjà une ferme de ce nom ? (hors la ferme $exceptId en modification) */
    public function nameExistsForOwner(string $name, int $ownerId, ?int $exceptId = null): bool {
        $query = config::getConnexion()->prepare("SELECT id FROM `farm` WHERE owner_id = :owner AND LOWER(name) = LOWER(:name)");
        $query->execute(['owner' => $ownerId, 'name' => $name]);
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) if ((int) $row['id'] !== (int) $exceptId) return true;
        return false;
    }

    /** Surface (ha) déjà répartie entre les parcelles de la ferme. */
    public function plotsArea(int $farmId): float {
        $query = config::getConnexion()->prepare("SELECT COALESCE(SUM(area_ha), 0) FROM `plot` WHERE farm_id = :id");
        $query->execute(['id' => $farmId]);
        return (float) $query->fetchColumn();
    }

    public function plotsCount(int $farmId): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `plot` WHERE farm_id = :id");
        $query->execute(['id' => $farmId]);
        return (int) $query->fetchColumn();
    }

    // ---------- Validation et règles métier ----------

    /** Validation PHP (la même que le JS). $d : name, region, area_ha, owner_id, technician_id (déjà nettoyés). Renvoie [champ => message]. */
    public function validate(array $d, ?int $id): array {
        $e = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 80) $e['name'] = 'Nom : 2 à 80 caractères.';
        if (mb_strlen($d['region']) > 60)                            $e['region'] = 'Région : 60 caractères maximum.';
        if (!is_numeric($d['area_ha']) || (float) $d['area_ha'] <= 0 || (float) $d['area_ha'] > 100000) $e['area_ha'] = 'Superficie : un nombre supérieur à 0 (100 000 ha maximum).';

        if ($d['water_source'] !== '' && !in_array($d['water_source'], Farm::WATER_SOURCES, true)) $e['water_source'] = 'Source d’eau invalide.';
        if (mb_strlen($d['description']) > 255)                      $e['description'] = 'Description : 255 caractères maximum.';

        $users = new UserController();
        $owner = $d['owner_id'] ? $users->getUserById((int) $d['owner_id']) : null;
        if (!$owner || (int) $owner['role_id'] !== (int) ((new RoleController())->getRoleByName('Agriculteur')['id'] ?? 0)) $e['owner_id'] = 'Le propriétaire doit être un agriculteur.';
        if ($d['technician_id']) {
            $tech = $users->getUserById((int) $d['technician_id']);
            if (!$tech || (int) $tech['role_id'] !== (int) ((new RoleController())->getRoleByName('Technicien')['id'] ?? 0)) $e['technician_id'] = 'Le technicien doit avoir le rôle Technicien.';
        }
        if (!isset($e['name']) && !isset($e['owner_id']) && $this->nameExistsForOwner($d['name'], (int) $d['owner_id'], $id)) $e['name'] = 'Ce propriétaire a déjà une ferme de ce nom.';
        // La superficie d'une ferme ne peut pas devenir inférieure à la somme de ses parcelles.
        if ($id !== null && !isset($e['area_ha']) && (float) $d['area_ha'] + 0.0001 < $this->plotsArea($id)) {
            $e['area_ha'] = 'Superficie inférieure à la somme des parcelles (' . rtrim(rtrim(number_format($this->plotsArea($id), 2, '.', ''), '0'), '.') . ' ha).';
        }
        return $e;
    }

    /** Règle de suppression : on ne supprime pas une ferme qui contient encore des parcelles. Renvoie un message ou null. */
    public function deleteError(int $farmId): ?string {
        $n = $this->plotsCount($farmId);
        return $n > 0 ? "Impossible de supprimer : cette ferme contient encore $n parcelle(s). Supprimez d’abord ses parcelles." : null;
    }


    // ---------- Techniciens d'une ferme (table farm_technician) ----------

    /** Techniciens liés à la ferme par l'agriculteur, plus le technicien principal affecté par l'administrateur (marqué 'principal'). */
    public function getTechnicians(int $farmId): array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT u.id, u.name, u.email, 0 AS principal FROM `farm_technician` ft JOIN `user` u ON u.id = ft.user_id WHERE ft.farm_id = :id ORDER BY u.name");
        $query->execute(['id' => $farmId]);
        $list = $query->fetchAll(PDO::FETCH_ASSOC);
        $farm = $this->getFarmById($farmId);
        if ($farm && $farm['technician_id']) {
            $main = (new UserController())->getUserById((int) $farm['technician_id']);
            if ($main && !in_array((int) $main['id'], array_map(fn($t) => (int) $t['id'], $list), true)) array_unshift($list, ['id' => $main['id'], 'name' => $main['name'], 'email' => $main['email'], 'principal' => 1]);
        }
        return $list;
    }

    public function isLinkedTechnician(int $farmId, int $userId): bool {
        $query = config::getConnexion()->prepare("SELECT 1 FROM `farm_technician` WHERE farm_id = :f AND user_id = :u");
        $query->execute(['f' => $farmId, 'u' => $userId]);
        return (bool) $query->fetchColumn();
    }

    public function linkTechnician(int $farmId, int $userId): void {
        config::getConnexion()->prepare("INSERT INTO `farm_technician` (farm_id, user_id) VALUES (:f, :u)")->execute(['f' => $farmId, 'u' => $userId]);
    }

    public function unlinkTechnician(int $farmId, int $userId): void {
        config::getConnexion()->prepare("DELETE FROM `farm_technician` WHERE farm_id = :f AND user_id = :u")->execute(['f' => $farmId, 'u' => $userId]);
    }

    /** Valide le formulaire « Ajouter un technicien » (e-mail + mot de passe choisi par l'agriculteur). Renvoie un message d'erreur ou null. */
    public function technicianError(array $farm, string $name, string $email, string $password, ?array $existing): ?string {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) return 'Adresse e-mail invalide.';
        if ($existing) {
            $techRole = (new RoleController())->getRoleByName('Technicien');
            if (!$techRole || (int) $existing['role_id'] !== (int) $techRole['id']) return 'Cette adresse e-mail est déjà utilisée par un autre type de compte.';
            foreach ($this->getTechnicians((int) $farm['id']) as $t) if ((int) $t['id'] === (int) $existing['id']) return 'Ce technicien est déjà ajouté à cette ferme.';
            return null;   // compte technicien existant : on le lie, le mot de passe est inutile
        }
        if ($name !== '' && (mb_strlen($name) < 2 || mb_strlen($name) > 80)) return 'Nom : 2 à 80 caractères.';
        if (strlen($password) < 8) return 'Mot de passe : 8 caractères minimum.';
        return null;
    }

    // ---------- Aides communes (pages Back Office et Front Office) ----------

    /** Lit et nettoie les champs du formulaire ferme envoyé en POST. */
    private function readPost(): array {
        return [
            'name'          => trim((string) ($_POST['name'] ?? '')),
            'region'        => trim((string) ($_POST['region'] ?? '')),
            'area_ha'       => str_replace(',', '.', trim((string) ($_POST['area_ha'] ?? ''))),
            'water_source'  => trim((string) ($_POST['water_source'] ?? '')),
            'description'   => trim((string) ($_POST['description'] ?? '')),
            'owner_id'      => (int) ($_POST['owner_id'] ?? 0),
            'technician_id' => (int) ($_POST['technician_id'] ?? 0),
        ];
    }

    /** Construit l'objet Farm à partir des données validées. */
    private function makeFarm(array $d): Farm {
        return new Farm($d['owner_id'], $d['technician_id'] ?: null, $d['name'], $d['region'] !== '' ? $d['region'] : null, round((float) $d['area_ha'], 2),
                        $d['water_source'] !== '' ? $d['water_source'] : null, $d['description'] !== '' ? $d['description'] : null);
    }

    /** Une ferme avec propriétaire, technicien, nombre de parcelles et surface répartie (ou null). */
    public function getFarmWithDetails(int $id): ?array {
        foreach ($this->getFarmsWithDetails() as $row) if ((int) $row['id'] === $id) return $row;
        return null;
    }

    /** Qui peut VOIR cette ferme ? Administrateur : toutes ; Agriculteur : les siennes ; Technicien : celles qui lui sont affectées. */
    public function canView(array $farm, array $me): bool {
        return match ($me['role'] ?? '') {
            'Administrateur' => true,
            'Agriculteur'    => (int) $farm['owner_id'] === (int) $me['id'],
            'Technicien'     => (int) ($farm['technician_id'] ?? 0) === (int) $me['id'] || $this->isLinkedTechnician((int) $farm['id'], (int) $me['id']),
            default          => false,
        };
    }

    /** Qui peut MODIFIER cette ferme (et ses parcelles) depuis le Front Office ? Son propriétaire agriculteur. */
    public function canManage(array $farm, array $me): bool {
        return ($me['role'] ?? '') === 'Agriculteur' && (int) $farm['owner_id'] === (int) $me['id'];
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Action « delete-farm » (aucune vue : traitement puis redirection) */
    public function delete(): void {
        // Suppression d'une ferme : POST + jeton CSRF. Règle : refusée tant que la ferme contient des parcelles.

        requireRole('Administrateur');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $farmC = new FarmController();
                    $farm  = $farmC->getFarmById((int) ($_POST['id'] ?? 0));
                    if (!$farm)                                          flash('err', 'Ferme introuvable.');
                    elseif ($msg = $farmC->deleteError((int) $farm['id'])) flash('err', $msg);
                    else { $farmC->deleteFarm((int) $farm['id']); flash('ok', 'Ferme « ' . $farm['name'] . ' » supprimée.'); }
                } catch (PDOException $e) {
                    flash('err', 'Suppression impossible : cette ferme est liée à d’autres données (pompes, plans de plantation…).');
                }
            }
        }
        redirect('admin-farms');
    }

    /** Page « farm-form » (vue : app/Views/pages/farm-form.php) */
    public function form(): void {
        // Ajouter (sans ?id=) ou modifier (?id=3) une ferme : même page, comme activite-form.php chez le prof.

        requireRole('Administrateur');
        $farmC = new FarmController();
        $errors = []; $edit = null; $d = [];
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

        try {
            $roleC = new RoleController(); $userC = new UserController();
            $farmerRole = (int) ($roleC->getRoleByName('Agriculteur')['id'] ?? 0);
            $techRole   = (int) ($roleC->getRoleByName('Technicien')['id'] ?? 0);
            $all = $userC->getAllUsers();
            $farmers = array_filter($all, fn($u) => (int) $u['role_id'] === $farmerRole);
            $techs   = array_filter($all, fn($u) => (int) $u['role_id'] === $techRole);
            if ($id !== null) {
                $edit = $farmC->getFarmById($id);
                if (!$edit) { flash('err', 'Ferme introuvable.'); redirect('admin-farms'); }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-farm-form', $id ? ['id' => $id] : []); }
                $d = $this->readPost();
                $errors = $farmC->validate($d, $id);   // validation PHP (la même que le JS)
                if (!$errors) {
                    $farm = $this->makeFarm($d);
                    if ($id === null) { $farmC->addFarm($farm); flash('ok', 'Ferme créée.'); }
                    else              { $farmC->updateFarm($farm, $id); flash('ok', 'Ferme modifiée.'); }
                    redirect('admin-farms');   // POST → Redirect → GET
                }
            }
        } catch (PDOException $e) {
            $farmers = $farmers ?? []; $techs = $techs ?? [];
            $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
        }

        $f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
        $err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
        $cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
        $flash = takeFlash();
        $title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une ferme | AQUINTIQ'; $currentPage = 'admin-farms';
        $extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
        $this->render('farm-form', get_defined_vars(), null, 'back');
    }

    /** Page « farms-liste » (vue : app/Views/pages/farms-liste.php) */
    public function index(): void {
        // Module Fermes & Parcelles (Back Office) : liste des fermes. Modifier / Supprimer / voir les parcelles.

        requireRole('Administrateur');
        $farmC = new FarmController();
        try {
            $farms = $farmC->getFarmsWithDetails();
        } catch (PDOException $e) {
            $farms = [];
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }
        $flash = takeFlash();
        $totalArea  = array_sum(array_column($farms, 'area_ha'));
        $totalPlots = array_sum(array_column($farms, 'plots_count'));
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $title = 'Admin – Fermes | AQUINTIQ'; $currentPage = 'admin-farms';
        $extraScripts = '<script src="' . asset('js/users.js') . '"></script>';   // confirmation avant suppression (data-confirm)
        $this->render('farms-liste', get_defined_vars(), null, 'back');
    }

    /** Page « farms » (vue : app/Views/pages/farms.php) : mes fermes (agriculteur), fermes affectées (technicien) ou toutes (administrateur). */
    public function front(): void {
        $me = requireAuth();
        $role = $me['role'] ?? '';
        try {
            $farms = match ($role) {
                'Agriculteur' => $this->getFarmsWithDetails((int) $me['id']),
                'Technicien'  => $this->getFarmsWithDetails(null, (int) $me['id']),
                default       => $this->getFarmsWithDetails(),
            };
        } catch (PDOException $e) {
            $farms = [];
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }
        $flash = takeFlash();
        $canAdd = $role === 'Agriculteur';
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $m = modules()['farms'];
        $title = $m['label'] . ' | AQUINTIQ'; $currentPage = 'farms';
        $extraScripts = '<script src="' . asset('js/users.js') . '"></script>';   // confirmation avant suppression (data-confirm)
        $this->render('farms', get_defined_vars(), null, 'front');
    }

    /** Page « farm » (vue : farm-detail.php) : une ferme, ses caractéristiques et ses parcelles. */
    public function show(): void {
        $me = requireAuth();
        $id = (int) ($_GET['id'] ?? 0);
        try {
            $farm = $this->getFarmWithDetails($id);
            if (!$farm) { (new ErrorController())->notFound(); return; }
            if (!$this->canView($farm, $me)) { (new ErrorController())->forbidden(); return; }
            $plots = (new PlotController())->getPlotsWithDetails($id);
            $technicians = $this->getTechnicians($id);
        } catch (PDOException $e) {
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
            redirect('farms');
        }
        $canManage = $this->canManage($farm, $me);
        $free = max((float) $farm['area_ha'] - (float) $farm['plots_area'], 0);
        $flash = takeFlash();
        $fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ',');
        $title = $farm['name'] . ' | AQUINTIQ'; $currentPage = 'farms';
        $extraScripts = '<script src="' . asset('js/users.js') . '"></script>';
        $this->render('farm-detail', get_defined_vars(), null, 'front');
    }

    /** Page « farm-form » (vue : my-farm-form.php) : l'agriculteur ajoute (sans ?id=) ou modifie (?id=3) SA ferme. */
    public function frontForm(): void {
        $me = requireAuth();
        if (($me['role'] ?? '') === 'Administrateur') redirect('admin-farm-form', isset($_GET['id']) ? ['id' => (int) $_GET['id']] : []);
        if (($me['role'] ?? '') !== 'Agriculteur') { (new ErrorController())->forbidden(); return; }
        $errors = []; $edit = null; $d = [];
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        try {
            if ($id !== null) {
                $edit = $this->getFarmById($id);
                if (!$edit || !$this->canManage($edit, $me)) { (new ErrorController())->forbidden(); return; }
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('farm-form', $id ? ['id' => $id] : []); }
                $d = $this->readPost();
                $d['owner_id'] = (int) $me['id'];                                        // le propriétaire, c'est toujours l'agriculteur connecté
                $d['technician_id'] = $edit ? (int) ($edit['technician_id'] ?? 0) : 0;  // le technicien est affecté par l'administrateur
                $errors = $this->validate($d, $id);
                if (!$errors) {
                    $farm = $this->makeFarm($d);
                    if ($id === null) { $newId = $this->addFarm($farm); flash('ok', 'Ferme créée : ajoutez maintenant ses parcelles.'); redirect('farm', ['id' => $newId]); }
                    $this->updateFarm($farm, $id); flash('ok', 'Ferme modifiée.'); redirect('farm', ['id' => $id]);
                }
            }
        } catch (PDOException $e) {
            $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
        }
        $f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
        $err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
        $cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
        $flash = takeFlash();
        $title = ($edit ? 'Modifier ma ferme' : 'Ajouter une ferme') . ' | AQUINTIQ'; $currentPage = 'farms';
        $extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
        $this->render('my-farm-form', get_defined_vars(), null, 'front');
    }

    /** Action « farm-delete » : l'agriculteur supprime sa ferme (POST + jeton CSRF), refusé tant qu'elle contient des parcelles. */
    public function frontDelete(): void {
        $me = requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $farm = $this->getFarmById((int) ($_POST['id'] ?? 0));
                    if (!$farm || !$this->canManage($farm, $me)) flash('err', 'Ferme introuvable.');
                    elseif ($msg = $this->deleteError((int) $farm['id']))  { flash('err', $msg); redirect('farm', ['id' => (int) $farm['id']]); }
                    else { $this->deleteFarm((int) $farm['id']); flash('ok', 'Ferme « ' . $farm['name'] . ' » supprimée.'); }
                } catch (PDOException $e) {
                    flash('err', 'Suppression impossible : cette ferme est liée à d’autres données.');
                }
            }
        }
        redirect('farms');
    }

    /** Action « farm-tech-add » : l'agriculteur ajoute un technicien à SA ferme (e-mail + mot de passe qu'il choisit). Crée le compte s'il n'existe pas. */
    public function techAdd(): void {
        $me = requireAuth();
        $farmId = (int) ($_POST['farm_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) {
                flash('err', 'Session expirée, veuillez réessayer.');
            } else {
                try {
                    $farm = $this->getFarmById($farmId);
                    if (!$farm || !$this->canManage($farm, $me)) { (new ErrorController())->forbidden(); return; }
                    $name = trim((string) ($_POST['name'] ?? ''));
                    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
                    $password = (string) ($_POST['password'] ?? '');
                    $users = new UserController();
                    $existing = filter_var($email, FILTER_VALIDATE_EMAIL) ? $users->getUserByEmail($email) : null;
                    if ($msg = $this->technicianError($farm, $name, $email, $password, $existing)) {
                        flash('err', $msg);
                    } else {
                        if ($existing) { $techId = (int) $existing['id']; $techName = $existing['name']; }
                        else {
                            $role = (new RoleController())->getRoleByName('Technicien');
                            $techName = $name !== '' ? $name : ucfirst(strstr($email, '@', true));
                            $techId = $users->addUser(new User((int) $role['id'], $techName, $email, password_hash($password, PASSWORD_DEFAULT), null, null));
                        }
                        $this->linkTechnician($farmId, $techId);
                        flash('ok', ($existing ? 'Technicien existant ajouté : ' : 'Compte technicien créé : ') . $techName . '. ' . ($existing ? '' : 'Communiquez-lui son e-mail et le mot de passe choisi.'));
                    }
                } catch (PDOException $e) {
                    flash('err', 'Impossible d’ajouter le technicien (base de données).');
                }
            }
        }
        redirect('farm', ['id' => $farmId]);
    }

    /** Action « farm-tech-remove » : retire un technicien de SA ferme (le compte n'est pas supprimé). */
    public function techRemove(): void {
        $me = requireAuth();
        $farmId = (int) ($_POST['farm_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
            try {
                $farm = $this->getFarmById($farmId);
                if ($farm && $this->canManage($farm, $me)) { $this->unlinkTechnician($farmId, (int) ($_POST['user_id'] ?? 0)); flash('ok', 'Technicien retiré de la ferme.'); }
            } catch (PDOException $e) { flash('err', 'Opération impossible.'); }
        }
        redirect('farm', ['id' => $farmId]);
    }
}
