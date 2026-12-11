<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/../models/Product.php';

/** Accès à la table `product` (PDO, requêtes préparées) + règles métier. Les erreurs PDO remontent à la page, qui affiche un message. */
class ProductController extends Controller {

    // Requête de base : le produit + le nom et le téléphone de son vendeur (compte `user`)
    private const SELECT = "SELECT p.*, u.name AS seller_name, u.phone AS seller_phone FROM `product` p JOIN `user` u ON u.id = p.seller_id";

    public function addProduct(Product $product): int {
        $sql = "INSERT INTO `product` (`seller_id`, `name`, `category`, `description`, `price_dt`, `unit`, `stock`, `status`, `image`) VALUES (:seller_id, :name, :category, :description, :price_dt, :unit, :stock, :status, :image)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($product));
        return (int) $db->lastInsertId();
    }

    /** Back Office : tous les produits avec leur vendeur. */
    public function getAllProducts(): array {
        return config::getConnexion()->query(self::SELECT . " ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Front Office : produits publiés, avec recherche / filtres / tri ($f : q, category, min, max, in_stock, sort). */
    public function getPublishedProducts(array $f = []): array {
        $sql = self::SELECT . " WHERE p.status = 'Publié'";
        $args = [];
        if (!empty($f['q'])) {
            $sql .= " AND (p.name LIKE :q1 OR u.name LIKE :q2)";
            $like = '%' . (string) $f['q'] . '%';
            $args['q1'] = $args['q2'] = $like;
        }
        if (!empty($f['category'])) { $sql .= " AND p.category = :category"; $args['category'] = $f['category']; }
        if (($f['min'] ?? '') !== '') { $sql .= " AND p.price_dt >= :min"; $args['min'] = $f['min']; }
        if (($f['max'] ?? '') !== '') { $sql .= " AND p.price_dt <= :max"; $args['max'] = $f['max']; }
        if (!empty($f['in_stock']))   { $sql .= " AND p.stock > 0"; }
        $sorts = ['recent' => 'p.id DESC', 'price_asc' => 'p.price_dt ASC', 'price_desc' => 'p.price_dt DESC', 'name' => 'p.name ASC', 'stock' => 'p.stock DESC'];
        $sql .= " ORDER BY " . ($sorts[$f['sort'] ?? ''] ?? $sorts['recent']);
        $query = config::getConnexion()->prepare($sql);
        $query->execute($args);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductById(int $id): ?array {
        $query = config::getConnexion()->prepare(self::SELECT . " WHERE p.id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Tous les produits d'un vendeur (publiés ou non) : page « Mes produits ». */
    public function getProductsBySeller(int $sellerId): array {
        $query = config::getConnexion()->prepare(self::SELECT . " WHERE p.seller_id = :seller_id ORDER BY p.id DESC");
        $query->execute(['seller_id' => $sellerId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Autres produits publiés du même vendeur. */
    public function getOtherProducts(int $sellerId, int $exceptId): array {
        $query = config::getConnexion()->prepare(self::SELECT . " WHERE p.seller_id = :seller_id AND p.id <> :id AND p.status = 'Publié' ORDER BY p.id DESC LIMIT 4");
        $query->execute(['seller_id' => $sellerId, 'id' => $exceptId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    /** [catégorie => nombre de produits publiés]. */
    public function getCategoryCounts(): array {
        $rows = config::getConnexion()->query("SELECT category, COUNT(*) AS n FROM `product` WHERE status = 'Publié' GROUP BY category")->fetchAll(PDO::FETCH_ASSOC);
        return array_column($rows, 'n', 'category');
    }

    public function updateProduct(Product $product, int $id): void {
        $sql = "UPDATE `product` SET `seller_id` = :seller_id, `name` = :name, `category` = :category, `description` = :description, `price_dt` = :price_dt, `unit` = :unit, `stock` = :stock, `status` = :status, `image` = :image WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($this->params($product) + ['id' => $id]);
    }

    /** Publié <-> Brouillon. */
    public function toggleStatus(int $id): void {
        $query = config::getConnexion()->prepare("UPDATE `product` SET status = CASE WHEN status = 'Publié' THEN 'Brouillon' ELSE 'Publié' END WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    /** Les commandes du produit sont supprimées avec lui (ON DELETE CASCADE). */
    public function deleteProduct(int $id): void {
        $old = $this->getProductById($id);
        $db = config::getConnexion();
        $db->prepare("DELETE FROM `shop_order` WHERE product_id = :id")->execute(['id' => $id]);
        $db->prepare("DELETE FROM `product` WHERE id = :id")->execute(['id' => $id]);
        if ($old) $this->deleteImage($old['image'] ?? null);   // la photo du produit est supprimée avec lui
    }

    private function params(Product $p): array {
        return ['seller_id' => $p->getSellerId(), 'name' => $p->getName(), 'category' => $p->getCategory(), 'description' => $p->getDescription(),
                'price_dt' => $p->getPriceDt(), 'unit' => $p->getUnit(), 'stock' => $p->getStock(), 'status' => $p->getStatus(), 'image' => $p->getImage()];
    }

    // ---------- Validation et aides communes (pages Back Office et Front Office) ----------

    /** Nettoie les champs du formulaire produit (tableau $_POST). */
    public function cleanInput(array $post): array {
        return [
            'seller_id'   => (int) ($post['seller_id'] ?? 0),
            'name'        => trim((string) ($post['name'] ?? '')),
            'category'    => trim((string) ($post['category'] ?? '')),
            'unit'        => trim((string) ($post['unit'] ?? '')),
            'price_dt'    => str_replace(',', '.', trim((string) ($post['price_dt'] ?? ''))),
            'stock'       => trim((string) ($post['stock'] ?? '')),
            'description' => trim((string) ($post['description'] ?? '')),
            'status'      => ($post['status'] ?? '') === 'Brouillon' ? 'Brouillon' : 'Publié',
        ];
    }

    /** Validation PHP (la même que le JS). Renvoie [champ => message]. */
    public function validate(array $d): array {
        $e = [];
        $seller = $d['seller_id'] > 0 ? (new UserController())->getUserById((int) $d['seller_id']) : null;
        if (!$seller)                                                      $e['seller_id'] = 'Choisissez le vendeur.';
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 80)       $e['name'] = 'Le nom du produit doit contenir 2 à 80 caractères.';
        if (!isset(Product::CATEGORIES[$d['category']]))                   $e['category'] = 'Choisissez une catégorie.';
        if (!in_array($d['unit'], Product::UNITS, true))                   $e['unit'] = 'Choisissez une unité (kg, L, pièce, botte).';
        if (!is_numeric($d['price_dt']) || (float) $d['price_dt'] <= 0 || (float) $d['price_dt'] > 100000) $e['price_dt'] = 'Le prix doit être supérieur à 0 DT (100 000 DT maximum).';
        if ($d['stock'] === '' || !ctype_digit($d['stock']) || (int) $d['stock'] > 1000000) $e['stock'] = 'La quantité doit être un nombre entier positif ou nul.';
        if (mb_strlen($d['description']) > 500)                            $e['description'] = 'La description ne doit pas dépasser 500 caractères.';
        return $e;
    }

    /** Construit l'objet Product à partir des données validées. */
    public function makeProduct(array $d, ?string $image = null): Product {
        return new Product($d['seller_id'], $d['name'], $d['category'], $d['description'] !== '' ? $d['description'] : null, round((float) $d['price_dt'], 3), $d['unit'], (int) $d['stock'], $d['status'], $image);
    }

    // ---------- Photo du produit (téléversement) ----------
    private const MAX_BYTES = 2097152;   // 2 Mo

    /** Nom du fichier photo à enregistrer : le nouveau fichier téléversé (vérifié), ou null si on retire la photo, ou l'ancienne si rien ne change. Lance RuntimeException avec un message clair. */
    public function resolveImage(?array $file, bool $remove, ?string $current): ?string {
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) return $this->storeImage($file);
        return $remove ? null : $current;
    }

    /** Vérifie l'image (type réel, taille), la redimensionne en 480×360 (si GD est disponible) et renvoie le nom du fichier créé dans uploads/products. */
    private function storeImage(array $f): string {
        $err = $f['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Photo trop lourde (2 Mo maximum).');
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))   throw new RuntimeException('Échec du téléversement de la photo, réessayez.');
        if ($f['size'] > self::MAX_BYTES)                                   throw new RuntimeException('Photo trop lourde (2 Mo maximum).');
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Format non pris en charge (JPG, PNG ou WebP).');
        if ($info[0] * $info[1] > 25000000)     throw new RuntimeException('Photo trop grande (25 mégapixels maximum).');
        $dir = dirname(__DIR__) . '/uploads/products';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier uploads/products introuvable.');
        $base = 'p_' . bin2hex(random_bytes(6));   // le nom ne vient jamais de l'utilisateur
        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
            if ($src) {
                $w = imagesx($src); $h = imagesy($src);
                $ratio = 4 / 3; $cw = $w; $ch = (int) round($w / $ratio);   // recadrage centré 4:3
                if ($ch > $h) { $ch = $h; $cw = (int) round($h * $ratio); }
                $dst = imagecreatetruecolor(480, 360);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, intdiv($w - $cw, 2), intdiv($h - $ch, 2), 480, 360, $cw, $ch);
                $ok = imagejpeg($dst, "$dir/$base.jpg", 85);
                imagedestroy($src); imagedestroy($dst);
                if ($ok) return "$base.jpg";
            }
        }
        $name = $base . '.' . $types[$info[2]];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Impossible d’enregistrer la photo.');
        return $name;
    }

    public function deleteImage(?string $file): void {
        if ($file && preg_match('/^p_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) @unlink(dirname(__DIR__) . '/uploads/products/' . $file);
    }

    /** Qui peut modifier / supprimer ce produit ? Son vendeur ou un administrateur. */
    public function canEdit(array $product, array $me): bool {
        return ($me['role'] ?? '') === 'Administrateur' || (int) $product['seller_id'] === (int) $me['id'];
    }
}
