<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/PartnershipController.php';
require_once __DIR__ . '/../Models/Partner.php';

/** CRUD des partenaires et gestion des demandes envoyées depuis le Front Office. */
class PartnerController extends Controller {
    /** Annuaire public des partenaires actifs. */
    public function index(): void {
        $db = config::getConnexion();
        $columns = $db->query("SHOW COLUMNS FROM partner")->fetchAll(PDO::FETCH_COLUMN);
        $optional = ['logo', 'description', 'advantages'];
        $select = '';
        foreach ($optional as $column) {
            $select .= in_array($column, $columns, true) ? ", `$column`" : ", NULL AS `$column`";
        }
        $partners = $db->query(
            "SELECT id, name, type, email, phone, address, status" . $select . "
             FROM partner WHERE status='Actif' ORDER BY name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $partnerships = $db->query(
            "SELECT ps.*, p.name AS partner_name, p.type AS partner_type
             FROM partnership ps
             INNER JOIN partner p ON p.id = ps.partner_id
             WHERE p.status = 'Actif'
             ORDER BY ps.start_date DESC, ps.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $partnershipStatuses = (new PartnershipController())->getStatuses();
        $partnershipsByPartner = [];
        $items = $db->query("SELECT id, partner_id, title, description, start_date, end_date, budget_dt, status FROM partnership ORDER BY start_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as $item) {
            $partnershipsByPartner[(int)$item['partner_id']][] = $item;
        }

        $requestEditCode = $_SESSION['partner_request_edit_code'] ?? '';
        unset($_SESSION['partner_request_edit_code']);
        $requestData = ['name'=>'','type'=>'Autre','email'=>'','phone'=>'','address'=>'','url'=>'','message'=>''];
        $requestErrors = [];
        $requestSent = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_partner_request') {
            if (!csrfValid()) { flash('err', 'Session expirée. Réessayez.'); redirect('partners#partnerRequest'); }
            $requestId = (int)($_POST['request_id'] ?? 0);
            $editCode = strtoupper(trim((string)($_POST['edit_code'] ?? '')));
            foreach ($requestData as $key => $default) $requestData[$key] = trim((string)($_POST[$key] ?? $default));
            $requestErrors = $this->validateRequestData($requestData);
            if ($requestId < 1 || !preg_match('/^[A-Z0-9]{10}$/', $editCode)) $requestErrors['general'] = 'Référence ou code de modification invalide.';

            if (!$requestErrors) {
                try {
                    $db->beginTransaction();
                    $lookup = $db->prepare("SELECT * FROM partner_request WHERE id=:id AND edit_token_hash=:hash AND status IN ('En attente','Approuvée') FOR UPDATE");
                    $lookup->execute(['id'=>$requestId, 'hash'=>hash('sha256', $editCode)]);
                    $existing = $lookup->fetch(PDO::FETCH_ASSOC);
                    if (!$existing) throw new RuntimeException('Demande introuvable, déjà refusée ou code incorrect.');

                    $update = $db->prepare("UPDATE partner_request SET name=:name,type=:type,email=:email,phone=:phone,address=:address,url=:url,message=:message WHERE id=:id");
                    $update->execute([
                        'name'=>$requestData['name'], 'type'=>$requestData['type'], 'email'=>$requestData['email'],
                        'phone'=>$requestData['phone'] !== '' ? $requestData['phone'] : null,
                        'address'=>$requestData['address'] !== '' ? $requestData['address'] : null,
                        'url'=>$requestData['url'] !== '' ? $requestData['url'] : null,
                        'message'=>$requestData['message'] !== '' ? $requestData['message'] : null,
                        'id'=>$requestId
                    ]);

                    // Une demande déjà approuvée met aussi à jour sa fiche dans la table partner.
                    if ($existing['status'] === 'Approuvée') {
                        $partnerId = $this->synchronizeApprovedRequest($requestData, (int)($existing['partner_id'] ?? 0), $db, (string)$existing['email']);
                        $db->prepare('UPDATE partner_request SET partner_id=:partner_id WHERE id=:id')->execute(['partner_id'=>$partnerId, 'id'=>$requestId]);
                    }
                    $db->commit();
                    flash('ok', 'Votre demande a été mise à jour. Les informations du partenaire dans le Back Office ont également été actualisées si la demande était approuvée.');
                    redirect('partners');
                } catch (Throwable $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $requestErrors['general'] = 'Demande introuvable, déjà refusée ou code de modification incorrect. Pour une ancienne demande sans code, contactez l’administrateur.';
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_partner_request') {
            if (!csrfValid()) { flash('err', 'Session expirée. Réessayez.'); redirect('partners'); }
            foreach ($requestData as $key => $default) $requestData[$key] = trim((string)($_POST[$key] ?? $default));
            $requestErrors = $this->validateRequestData($requestData);
            if (!$requestErrors) {
                try {
                    $editCode = strtoupper(bin2hex(random_bytes(5)));
                    $q = $db->prepare("INSERT INTO partner_request (name,type,email,phone,address,url,message,status,edit_token_hash) VALUES (:name,:type,:email,:phone,:address,:url,:message,'En attente',:hash)");
                    $q->execute([
                        'name'=>$requestData['name'], 'type'=>$requestData['type'], 'email'=>$requestData['email'],
                        'phone'=>$requestData['phone'] !== '' ? $requestData['phone'] : null,
                        'address'=>$requestData['address'] !== '' ? $requestData['address'] : null,
                        'url'=>$requestData['url'] !== '' ? $requestData['url'] : null,
                        'message'=>$requestData['message'] !== '' ? $requestData['message'] : null,
                        'hash'=>hash('sha256', $editCode)
                    ]);
                    $_SESSION['partner_request_edit_code'] = $editCode;
                    $_SESSION['partner_request_reference'] = (int)$db->lastInsertId();
                    flash('ok', 'Votre demande a bien été envoyée. Conservez votre référence et votre code pour pouvoir la modifier.');
                    redirect('partners');
                } catch (PDOException $e) {
                    $requestErrors['general'] = 'Impossible d’envoyer la demande pour le moment. Vérifiez que la mise à jour SQL a été importée.';
                }
            }
        }

        $flash = takeFlash();
        $requestReference = $_SESSION['partner_request_reference'] ?? null;
        unset($_SESSION['partner_request_reference']);
        $csrf = csrfToken();
        $title = 'Nos partenaires | AQUINTIQ';
        $currentPage = 'partners';
        $this->render('partners-front', get_defined_vars(), 'partners-js', 'front');
    }

    /** Copie/synchronise une demande approuvée dans l'annuaire partner. */
    public function synchronizeApprovedRequest(array $data, ?int $partnerId = null, ?PDO $connection = null, ?string $previousEmail = null): int {
        $db = $connection ?? config::getConnexion();
        if (!$partnerId && $previousEmail) {
            $find = $db->prepare('SELECT id FROM partner WHERE email=:email ORDER BY id DESC LIMIT 1');
            $find->execute(['email'=>$previousEmail]);
            $partnerId = (int)($find->fetchColumn() ?: 0);
        }
        $values = [
            'name'=>$data['name'], 'type'=>$data['type'], 'email'=>$data['email'],
            'phone'=>($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            'address'=>($data['address'] ?? '') !== '' ? $data['address'] : null,
            'url'=>($data['url'] ?? '') !== '' ? $data['url'] : null,
            'description'=>($data['message'] ?? '') !== '' ? $data['message'] : null
        ];
        if ($partnerId > 0) {
            $values['id'] = $partnerId;
            $q = $db->prepare("UPDATE partner SET name=:name,type=:type,email=:email,phone=:phone,address=:address,url=:url,description=:description,status='Actif' WHERE id=:id");
            $q->execute($values);
            if ($q->rowCount() > 0) return $partnerId;
            $check = $db->prepare('SELECT id FROM partner WHERE id=:id');
            $check->execute(['id'=>$partnerId]);
            if ($check->fetchColumn()) return $partnerId;
        }
        $q = $db->prepare("INSERT INTO partner (name,type,email,phone,address,url,description,status) VALUES (:name,:type,:email,:phone,:address,:url,:description,'Actif')");
        $q->execute($values);
        return (int)$db->lastInsertId();
    }

    /** Téléphone : 8 chiffres, avec +216 facultatif. Pas de « - » ni de lettres. Vide = accepté (champ facultatif). */
    public static function phoneError(string $phone): string {
        if ($phone === '') return '';
        if (str_contains($phone, '-')) return 'Le numéro de téléphone ne peut pas contenir « - ».';
        if (mb_strlen($phone) > 20 || !preg_match('/^(\+216)?[0-9]{8}$/', str_replace(' ', '', $phone))) return 'Le numéro doit contenir 8 chiffres (+216 facultatif).';
        return '';
    }

    private function validateRequestData(array $d): array {
        $errors = [];
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 100) $errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        if (!in_array($d['type'], ['Coopérative','Fournisseur','École','Institution','Autre'], true)) $errors['type'] = 'Choisissez un type valide.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120) $errors['email'] = 'Adresse e-mail invalide.';
        if ($msg = self::phoneError($d['phone'])) $errors['phone'] = $msg;
        if (mb_strlen($d['address']) > 255) $errors['address'] = 'Adresse trop longue (255 caractères maximum).';
        if ($d['url'] !== '' && (!filter_var($d['url'], FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $d['url']) || mb_strlen($d['url']) > 200)) $errors['url'] = 'URL invalide (http:// ou https:// obligatoire, 200 caractères maximum).';
        if (mb_strlen($d['message']) > 1500) $errors['message'] = 'Le message ne doit pas dépasser 1500 caractères.';
        return $errors;
    }

    public function addPartner(Partner $partner): int {
        $db = config::getConnexion();
        $q = $db->prepare('INSERT INTO partner (name,type,email,phone,address,url,logo,description,advantages,status) VALUES (:name,:type,:email,:phone,:address,:url,:logo,:description,:advantages,:status)');
        $q->execute([
            'name'=>$partner->getName(), 'type'=>$partner->getType(), 'email'=>$partner->getEmail(),
            'phone'=>$partner->getPhone(), 'address'=>$partner->getAddress(), 'url'=>$partner->getUrl(),
            'logo'=>$partner->getLogo(), 'description'=>$partner->getDescription(),
            'advantages'=>$partner->getAdvantages(), 'status'=>$partner->getStatus()
        ]);
        return (int)$db->lastInsertId();
    }

    public function getAllPartners(): array {
        return config::getConnexion()->query('SELECT * FROM partner ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getPartnerById(int $id): ?array {
        $q=config::getConnexion()->prepare('SELECT * FROM partner WHERE id=:id'); $q->execute(['id'=>$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function updatePartner(Partner $partner, int $id): void {
        $q=config::getConnexion()->prepare('UPDATE partner SET name=:name,type=:type,email=:email,phone=:phone,address=:address,url=:url,logo=:logo,description=:description,advantages=:advantages,status=:status WHERE id=:id');
        $q->execute([
            'id'=>$id, 'name'=>$partner->getName(), 'type'=>$partner->getType(), 'email'=>$partner->getEmail(),
            'phone'=>$partner->getPhone(), 'address'=>$partner->getAddress(), 'url'=>$partner->getUrl(),
            'logo'=>$partner->getLogo(), 'description'=>$partner->getDescription(),
            'advantages'=>$partner->getAdvantages(), 'status'=>$partner->getStatus()
        ]);
    }
    public function deletePartner(int $id): void {
        config::getConnexion()->prepare('DELETE FROM partner WHERE id=:id')->execute(['id'=>$id]);
    }
    public function validate(array $d, ?int $id=null): array {
        $e=[];
        if (mb_strlen($d['name'])<2 || mb_strlen($d['name'])>100) $e['name']='Le nom doit contenir entre 2 et 100 caractères.';
        if ($d['type']==='' || mb_strlen($d['type'])>60) $e['type']='Type obligatoire (60 caractères maximum).';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email'])>120) $e['email']='Adresse e-mail invalide.';
        if ($msg = self::phoneError($d['phone'])) $e['phone']=$msg;
        if ($d['address']!=='' && mb_strlen($d['address'])>255) $e['address']='Adresse trop longue (255 caractères maximum).';
        if (!in_array($d['status'],['Actif','Inactif'],true)) $e['status']='Statut invalide.';
        $sql = $id === null ? 'SELECT id FROM partner WHERE email=:email' : 'SELECT id FROM partner WHERE email=:email AND id<>:id';
        $q=config::getConnexion()->prepare($sql);
        $params=['email'=>$d['email']]; if($id!==null) $params['id']=$id; $q->execute($params);
        if ($q->fetch()) $e['email']='Cette adresse e-mail est déjà utilisée.';
        if ($id!==null && !$this->getPartnerById($id)) $e['general']='Partenaire introuvable.';
        return $e;
    }
}
