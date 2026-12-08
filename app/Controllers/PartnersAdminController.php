<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/PartnerController.php';
require_once __DIR__ . '/PartnershipController.php';
require_once __DIR__ . '/../Models/Partner.php';
require_once __DIR__ . '/../Models/Partnership.php';

/** Page CRUD Partenaires réservée à l'administrateur. */
class PartnersAdminController extends Controller {
    public function index(): void {
        requireRole('Administrateur');
        $partnerC=new PartnerController(); $partnershipC=new PartnershipController();
        if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($_POST['action']??'', ['approve_partner_request','reject_partner_request'], true)) {
            if (!csrfValid()) { flash('err','Session expirée. Réessayez.'); redirect('admin-partners'); }
            $requestId = (int)($_POST['request_id'] ?? 0);
            try {
                $db = config::getConnexion();
                $db->beginTransaction();
                $q = $db->prepare("SELECT * FROM partner_request WHERE id=:id AND status='En attente' FOR UPDATE");
                $q->execute(['id'=>$requestId]);
                $request = $q->fetch(PDO::FETCH_ASSOC);
                if (!$request) throw new RuntimeException('Cette demande n’est plus disponible.');
                if (($_POST['action'] ?? '') === 'approve_partner_request') {
                    $columns = $db->query('SHOW COLUMNS FROM partenaire')->fetchAll(PDO::FETCH_COLUMN);
                    $fields = ['name','type','email','phone','address','status'];
                    if (in_array('url', $columns, true)) $fields[] = 'url';
                    if (in_array('description', $columns, true)) $fields[] = 'description';
                    if (in_array('advantages', $columns, true)) $fields[] = 'advantages';
                    $values = ['name'=>$request['name'],'type'=>$request['type'],'email'=>$request['email'],'phone'=>$request['phone'],'address'=>$request['address'],'status'=>'Actif','url'=>$request['url'],'description'=>$request['message'] ?? '', 'advantages'=>null];
                    $insert = $db->prepare('INSERT INTO partenaire ('.implode(',', $fields).') VALUES (:'.implode(',:', $fields).')');
                    $params=[]; foreach ($fields as $field) $params[$field]=$values[$field] ?? null;
                    $insert->execute($params);
                    $db->prepare("UPDATE partner_request SET status='Approuvée', reviewed_at=NOW() WHERE id=:id")->execute(['id'=>$requestId]);
                    flash('ok','Demande approuvée : le partenaire a été ajouté à l’annuaire.');
                } else {
                    $db->prepare("UPDATE partner_request SET status='Refusée', reviewed_at=NOW() WHERE id=:id")->execute(['id'=>$requestId]);
                    flash('ok','La demande a été refusée.');
                }
                $db->commit();
            } catch (Throwable $e) {
                if (isset($db) && $db->inTransaction()) $db->rollBack();
                flash('err', $e instanceof PDOException ? 'Action impossible. Vérifiez si cet e-mail existe déjà parmi les partenaires.' : $e->getMessage());
            }
            redirect('admin-partners');
        }
        $statuses=$partnershipC->getStatuses();
        $form=['partenaire_id'=>'','title'=>'','description'=>'','start_date'=>'','end_date'=>'','budget_dt'=>'0.000','status'=>$statuses[0]??'En préparation'];
        $errors=[];
        // Formulaire d'ajout de partenariat intégré à la page principale.
        if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_partnership') {
            if (!csrfValid()) { flash('err','Session expirée. Réessayez.'); redirect('admin-partners'); }
            foreach ($form as $key=>$default) $form[$key]=trim((string)($_POST[$key]??$default));
            $form['partenaire_id']=(int)$form['partenaire_id'];
            $errors=$partnershipC->validate($form);
            if (!$errors) {
                try { $partnershipC->addPartnership(new Partnership((int)$form['partenaire_id'], $form['title'], $form['description'], $form['start_date'], $form['end_date'], (float)$form['budget_dt'], $form['status'])); flash('ok','Partenariat ajouté avec succès.'); redirect('admin-partners'); }
                catch(PDOException $e) { $errors['general']='Enregistrement impossible. Vérifiez les données saisies.'; }
            }
        }
        try {
            $partners=$partnerC->getAllPartners(); $partnerships=$partnershipC->getAllPartnerships();
            $partnerRequests=$dbRequests = config::getConnexion()->query('SELECT * FROM partner_request ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) { $partners=[]; $partnerships=[]; $partnerRequests=[]; flash('err','Erreur de lecture. Vérifiez les tables partenaire, partenariat et partner_request (migration SQL).'); }
        $flash=takeFlash(); $csrf=csrfToken(); $title='Partenaires | AQUINTIQ'; $currentPage='admin-partners';
        $this->render('partners-admin',get_defined_vars(),'partners-js','back');
    }
    public function partnerForm(): void {
        requireRole('Administrateur'); $c=new PartnerController(); $id=isset($_GET['id'])?(int)$_GET['id']:null; $edit=$id?$c->getPartnerById($id):null;
        if($id && !$edit){flash('err','Partenaire introuvable.'); redirect('admin-partners');}
        $d=['name'=>'','type'=>'','email'=>'','phone'=>'','address'=>'','url'=>'','description'=>'','advantages'=>'','status'=>'Actif','logo'=>'']; $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST') {
            if(!csrfValid()){flash('err','Session expirée. Réessayez.'); redirect('admin-partners');}
            foreach($d as $k=>$v) if($k!=='logo') $d[$k]=trim((string)($_POST[$k]??$v));
            $errors=$c->validate($d,$id);
            if(!$errors && !empty($_FILES['logo']['name'])) {
                $file=$_FILES['logo'];
                if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($file['size']??0)>2*1024*1024) $errors['logo']='Image invalide ou supérieure à 2 Mo.';
                else { $info=@getimagesize($file['tmp_name']); $mime=$info['mime']??''; $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
                    if(!$info || !isset($extensions[$mime])) $errors['logo']='Formats acceptés : PNG, JPG ou WEBP.';
                    else { $dir=dirname(__DIR__,2).'/uploads/partners'; if(!is_dir($dir)) mkdir($dir,0755,true);
                        $filename=bin2hex(random_bytes(12)).'.'.$extensions[$mime];
                        if(move_uploaded_file($file['tmp_name'],$dir.'/'.$filename)) $d['logo']='uploads/partners/'.$filename; else $errors['logo']='Impossible d’enregistrer le logo.';
                    }
                }
            } elseif($id) { $d['logo']=$edit['logo']??''; }
            if(!$errors){ try { if($id)$c->updatePartner(new Partner($d['name'],$d['type'],$d['email'],$d['phone'],$d['address'],$d['url'] ?: null,$d['logo'] ?: null,$d['description'] ?: null,$d['advantages'] ?: null,$d['status']),$id); else $c->addPartner(new Partner($d['name'],$d['type'],$d['email'],$d['phone'],$d['address'],$d['url'] ?: null,$d['logo'] ?: null,$d['description'] ?: null,$d['advantages'] ?: null,$d['status'])); flash('ok',$id?'Partenaire modifié.':'Partenaire ajouté.'); redirect('admin-partners'); }
                catch(PDOException $e){$errors['general']='Enregistrement impossible. Vérifiez les données et la base.';} }
        } elseif($edit) { foreach($d as $k=>$v) $d[$k]=(string)($edit[$k]??''); }
        if ($id && $edit) $d['url'] = (string)($edit['url'] ?? '');
        $title=($id?'Modifier':'Ajouter').' un partenaire | AQUINTIQ'; $currentPage='admin-partners'; $csrf=csrfToken();
        $this->render('partner-form',get_defined_vars(),'partners-js','back');
    }
    public function partnershipForm(): void {
        requireRole('Administrateur'); $c=new PartnershipController(); $partnerC=new PartnerController(); $id=isset($_GET['id'])?(int)$_GET['id']:null; $edit=$id?$c->getPartnershipById($id):null;
        if($id && !$edit){flash('err','Partenariat introuvable.'); redirect('admin-partners');}
        $partners=$partnerC->getAllPartners(); $statuses=$c->getStatuses();
        $d=['partenaire_id'=>'','title'=>'','description'=>'','start_date'=>'','end_date'=>'','budget_dt'=>'0.000','status'=>$statuses[0]??'En préparation']; $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST') {
            if(!csrfValid()){flash('err','Session expirée. Réessayez.'); redirect('admin-partners');}
            foreach($d as $k=>$v) $d[$k]=trim((string)($_POST[$k]??$v)); $d['partenaire_id']=(int)$d['partenaire_id'];
            $errors=$c->validate($d,$id);
            if(!$errors){ try { if($id)$c->updatePartnership(new Partnership((int)$d['partenaire_id'],$d['title'],$d['description'],$d['start_date'],$d['end_date'],(float)$d['budget_dt'],$d['status']),$id); else $c->addPartnership(new Partnership((int)$d['partenaire_id'],$d['title'],$d['description'],$d['start_date'],$d['end_date'],(float)$d['budget_dt'],$d['status'])); flash('ok',$id?'Partenariat modifié.':'Partenariat ajouté.'); redirect('admin-partners'); }
                catch(PDOException $e){$errors['general']='Enregistrement impossible. Vérifiez les données et la base.';} }
        } elseif($edit) { foreach($d as $k=>$v) $d[$k]=(string)($edit[$k]??''); }
        $title=($id?'Modifier':'Ajouter').' un partenariat | AQUINTIQ'; $currentPage='admin-partners'; $csrf=csrfToken();
        $this->render('partnership-form',get_defined_vars(),'partners-js','back');
    }
    public function deletePartner(): void {
        requireRole('Administrateur'); if($_SERVER['REQUEST_METHOD']==='POST' && csrfValid()) { try { (new PartnerController())->deletePartner((int)($_POST['id']??0)); flash('ok','Partenaire supprimé.'); } catch(PDOException $e){flash('err','Suppression impossible : supprimez ou réaffectez d’abord ses partenariats.');} }
        else flash('err','Requête invalide ou session expirée.'); redirect('admin-partners');
    }
    public function deletePartnership(): void {
        requireRole('Administrateur'); if($_SERVER['REQUEST_METHOD']==='POST' && csrfValid()) { try { (new PartnershipController())->deletePartnership((int)($_POST['id']??0)); flash('ok','Partenariat supprimé.'); } catch(PDOException $e){flash('err','Suppression impossible.');} }
        else flash('err','Requête invalide ou session expirée.'); redirect('admin-partners');
    }
}
