<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/ContactMessage.php';

/** Accès à la table `contact_message` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class ContactMessageController extends Controller {

    public function addContactMessage(ContactMessage $contactMessage): int {
        $sql = "INSERT INTO `contact_message` (`name`, `email`, `subject`, `message`) VALUES (:name, :email, :subject, :message)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'name' => $contactMessage->getName(),
            'email' => $contactMessage->getEmail(),
            'subject' => $contactMessage->getSubject(),
            'message' => $contactMessage->getMessage()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllContactMessages(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `contact_message` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getContactMessageById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `contact_message` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateContactMessage(ContactMessage $contactMessage, int $id): void {
        $sql = "UPDATE `contact_message` SET `name` = :name, `email` = :email, `subject` = :subject, `message` = :message WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'name' => $contactMessage->getName(),
            'email' => $contactMessage->getEmail(),
            'subject' => $contactMessage->getSubject(),
            'message' => $contactMessage->getMessage()
        ]);
    }

    public function deleteContactMessage(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `contact_message` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
