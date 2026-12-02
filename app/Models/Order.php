<?php
/** Entité « Order » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/OrderController.php. */
require_once __DIR__ . '/Model.php';
class Order extends Model {
    private int $id = 0;
    private int $productId;
    private int $buyerId;
    private int $quantity;
    private string $status;

    public function __construct(int $productId, int $buyerId, int $quantity, string $status) {
        $this->productId = $productId;
        $this->buyerId = $buyerId;
        $this->quantity = $quantity;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getBuyerId(): int { return $this->buyerId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setProductId(int $productId): void { $this->productId = $productId; }
    public function setBuyerId(int $buyerId): void { $this->buyerId = $buyerId; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['product_id'] ?? 0), (int) ($row['buyer_id'] ?? 0), (int) ($row['quantity'] ?? 0), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
