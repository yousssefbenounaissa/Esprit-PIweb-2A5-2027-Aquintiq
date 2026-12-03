<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/PartnerController.php';
require_once __DIR__ . '/PartnershipController.php';

/** Page CRUD Partenaires réservée à l'administrateur. */
class PartnersAdminController extends Controller {
    public function index(): void {
        requireRole('Administrateur');
        $partnerC=new PartnerController(); $partnershipC=new PartnershipController();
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
                try { $partnershipC->addPartnership($form); flash('ok','Partenariat ajouté avec succès.'); redirect('admin-partners'); }
                catch(PDOException $e) { $errors['general']='Enregistrement impossible. Vérifiez les données saisies.'; }
            }
        }
        try { $partners=$partnerC->getAllPartners(); $partnerships=$partnershipC->getAllPartnerships(); }
        catch(PDOException $e) { $partners=[]; $partnerships=[]; flash('err','Erreur de lecture de la base de données. Vérifiez les tables partenaire et partenariat.'); }
        $flash=takeFlash(); $csrf=csrfToken(); $title='Partenaires | AQUINTIQ'; $currentPage='admin-partners';
        $this->render('partners-admin',get_defined_vars(),'partners-js','back');
    }
    public function partnerForm(): void {
        requireRole('Administrateur'); $c=new PartnerController(); $id=isset($_GET['id'])?(int)$_GET['id']:null; $edit=$id?$c->getPartnerById($id):null;
        if($id && !$edit){flash('err','Partenaire introuvable.'); redirect('admin-partners');}
        $d=['name'=>'','type'=>'','email'=>'','phone'=>'','address'=>'','url'=>'','status'=>'Actif','logo'=>'']; $errors=[];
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
            if(!$errors){ try { if($id)$c->updatePartner($d,$id); else $c->addPartner($d); flash('ok',$id?'Partenaire modifié.':'Partenaire ajouté.'); redirect('admin-partners'); }
                catch(PDOException $e){$errors['general']='Enregistrement impossible. Vérifiez les données et la base.';} }
        } elseif($edit) { foreach($d as $k=>$v) $d[$k]=(string)($edit[$k]??''); }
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
            if(!$errors){ try { if($id)$c->updatePartnership($d,$id); else $c->addPartnership($d); flash('ok',$id?'Partenariat modifié.':'Partenariat ajouté.'); redirect('admin-partners'); }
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
