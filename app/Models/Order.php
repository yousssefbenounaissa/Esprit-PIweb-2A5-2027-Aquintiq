<?php
class Order {
    public const STATUSES = ['En attente', 'Confirmée', 'Livrée', 'Annulée'];

    private ?int $id = null;
    private int $productId;
    private int $buyerId;
    private int $quantity;
    private string $status;
    private string $orderDate;

    // La date devient optionnelle et prend la date du jour par défaut
    public function __construct(int $productId, int $buyerId, int $quantity, string $status = 'En attente', ?string $orderDate = null) {
        $this->productId = $productId;
        $this->buyerId = $buyerId;
        $this->quantity = $quantity;
        $this->status = $status;
        $this->orderDate = $orderDate ?? date('Y-m-d H:i:s');
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getProductId(): int { return $this->productId; }
    public function getBuyerId(): int { return $this->buyerId; }
    public function getQuantity(): int { return $this->quantity; }
    public function getStatus(): string { return $this->status; }
    public function getOrderDate(): string { return $this->orderDate; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setProductId(int $productId): void { $this->productId = $productId; }
    public function setBuyerId(int $buyerId): void { $this->buyerId = $buyerId; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setOrderDate(string $orderDate): void { $this->orderDate = $orderDate; }
}
?>
