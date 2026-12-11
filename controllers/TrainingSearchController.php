<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/TrainingSearch.php';
require_once __DIR__ . '/FormationController.php';

/** Accès à la table `training_search` : recherches de formations enregistrées par un utilisateur (INSERT / SELECT / UPDATE / DELETE). */
class TrainingSearchController extends Controller {

    public function addSearch(TrainingSearch $s): int {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO `training_search` (`user_id`, `label`, `keyword`, `level`, `max_duration_h`, `only_open`) VALUES (:user_id, :label, :keyword, :level, :max_duration_h, :only_open)");
        $query->execute($this->params($s));
        return (int) $db->lastInsertId();
    }

    public function updateSearch(TrainingSearch $s, int $id): void {
        $query = config::getConnexion()->prepare("UPDATE `training_search` SET `label` = :label, `keyword` = :keyword, `level` = :level, `max_duration_h` = :max_duration_h, `only_open` = :only_open WHERE id = :id AND user_id = :user_id");
        $query->execute($this->params($s) + ['id' => $id]);
    }

    public function deleteSearch(int $id, int $userId): void {
        $query = config::getConnexion()->prepare("DELETE FROM `training_search` WHERE id = ? AND user_id = ?");
        $query->execute([$id, $userId]);
    }

    private function params(TrainingSearch $s): array {
        return ['user_id' => $s->getUserId(), 'label' => $s->getLabel(), 'keyword' => $s->getKeyword(), 'level' => $s->getLevel() === '' ? null : $s->getLevel(),
                'max_duration_h' => $s->getMaxDurationH(), 'only_open' => $s->getOnlyOpen() ? 1 : 0];
    }

    /** Recherches enregistrées de l'utilisateur (objets TrainingSearch). */
    public function getByUser(int $userId): array {
        $query = config::getConnexion()->prepare("SELECT * FROM `training_search` WHERE user_id = ? ORDER BY id DESC");
        $query->execute([$userId]);
        return array_map(fn(array $r) => TrainingSearch::fromArray($r), $query->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countByUser(int $userId): int {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `training_search` WHERE user_id = ?");
        $query->execute([$userId]);
        return (int) $query->fetchColumn();
    }

    /** Une recherche, seulement si elle appartient à l'utilisateur. */
    public function findOwned(int $id, int $userId): ?TrainingSearch {
        $query = config::getConnexion()->prepare("SELECT * FROM `training_search` WHERE id = ? AND user_id = ?");
        $query->execute([$id, $userId]);
        $r = $query->fetch(PDO::FETCH_ASSOC);
        return $r ? TrainingSearch::fromArray($r) : null;
    }

    /** Un autre nom identique pour cet utilisateur ? */
    public function labelExists(int $userId, string $label, int $exceptId = 0): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `training_search` WHERE user_id = ? AND LOWER(label) = LOWER(?) AND id <> ?");
        $query->execute([$userId, $label, $exceptId]);
        return (int) $query->fetchColumn() > 0;
    }

    /** Construit la recherche depuis le formulaire. Renvoie [TrainingSearch, erreurs, saisie brute de la durée]. R5 : nom unique par utilisateur, 12 recherches maximum. */
    public function fromPost(array $post, int $userId, int $id = 0): array {
        $rawMax = trim((string) ($post['max_h'] ?? ''));
        $level = (string) ($post['level'] ?? '');
        $e = []; $max = null;
        if ($rawMax !== '') { $max = FormationController::intIn($rawMax, 1, 200); if ($max === null) $e['max_h'] = 'Durée max : un entier entre 1 et 200, ou vide.'; }
        if (!in_array($level, ['', ...Formation::LEVELS], true)) { $e['level'] = 'Niveau invalide.'; $level = ''; }
        $s = new TrainingSearch($userId, trim((string) ($post['label'] ?? '')), trim((string) ($post['keyword'] ?? '')), $level, $max, ($post['only_open'] ?? '') === '1');
        if (mb_strlen($s->getLabel()) < 3 || mb_strlen($s->getLabel()) > 80) $e['label'] = 'Nom : 3 à 80 caractères.';
        elseif ($this->labelExists($userId, $s->getLabel(), $id)) $e['label'] = 'Vous avez déjà une recherche avec ce nom.';
        if (mb_strlen($s->getKeyword()) > 80) $e['keyword'] = 'Mot-clé : 80 caractères maximum.';
        if (!$s->hasCriteria() && !isset($e['max_h'])) $e['keyword'] = 'Indiquez au moins un critère (mot-clé, niveau, durée ou places disponibles).';
        if ($id === 0 && $this->countByUser($userId) >= TrainingSearch::MAX_PER_USER) $e['label'] = 'Limite atteinte : ' . TrainingSearch::MAX_PER_USER . ' recherches enregistrées.';
        return [$s, $e, $rawMax];
    }
}
