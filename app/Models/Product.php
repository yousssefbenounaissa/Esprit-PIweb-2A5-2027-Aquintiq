<?php
/** Entité « Product » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/ProductController.php. */
require_once __DIR__ . '/Model.php';
class Product extends Model {
    private int $id = 0;
    private int $sellerId;
    private string $name;
    private float $priceDt;
    private int $stock;
    private string $status;

    public function __construct(int $sellerId, string $name, float $priceDt, int $stock, string $status) {
        $this->sellerId = $sellerId;
        $this->name = $name;
        $this->priceDt = $priceDt;
        $this->stock = $stock;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getSellerId(): int { return $this->sellerId; }
    public function getName(): string { return $this->name; }
    public function getPriceDt(): float { return $this->priceDt; }
    public function getStock(): int { return $this->stock; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setSellerId(int $sellerId): void { $this->sellerId = $sellerId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setPriceDt(float $priceDt): void { $this->priceDt = $priceDt; }
    public function setStock(int $stock): void { $this->stock = $stock; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['seller_id'] ?? 0), (string) ($row['name'] ?? ''), (float) ($row['price_dt'] ?? 0), (int) ($row['stock'] ?? 0), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
