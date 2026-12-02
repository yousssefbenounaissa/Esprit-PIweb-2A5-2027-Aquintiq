<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Partner.php';

/** Accès à la table `partner` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class PartnerController extends Controller {

    public function addPartner(Partner $partner): int {
        $sql = "INSERT INTO `partner` (`name`, `logo`, `type`, `url`, `city`, `status`) VALUES (:name, :logo, :type, :url, :city, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'name' => $partner->getName(),
            'logo' => $partner->getLogo(),
            'type' => $partner->getType(),
            'url' => $partner->getUrl(),
            'city' => $partner->getCity(),
            'status' => $partner->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllPartners(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `partner` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPartnerById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `partner` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updatePartner(Partner $partner, int $id): void {
        $sql = "UPDATE `partner` SET `name` = :name, `logo` = :logo, `type` = :type, `url` = :url, `city` = :city, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'name' => $partner->getName(),
            'logo' => $partner->getLogo(),
            'type' => $partner->getType(),
            'url' => $partner->getUrl(),
            'city' => $partner->getCity(),
            'status' => $partner->getStatus()
        ]);
    }

    public function deletePartner(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `partner` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
