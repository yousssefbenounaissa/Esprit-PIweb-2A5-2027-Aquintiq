<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Formation.php';
require_once __DIR__ . '/../models/TrainingSearch.php';
require_once __DIR__ . '/UserController.php';

/** Accès à la table `formation` (PDO, requêtes préparées) + règles métier des formations et recherche active. Les erreurs PDO remontent à la page, qui affiche un message. */
class FormationController extends Controller {

    public function addFormation(Formation $f): int {
        $sql = "INSERT INTO `formation` (`trainer_id`, `title`, `description`, `level`, `duration_h`, `capacity`, `status`) VALUES (:trainer_id, :title, :description, :level, :duration_h, :capacity, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($f));
        return (int) $db->lastInsertId();
    }

    public function updateFormation(Formation $f, int $id): void {
        $sql = "UPDATE `formation` SET `trainer_id` = :trainer_id, `title` = :title, `description` = :description, `level` = :level, `duration_h` = :duration_h, `capacity` = :capacity, `status` = :status WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($this->params($f) + ['id' => $id]);
    }

    public function deleteFormation(int $id): void {
        $query = config::getConnexion()->prepare("DELETE FROM `formation` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    private function params(Formation $f): array {
        return ['trainer_id' => $f->getTrainerId(), 'title' => $f->getTitle(), 'description' => $f->getDescription(), 'level' => $f->getLevel(),
                'duration_h' => $f->getDurationH(), 'capacity' => $f->getCapacity(), 'status' => $f->getStatus()];
    }

    private const SELECT = "SELECT f.*, u.name AS trainer_name,
            (SELECT COUNT(*) FROM `enrollment` e WHERE e.course_id = f.id AND e.status <> 'Annulé') AS seats_taken,
            (SELECT COUNT(*) FROM `course` co WHERE co.formation_id = f.id) AS course_count,
            COALESCE(rv.average_rating, 0) AS average_rating, COALESCE(rv.review_count, 0) AS review_count
            FROM `formation` f JOIN `user` u ON u.id = f.trainer_id
            LEFT JOIN (SELECT course_id, AVG(rating) AS average_rating, COUNT(*) AS review_count FROM `course_review` GROUP BY course_id) rv ON rv.course_id = f.id";

    /** Une formation avec formateur, places prises, nombre de cours et note moyenne. */
    public function getFormationById(int $id): ?array {
        $query = config::getConnexion()->prepare(self::SELECT . " WHERE f.id = ?");
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Formations dont l'identifiant est dans la liste, indexées par id. */
    public function getFormationsByIds(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) return [];
        $query = config::getConnexion()->prepare(self::SELECT . " WHERE f.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
        $query->execute($ids);
        return array_column($query->fetchAll(PDO::FETCH_ASSOC), null, 'id');
    }

    /** Recherche active : mot-clé (titre, description, cours), niveau, durée max, places libres. Front : formations publiées, classées par inscriptions puis note. */
    public function searchFormations(TrainingSearch $s, bool $publishedOnly = true): array {
        $where = []; $p = [];
        if ($publishedOnly) $where[] = "f.status = 'Publié'";
        elseif ($s->getStatusFilter() !== '') { $where[] = 'f.status = ?'; $p[] = $s->getStatusFilter(); }
        if ($s->getKeyword() !== '') {
            $where[] = "(f.title LIKE ? OR COALESCE(f.description, '') LIKE ? OR EXISTS (SELECT 1 FROM `course` sc WHERE sc.formation_id = f.id AND (sc.title LIKE ? OR COALESCE(sc.description, '') LIKE ?)))";
            $like = '%' . addcslashes($s->getKeyword(), '%_\\') . '%';
            array_push($p, $like, $like, $like, $like);
        }
        if ($s->getLevel() !== '') { $where[] = 'f.level = ?'; $p[] = $s->getLevel(); }
        if ($s->getMaxDurationH() !== null) { $where[] = 'f.duration_h <= ?'; $p[] = $s->getMaxDurationH(); }
        if ($s->getOnlyOpen()) $where[] = "(SELECT COUNT(*) FROM `enrollment` e WHERE e.course_id = f.id AND e.status <> 'Annulé') < f.capacity";
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $sql .= $publishedOnly ? ' ORDER BY seats_taken DESC, average_rating DESC, review_count DESC, f.title' : ' ORDER BY f.id DESC';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($p);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Identifiants des formations animées par ce formateur. */
    public function getIdsByTrainer(int $userId): array {
        $query = config::getConnexion()->prepare("SELECT id FROM `formation` WHERE trainer_id = ?");
        $query->execute([$userId]);
        return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Utilisateurs pouvant être formateur (Technicien ou Administrateur). */
    public function getTrainers(): array {
        $marks = implode(',', array_fill(0, count(Formation::TRAINER_ROLES), '?'));
        $query = config::getConnexion()->prepare("SELECT u.* FROM `user` u JOIN `role` r ON r.id = u.role_id WHERE r.name IN ($marks) ORDER BY u.name");
        $query->execute(Formation::TRAINER_ROLES);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function titleExists(string $title, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `formation` WHERE LOWER(title) = LOWER(?) AND id <> ?");
        $query->execute([$title, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    /** Places occupées = inscriptions non annulées (on peut exclure une inscription, ex. celle qu'on modifie). */
    public function seatsTaken(int $formationId, int $excludeEnrollmentId = 0): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `enrollment` WHERE course_id = ? AND status <> 'Annulé' AND id <> ?");
        $query->execute([$formationId, $excludeEnrollmentId]);
        return (int) $query->fetchColumn();
    }

    // ---------- Règles métier ----------
    /** Entier strictement numérique dans [min, max], sinon null (refuse « 12abc », « 1.5 », « -3 »). */
    public static function intIn(string $raw, int $min, int $max): ?int {
        if (!preg_match('/^\d{1,5}$/', $raw)) return null;
        $n = (int) $raw;
        return ($n >= $min && $n <= $max) ? $n : null;
    }

    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['title' => $g('title'), 'description' => $g('description'), 'trainer_id' => $g('trainer_id'), 'level' => $g('level'),
                'duration_h' => $g('duration_h'), 'capacity' => $g('capacity'), 'status' => $g('status') ?: 'Publié'];
    }

    /** Validation PHP (identique au JavaScript). F1 titre 3-120 et unique, F2 durée 1-200 h / places 1-500, F3 formateur Technicien ou Administrateur, F4 places ≥ inscrits actifs. */
    public function validate(array $d, int $id = 0): array {
        $e = [];
        $len = mb_strlen($d['title']);
        if ($len < 3 || $len > 120) $e['title'] = 'Titre : 3 à 120 caractères.';
        elseif ($this->titleExists($d['title'], $id)) $e['title'] = 'Une formation porte déjà ce titre.';
        if (mb_strlen($d['description']) > 4000) $e['description'] = 'Description : 4000 caractères maximum.';
        $dur = self::intIn($d['duration_h'], 1, 200); $cap = self::intIn($d['capacity'], 1, 500);
        if ($dur === null) $e['duration_h'] = 'Durée : un entier entre 1 et 200 heures.';
        if ($cap === null) $e['capacity'] = 'Places : un entier entre 1 et 500.';
        if (!in_array($d['level'], Formation::LEVELS, true)) $e['level'] = 'Niveau invalide.';
        if (!in_array($d['status'], Formation::STATUSES, true)) $e['status'] = 'Statut invalide.';
        $trainerOk = false;
        if (ctype_digit($d['trainer_id']) && (int) $d['trainer_id'] > 0) {
            $u = (new UserController())->getUserById((int) $d['trainer_id']);
            if ($u) { $q = config::getConnexion()->prepare("SELECT name FROM `role` WHERE id = ?"); $q->execute([(int) $u['role_id']]); $trainerOk = in_array((string) $q->fetchColumn(), Formation::TRAINER_ROLES, true); }
        }
        if (!$trainerOk) $e['trainer_id'] = 'Choisissez un formateur valide (Technicien ou Administrateur).';
        if ($id > 0 && $cap !== null && !isset($e['capacity']) && $cap < $this->seatsTaken($id)) $e['capacity'] = 'Il y a déjà ' . $this->seatsTaken($id) . ' inscrits actifs : places insuffisantes.';
        return $e;
    }

    public function makeFormation(array $d): Formation {
        return new Formation((int) $d['trainer_id'], $d['title'], $d['description'] !== '' ? $d['description'] : null, $d['level'], (int) $d['duration_h'], (int) $d['capacity'], $d['status']);
    }

    /** Une formation avec des apprenants encore inscrits ne se supprime pas (la passer en Brouillon). Renvoie un message ou null. */
    public function deleteError(int $id): ?string {
        return $this->seatsTaken($id) > 0 ? 'Suppression impossible : des apprenants sont encore inscrits à cette formation (passez-la en Brouillon).' : null;
    }

    /** Message si la formation est complète, sinon null. */
    public function seatError(array $formation, int $excludeEnrollmentId = 0): ?string {
        $taken = $this->seatsTaken((int) $formation['id'], $excludeEnrollmentId);
        return $taken >= (int) $formation['capacity'] ? 'Cette formation est complète (' . $taken . '/' . (int) $formation['capacity'] . ' places).' : null;
    }
}
