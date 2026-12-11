<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/RoleController.php';
require_once __DIR__ . '/../models/Farm.php';

/** Accès à la table `farm` (PDO, requêtes préparées) + règles métier. Les erreurs PDO remontent à la page, qui affiche un message. */
class FarmController extends Controller {

    public function addFarm(Farm $farm): int {
        $sql = "INSERT INTO `farm` (`owner_id`, `technician_id`, `name`, `region`, `area_ha`, `water_source`, `description`, `latitude`, `longitude`) VALUES (:owner_id, :technician_id, :name, :region, :area_ha, :water_source, :description, :latitude, :longitude)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'owner_id' => $farm->getOwnerId(),
            'technician_id' => $farm->getTechnicianId(),
            'name' => $farm->getName(),
            'region' => $farm->getRegion(),
            'area_ha' => $farm->getAreaHa(),
            'water_source' => $farm->getWaterSource(),
            'description' => $farm->getDescription(),
            'latitude' => $farm->getLatitude(),
            'longitude' => $farm->getLongitude()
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
        $sql = "UPDATE `farm` SET `owner_id` = :owner_id, `technician_id` = :technician_id, `name` = :name, `region` = :region, `area_ha` = :area_ha, `water_source` = :water_source, `description` = :description, `latitude` = :latitude, `longitude` = :longitude WHERE id = :id";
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
            'description' => $farm->getDescription(),
            'latitude' => $farm->getLatitude(),
            'longitude' => $farm->getLongitude()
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
        // Localisation (carte) : facultative, mais latitude et longitude vont ensemble et doivent tomber en Tunisie.
        if ($d['latitude'] !== '' || $d['longitude'] !== '') {
            if (!is_numeric($d['latitude']) || !is_numeric($d['longitude']) || $d['latitude'] === '' || $d['longitude'] === '') $e['latitude'] = 'Localisation : choisissez un point sur la carte (latitude et longitude).';
            elseif ((float) $d['latitude'] < Farm::LAT_MIN || (float) $d['latitude'] > Farm::LAT_MAX || (float) $d['longitude'] < Farm::LNG_MIN || (float) $d['longitude'] > Farm::LNG_MAX) $e['latitude'] = 'Localisation : le point doit se trouver en Tunisie.';
        }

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

    /** Nettoie les champs du formulaire ferme (tableau $_POST). */
    public function cleanInput(array $post): array {
        return [
            'name'          => trim((string) ($post['name'] ?? '')),
            'region'        => trim((string) ($post['region'] ?? '')),
            'area_ha'       => str_replace(',', '.', trim((string) ($post['area_ha'] ?? ''))),
            'water_source'  => trim((string) ($post['water_source'] ?? '')),
            'description'   => trim((string) ($post['description'] ?? '')),
            'latitude'      => str_replace(',', '.', trim((string) ($post['latitude'] ?? ''))),
            'longitude'     => str_replace(',', '.', trim((string) ($post['longitude'] ?? ''))),
            'owner_id'      => (int) ($post['owner_id'] ?? 0),
            'technician_id' => (int) ($post['technician_id'] ?? 0),
        ];
    }

    /** Construit l'objet Farm à partir des données validées. */
    public function makeFarm(array $d): Farm {
        return new Farm($d['owner_id'], $d['technician_id'] ?: null, $d['name'], $d['region'] !== '' ? $d['region'] : null, round((float) $d['area_ha'], 2),
                        $d['water_source'] !== '' ? $d['water_source'] : null, $d['description'] !== '' ? $d['description'] : null,
                        $d['latitude'] !== '' ? round((float) $d['latitude'], 6) : null, $d['longitude'] !== '' ? round((float) $d['longitude'], 6) : null);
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
}
