<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/CourseChatMessage.php';
require_once __DIR__ . '/EnrollmentController.php';
require_once __DIR__ . '/FormationController.php';

/** Accès à la table `course_chat_message` : questions privées d'un apprenant au formateur d'une formation, et réponses. */
class CourseChatController extends Controller {

    public function addMessage(CourseChatMessage $m): int {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO `course_chat_message` (`course_id`, `farmer_id`, `sender_id`, `body`) VALUES (:course_id, :farmer_id, :sender_id, :body)");
        $query->execute(['course_id' => $m->getCourseId(), 'farmer_id' => $m->getFarmerId(), 'sender_id' => $m->getSenderId(), 'body' => $m->getBody()]);
        return (int) $db->lastInsertId();
    }

    /** Messages de la conversation d'un apprenant pour une formation. */
    public function getMessages(int $formationId, int $farmerId): array {
        $query = config::getConnexion()->prepare("SELECT m.*, u.name AS sender_name FROM `course_chat_message` m JOIN `user` u ON u.id = m.sender_id WHERE m.course_id = ? AND m.farmer_id = ? ORDER BY m.id");
        $query->execute([$formationId, $farmerId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste des conversations (d'un formateur, ou toutes si $trainerId est null), la plus récente d'abord. */
    public function getInbox(?int $trainerId = null): array {
        $sql = "SELECT t.course_id, t.farmer_id, t.last_id, t.unread_count, f.title AS course_title, u.name AS farmer_name, lm.body AS last_body, lm.sent_at AS last_sent_at
                FROM (SELECT m.course_id, m.farmer_id, MAX(m.id) AS last_id,
                             SUM(CASE WHEN m.sender_id = m.farmer_id AND m.read_at IS NULL THEN 1 ELSE 0 END) AS unread_count
                      FROM `course_chat_message` m GROUP BY m.course_id, m.farmer_id) t
                JOIN `formation` f ON f.id = t.course_id
                JOIN `user` u ON u.id = t.farmer_id
                JOIN `course_chat_message` lm ON lm.id = t.last_id";
        $p = [];
        if ($trainerId !== null) { $sql .= " WHERE f.trainer_id = ?"; $p[] = $trainerId; }
        $query = config::getConnexion()->prepare($sql . " ORDER BY t.last_id DESC");
        $query->execute($p);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasThread(int $formationId, int $farmerId): bool {
        $query = config::getConnexion()->prepare("SELECT COUNT(*) FROM `course_chat_message` WHERE course_id = ? AND farmer_id = ?");
        $query->execute([$formationId, $farmerId]);
        return (int) $query->fetchColumn() > 0;
    }

    /** L'apprenant lit les réponses : elles passent en « lues ». */
    public function markReadByFarmer(int $formationId, int $farmerId): void {
        config::getConnexion()->prepare("UPDATE `course_chat_message` SET read_at = ? WHERE course_id = ? AND farmer_id = ? AND sender_id <> farmer_id AND read_at IS NULL")->execute([date('Y-m-d H:i:s'), $formationId, $farmerId]);
    }

    /** Le formateur lit les questions de l'apprenant. */
    public function markReadByInstructor(int $formationId, int $farmerId): void {
        config::getConnexion()->prepare("UPDATE `course_chat_message` SET read_at = ? WHERE course_id = ? AND farmer_id = ? AND sender_id = farmer_id AND read_at IS NULL")->execute([date('Y-m-d H:i:s'), $formationId, $farmerId]);
    }

    // ---------- Règles ----------
    /** L'apprenant (inscrit, rôle Agriculteur) pose une question. Renvoie [succès, message]. */
    public function ask(array $me, int $formationId, string $body): array {
        $formation = (new FormationController())->getFormationById($formationId);
        $en = (new EnrollmentController())->findFor($formationId, (int) $me['id']);
        $body = trim($body);
        if (($me['role'] ?? '') !== 'Agriculteur' || !$formation || !$en || $en['status'] === 'Annulé') return [false, 'Inscrivez-vous à la formation pour poser une question.'];
        if ($body === '' || mb_strlen($body) > 2000) return [false, 'La question doit contenir entre 1 et 2000 caractères.'];
        $this->addMessage(new CourseChatMessage($formationId, (int) $me['id'], (int) $me['id'], $body));
        return [true, 'Question envoyée au formateur.'];
    }

    /** Le formateur de la formation (ou un administrateur) répond à un apprenant. Renvoie [succès, message]. */
    public function reply(array $me, int $formationId, int $farmerId, string $body): array {
        $formation = (new FormationController())->getFormationById($formationId);
        $body = trim($body);
        $can = $formation && ((int) $formation['trainer_id'] === (int) $me['id'] || ($me['role'] ?? '') === 'Administrateur');
        if (!$can || !$this->hasThread($formationId, $farmerId)) return [false, 'Conversation introuvable ou accès refusé.'];
        if ($body === '' || mb_strlen($body) > 2000) return [false, 'La réponse doit contenir entre 1 et 2000 caractères.'];
        $this->addMessage(new CourseChatMessage($formationId, $farmerId, (int) $me['id'], $body));
        return [true, 'Réponse envoyée.'];
    }
}
