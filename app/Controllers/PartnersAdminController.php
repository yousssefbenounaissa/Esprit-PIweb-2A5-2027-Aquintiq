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
                $decision = (($_POST['action'] ?? '') === 'approve_partner_request') ? 'approve' : 'reject';
                if ($decision === 'approve') {
                    $partnerId = $partnerC->synchronizeApprovedRequest($request, (int)($request['partner_id'] ?? 0), $db, (string)$request['email']);
                    $db->prepare("UPDATE partner_request SET status='Approuvée', partner_id=:partner_id, reviewed_at=NOW() WHERE id=:id")
                       ->execute(['partner_id'=>$partnerId, 'id'=>$requestId]);
                } else {
                    $db->prepare("UPDATE partner_request SET status='Refusée', reviewed_at=NOW() WHERE id=:id")->execute(['id'=>$requestId]);
                }
                $db->commit();
                flash('ok', $decision === 'approve' ? 'Demande acceptée. Le partenaire a été ajouté à l’annuaire.' : 'Demande refusée.');
            } catch (Throwable $e) {
                if (isset($db) && $db->inTransaction()) $db->rollBack();
                flash('err', 'Impossible de traiter cette demande. Vérifiez les informations et réessayez.');
            }
            redirect('admin-partners');
        }
        $statuses=$partnershipC->getStatuses();
        $form=['partner_id'=>'','title'=>'','description'=>'','start_date'=>'','end_date'=>'','budget_dt'=>'0.000','status'=>$statuses[0]??'En préparation'];
        $errors=[];
        if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_partnership') {
            if (!csrfValid()) { flash('err','Session expirée. Réessayez.'); redirect('admin-partners'); }
            foreach ($form as $key=>$default) $form[$key]=trim((string)($_POST[$key]??$default));
            $form['partner_id']=(int)$form['partner_id'];
            $errors=$partnershipC->validate($form);
            if (!$errors) {
                try { $partnershipC->addPartnership(new Partnership((int)$form['partner_id'], $form['title'], $form['description'], $form['start_date'], $form['end_date'], (float)$form['budget_dt'], $form['status'])); flash('ok','Partenariat ajouté avec succès.'); redirect('admin-partners'); }
                catch(PDOException $e) { $errors['general']='Enregistrement impossible. Vérifiez les données saisies.'; }
            }
        }
        try {
            $partners=$partnerC->getAllPartners(); $partnerships=$partnershipC->getAllPartnerships();
            $partnerRequests=config::getConnexion()->query('SELECT * FROM partner_request ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) { $partners=[]; $partnerships=[]; $partnerRequests=[]; flash('err','Impossible de charger les données des partenaires. Vérifiez la configuration de la base de données.'); }
        $flash=takeFlash(); $csrf=csrfToken(); $title='Partenaires | AQUINTIQ'; $currentPage='admin-partners';
        $this->render('partners-admin',get_defined_vars(),'partners-js','back');
    }

    /** Modification administrative d'une demande, y compris les anciennes demandes sans code Front Office. */
    public function partnerRequestForm(): void {
        requireRole('Administrateur');
        $db=config::getConnexion();
        $id=isset($_GET['id'])?(int)$_GET['id']:0;
        $q=$db->prepare('SELECT * FROM partner_request WHERE id=:id'); $q->execute(['id'=>$id]);
        $request=$q->fetch(PDO::FETCH_ASSOC);
        if (!$request) { flash('err','Demande introuvable.'); redirect('admin-partners'); }
        $d=['name'=>(string)$request['name'],'type'=>(string)$request['type'],'email'=>(string)$request['email'],'phone'=>(string)($request['phone']??''),'address'=>(string)($request['address']??''),'url'=>(string)($request['url']??''),'message'=>(string)($request['message']??'')];
        $errors=[];
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!csrfValid()) { flash('err','Session expirée. Réessayez.'); redirect('admin-partners'); }
            foreach ($d as $key=>$value) $d[$key]=trim((string)($_POST[$key]??$value));
            if (mb_strlen($d['name'])<2 || mb_strlen($d['name'])>100) $errors['name']='Le nom doit contenir entre 2 et 100 caractères.';
            if (!in_array($d['type'],['Coopérative','Fournisseur','École','Institution','Autre'],true)) $errors['type']='Type invalide.';
            if (!filter_var($d['email'],FILTER_VALIDATE_EMAIL) || mb_strlen($d['email'])>120) $errors['email']='Adresse e-mail invalide.';
            if ($msg = PartnerController::phoneError($d['phone'])) $errors['phone']=$msg;
            if (mb_strlen($d['address'])>255) $errors['address']='Adresse trop longue.';
            if ($d['url']!=='' && (!filter_var($d['url'],FILTER_VALIDATE_URL) || !preg_match('~^https?://~i',$d['url']) || mb_strlen($d['url'])>200)) $errors['url']='URL invalide.';
            if (mb_strlen($d['message'])>1500) $errors['message']='Le message ne doit pas dépasser 1500 caractères.';
            if (!$errors) {
                try {
                    $db->beginTransaction();
                    $update=$db->prepare('UPDATE partner_request SET name=:name,type=:type,email=:email,phone=:phone,address=:address,url=:url,message=:message WHERE id=:id');
                    $update->execute(['name'=>$d['name'],'type'=>$d['type'],'email'=>$d['email'],'phone'=>$d['phone']?:null,'address'=>$d['address']?:null,'url'=>$d['url']?:null,'message'=>$d['message']?:null,'id'=>$id]);
                    if ($request['status']==='Approuvée') {
                        $partnerId=(new PartnerController())->synchronizeApprovedRequest($d,(int)($request['partner_id']??0),$db,(string)$request['email']);
                        $db->prepare('UPDATE partner_request SET partner_id=:partner_id WHERE id=:id')->execute(['partner_id'=>$partnerId,'id'=>$id]);
                    }
                    $db->commit();
                    flash('ok','Demande modifiée. Les informations de la fiche partenaire ont été synchronisées si la demande est approuvée.');
                    redirect('admin-partners');
                } catch (Throwable $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $errors['general']='Modification impossible. Vérifiez la base de données.';
                }
            }
        }
        $title='Modifier une demande partenaire | AQUINTIQ'; $currentPage='admin-partners'; $csrf=csrfToken();
        $this->render('partner-request-form',get_defined_vars(),'partners-js','back');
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
        $d=['partner_id'=>'','title'=>'','description'=>'','start_date'=>'','end_date'=>'','budget_dt'=>'0.000','status'=>$statuses[0]??'En préparation']; $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST') {
            if(!csrfValid()){flash('err','Session expirée. Réessayez.'); redirect('admin-partners');}
            foreach($d as $k=>$v) $d[$k]=trim((string)($_POST[$k]??$v)); $d['partner_id']=(int)$d['partner_id'];
            $errors=$c->validate($d,$id);
            if(!$errors){ try { if($id)$c->updatePartnership(new Partnership((int)$d['partner_id'],$d['title'],$d['description'],$d['start_date'],$d['end_date'],(float)$d['budget_dt'],$d['status']),$id); else $c->addPartnership(new Partnership((int)$d['partner_id'],$d['title'],$d['description'],$d['start_date'],$d['end_date'],(float)$d['budget_dt'],$d['status'])); flash('ok',$id?'Partenariat modifié.':'Partenariat ajouté.'); redirect('admin-partners'); }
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
