<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Role.php';

/** Accès à la table `role` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class RoleController extends Controller {

    public function addRole(Role $role): int {
        $sql = "INSERT INTO `role` (`name`) VALUES (:name)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'name' => $role->getName()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllRoles(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `role` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRoleById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `role` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateRole(Role $role, int $id): void {
        $sql = "UPDATE `role` SET `name` = :name WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'name' => $role->getName()
        ]);
    }

    public function deleteRole(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `role` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    public function getRoleByName(string $name): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `role` WHERE name = :name");
        $query->execute(['name' => $name]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
