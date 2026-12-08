<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Partnership.php';

/** CRUD de la table partenariat et règles métier associées. */
class PartnershipController extends Controller {
    public function getAllPartnerships(): array {
        $sql="SELECT p.*, pa.name AS partenaire_name FROM partenariat p INNER JOIN partenaire pa ON pa.id=p.partenaire_id ORDER BY p.id DESC";
        return config::getConnexion()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getPartnershipById(int $id): ?array {
        $q=config::getConnexion()->prepare('SELECT * FROM partenariat WHERE id=:id'); $q->execute(['id'=>$id]); return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function addPartnership(Partnership $partnership): int {
        $sql = "INSERT INTO partenariat (partenaire_id,title,description,start_date,end_date,budget_dt,status)
                VALUES (:partenaire_id,:title,:description,:start_date,:end_date,:budget_dt,:status)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'partenaire_id' => $partnership->getPartnerId(),
                'title' => $partnership->getTitle(),
                'description' => $partnership->getDescription(),
                'start_date' => $partnership->getStartDate(),
                'end_date' => $partnership->getEndDate(),
                'budget_dt' => $partnership->getBudgetDt(),
                'status' => $partnership->getStatus()
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updatePartnership(Partnership $partnership, int $id): void {
        $sql = "UPDATE partenariat SET partenaire_id=:partenaire_id, title=:title, description=:description, start_date=:start_date, end_date=:end_date, budget_dt=:budget_dt, status=:status WHERE id=:id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'partenaire_id' => $partnership->getPartnerId(),
            'title' => $partnership->getTitle(),
            'description' => $partnership->getDescription(),
            'start_date' => $partnership->getStartDate(),
            'end_date' => $partnership->getEndDate(),
            'budget_dt' => $partnership->getBudgetDt(),
            'status' => $partnership->getStatus()
        ]);
    }
    public function deletePartnership(int $id): void {
        config::getConnexion()->prepare('DELETE FROM partenariat WHERE id=:id')->execute(['id'=>$id]);
    }
    /** Lit les valeurs ENUM depuis MySQL pour respecter exactement le schéma installé. */
    public function getStatuses(): array {
        $q=config::getConnexion()->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenariat' AND COLUMN_NAME='status'");
        $q->execute(); $type=(string)$q->fetchColumn();
        if (preg_match('/^enum\\((.*)\\)$/i',$type,$m)) {
            preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/",$m[1],$matches);
            if (!empty($matches[1])) return array_map(fn($v)=>stripslashes($v),$matches[1]);
        }
        return ['En préparation','En cours','Terminé'];
    }
    public function validate(array $d, ?int $id=null): array {
        $e=[];
        if ($d['partenaire_id']<1) $e['partenaire_id']='Choisissez un partenaire.';
        else { $q=config::getConnexion()->prepare('SELECT id FROM partenaire WHERE id=:id'); $q->execute(['id'=>$d['partenaire_id']]); if(!$q->fetch()) $e['partenaire_id']='Partenaire inexistant.'; }
        if (mb_strlen($d['title'])<2 || mb_strlen($d['title'])>120) $e['title']='Le titre doit contenir entre 2 et 120 caractères.';
        foreach(['start_date','end_date'] as $f) { $dt=DateTime::createFromFormat('!Y-m-d',$d[$f]); if(!$dt || $dt->format('Y-m-d')!==$d[$f]) $e[$f]='Date invalide.'; }
        if (!isset($e['start_date']) && !isset($e['end_date']) && $d['end_date']<$d['start_date']) $e['end_date']='La date de fin doit être postérieure ou égale à la date de début.';
        if (!is_numeric($d['budget_dt']) || (float)$d['budget_dt']<0 || (float)$d['budget_dt']>99999999.999) $e['budget_dt']='Budget invalide (montant positif attendu).';
        if (!in_array($d['status'],$this->getStatuses(),true)) $e['status']='Statut invalide.';
        if ($id!==null && !$this->getPartnershipById($id)) $e['general']='Partenariat introuvable.';
        return $e;
    }
}
