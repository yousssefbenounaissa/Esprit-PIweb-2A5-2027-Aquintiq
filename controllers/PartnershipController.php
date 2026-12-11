<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Partnership.php';

/** Accès à la table `partnership` (PDO, requêtes préparées) et règles métier : partenaire existant, dates cohérentes, budget positif. */
class PartnershipController extends Controller {

    public function addPartnership(Partnership $ps): int {
        $sql = "INSERT INTO `partnership` (`partner_id`, `title`, `description`, `start_date`, `end_date`, `budget_dt`, `status`) VALUES (:partner_id, :title, :description, :start_date, :end_date, :budget_dt, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($ps));
        return (int) $db->lastInsertId();
    }

    /** Tous les partenariats avec le nom et le type du partenaire (Back Office). */
    public function getAllPartnerships(): array {
        $db = config::getConnexion();
        return $db->query("SELECT ps.*, p.name AS partner_name, p.type AS partner_type FROM `partnership` ps JOIN `partner` p ON p.id = ps.partner_id ORDER BY ps.start_date DESC, ps.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste publique : partenariats des partenaires actifs. */
    public function getPublicPartnerships(): array {
        $db = config::getConnexion();
        return $db->query("SELECT ps.*, p.name AS partner_name, p.type AS partner_type FROM `partnership` ps JOIN `partner` p ON p.id = ps.partner_id WHERE p.status = 'Actif' ORDER BY ps.start_date DESC, ps.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnershipById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `partnership` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePartnership(Partnership $ps, int $id): void {
        $sql = "UPDATE `partnership` SET `partner_id` = :partner_id, `title` = :title, `description` = :description, `start_date` = :start_date, `end_date` = :end_date, `budget_dt` = :budget_dt, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($ps) + ['id' => $id]);
    }

    public function deletePartnership(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `partnership` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    private function params(Partnership $ps): array {
        return ['partner_id' => $ps->getPartnerId(), 'title' => $ps->getTitle(), 'description' => $ps->getDescription(), 'start_date' => $ps->getStartDate(),
                'end_date' => $ps->getEndDate(), 'budget_dt' => $ps->getBudgetDt(), 'status' => $ps->getStatus()];
    }

    // ---------- Règles métier ----------
    public function cleanInput(array $post): array {
        $d = [];
        foreach (['partner_id', 'title', 'description', 'start_date', 'end_date', 'budget_dt', 'status'] as $k) $d[$k] = trim((string) ($post[$k] ?? ''));
        $d['budget_dt'] = str_replace([' ', ','], ['', '.'], $d['budget_dt']);   // « 1 500,5 » → 1500.5
        return $d;
    }

    public function validate(array $d): array {
        $e = [];
        $partnerId = (int) $d['partner_id'];
        if ($partnerId < 1) $e['partner_id'] = 'Choisissez un partenaire.';
        else {
            $db = config::getConnexion();
            $q = $db->prepare("SELECT id FROM `partner` WHERE id = :id");
            $q->execute(['id' => $partnerId]);
            if (!$q->fetch()) $e['partner_id'] = 'Ce partenaire n’existe pas.';
        }
        if (mb_strlen($d['title']) < 2 || mb_strlen($d['title']) > 120) $e['title'] = 'Le titre doit contenir entre 2 et 120 caractères.';
        if (mb_strlen($d['description']) > 1500) $e['description'] = 'Description trop longue (1500 caractères maximum).';
        foreach (['start_date' => 'début', 'end_date' => 'fin'] as $k => $lab) {
            $dt = DateTime::createFromFormat('!Y-m-d', $d[$k]);
            if (!$dt || $dt->format('Y-m-d') !== $d[$k]) $e[$k] = "Date de $lab invalide.";
        }
        if (!isset($e['start_date']) && !isset($e['end_date']) && $d['end_date'] < $d['start_date']) $e['end_date'] = 'La date de fin ne peut pas précéder la date de début.';
        if (!is_numeric($d['budget_dt']) || (float) $d['budget_dt'] < 0 || (float) $d['budget_dt'] > 99999999.999) $e['budget_dt'] = 'Budget invalide (montant positif ou nul).';
        if (!in_array($d['status'], Partnership::STATUSES, true)) $e['status'] = 'Statut invalide.';
        return $e;
    }

    public function makePartnership(array $d): Partnership {
        return new Partnership((int) $d['partner_id'], $d['title'], $d['description'] !== '' ? $d['description'] : null, $d['start_date'], $d['end_date'], round((float) $d['budget_dt'], 3), $d['status']);
    }
}
