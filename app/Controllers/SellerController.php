<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Seller.php';

class SellerController {

    public function getAllSellers(): array {
        $sql = "SELECT id, first_name, last_name, phone FROM seller ORDER BY id";
        $db = config::getConnexion();
        try {
            $query = $db->query($sql);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Vendeur relié au compte connecté ($user = $_SESSION['user']). Créé automatiquement la première fois.
    public function getSellerForUser(array $user) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM seller WHERE user_id = :u");
            $query->execute(['u' => $user['id']]);
            $seller = $query->fetch(PDO::FETCH_ASSOC);
            if ($seller) return $seller;

            // Même nom qu'un vendeur de l'équipe pas encore relié : on le relie à ce compte
            $name = trim((string) $user['name']);
            $query = $db->prepare("SELECT * FROM seller WHERE user_id IS NULL AND LOWER(CONCAT(first_name, ' ', last_name)) = LOWER(:n) LIMIT 1");
            $query->execute(['n' => $name]);
            $seller = $query->fetch(PDO::FETCH_ASSOC);
            if ($seller) {
                $db->prepare("UPDATE seller SET user_id = :u WHERE id = :id")->execute(['u' => $user['id'], 'id' => $seller['id']]);
                $seller['user_id'] = $user['id'];
                return $seller;
            }

            // Sinon on crée un vendeur avec le nom du compte
            $parts = preg_split('/\s+/', $name, 2);
            $first = $parts[0] ?? $name;
            $last = $parts[1] ?? '';
            $db->prepare("INSERT INTO seller (first_name, last_name, phone, user_id) VALUES (:f, :l, :p, :u)")
               ->execute(['f' => $first, 'l' => $last, 'p' => $user['phone'] ?? null, 'u' => $user['id']]);
            return ['id' => (int) $db->lastInsertId(), 'first_name' => $first, 'last_name' => $last, 'phone' => null, 'user_id' => $user['id']];
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return null;
        }
    }
}
?>
