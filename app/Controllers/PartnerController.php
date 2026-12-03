<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/PartnershipController.php';

/** CRUD de la table partenaire (structure existante de la base AQUINTIQ). */
class PartnerController extends Controller {
    /** Annuaire public des partenaires actifs. */
    public function index(): void {
        $db = config::getConnexion();
        $columns = $db->query("SHOW COLUMNS FROM partenaire")->fetchAll(PDO::FETCH_COLUMN);
        // Les champs optionnels sont lus uniquement s'ils existent dans la base installée.
        $optional = ['logo', 'url'];
        $select = '';
        foreach ($optional as $column) {
            $select .= in_array($column, $columns, true) ? ", `$column`" : ", NULL AS `$column`";
        }
        $partners = $db->query(
            "SELECT id, name, type, email, phone, address, status" . $select . "
             FROM partenaire WHERE status='Actif' ORDER BY name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $partnerships = $db->query(
            "SELECT p.*, pa.name AS partenaire_name, pa.type AS partenaire_type
             FROM partenariat p
             INNER JOIN partenaire pa ON pa.id = p.partenaire_id
             WHERE pa.status = 'Actif'
             ORDER BY p.start_date DESC, p.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $partnershipStatuses = (new PartnershipController())->getStatuses();

        $title = 'Nos partenaires | AQUINTIQ';
        $currentPage = 'partners';
        $this->render('partners-front', get_defined_vars(), null, 'front');
    }

    public function addPartner(array $d): int {
        $db = config::getConnexion();
        $columns = $db->query("SHOW COLUMNS FROM partenaire")->fetchAll(PDO::FETCH_COLUMN);
        $fields = ['name','type','email','phone','address','status'];
        foreach (['logo','url'] as $optional) {
            if (in_array($optional, $columns, true)) $fields[] = $optional;
        }
        $params = [];
        foreach ($fields as $field) $params[":$field"] = $d[$field] ?? null;
        $sql = "INSERT INTO partenaire (" . implode(',', $fields) . ")
                VALUES (" . implode(',', array_keys($params)) . ")";
        $q = $db->prepare($sql);
        $q->execute($params);
        return (int)$db->lastInsertId();
    }
    public function getAllPartners(): array {
        return config::getConnexion()->query("SELECT * FROM partenaire ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getPartnerById(int $id): ?array {
        $q=config::getConnexion()->prepare("SELECT * FROM partenaire WHERE id=:id"); $q->execute(['id'=>$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function updatePartner(array $d, int $id): void {
        $db = config::getConnexion();
        $columns = $db->query("SHOW COLUMNS FROM partenaire")->fetchAll(PDO::FETCH_COLUMN);
        $fields = ['name','type','email','phone','address','status'];
        foreach (['logo','url'] as $optional) {
            if (in_array($optional, $columns, true)) $fields[] = $optional;
        }
        $sets = [];
        $params = [];
        foreach ($fields as $field) {
            $sets[] = "`$field`=:$field";
            $params[":$field"] = $d[$field] ?? null;
        }
        $params[':id'] = $id;
        $q = $db->prepare("UPDATE partenaire SET " . implode(',', $sets) . " WHERE id=:id");
        $q->execute($params);
    }
    public function deletePartner(int $id): void {
        $q=config::getConnexion()->prepare("DELETE FROM partenaire WHERE id=:id"); $q->execute(['id'=>$id]);
    }
    public function validate(array $d, ?int $id=null): array {
        $e=[];
        if (mb_strlen($d['name'])<2 || mb_strlen($d['name'])>100) $e['name']='Le nom doit contenir entre 2 et 100 caractères.';
        if ($d['type']==='' || mb_strlen($d['type'])>60) $e['type']='Type obligatoire (60 caractères maximum).';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email'])>120) $e['email']='Adresse e-mail invalide.';
        if ($d['phone']!=='' && !preg_match('/^[0-9+() .-]{6,20}$/',$d['phone'])) $e['phone']='Numéro de téléphone invalide.';
        if ($d['address']!=='' && mb_strlen($d['address'])>255) $e['address']='Adresse trop longue (255 caractères maximum).';
        if (($d['url'] ?? '') !== '' && (!filter_var($d['url'], FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $d['url']) || mb_strlen($d['url']) > 200)) $e['url']='URL invalide (http:// ou https:// obligatoire, 200 caractères maximum).';
        if (!in_array($d['status'],['Actif','Inactif'],true)) $e['status']='Statut invalide.';
        $sql = $id === null ? 'SELECT id FROM partenaire WHERE email=:email' : 'SELECT id FROM partenaire WHERE email=:email AND id<>:id';
        $q=config::getConnexion()->prepare($sql);
        $params=['email'=>$d['email']]; if($id!==null) $params['id']=$id; $q->execute($params);
        if ($q->fetch()) $e['email']='Cette adresse e-mail est déjà utilisée.';
        if ($id!==null && !$this->getPartnerById($id)) $e['general']='Partenaire introuvable.';
        return $e;
    }
}
