<?php
/** Entité « Product » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/ProductController.php. */
require_once __DIR__ . '/Model.php';
class Product extends Model {
    // Listes utilisées par les formulaires (catégorie => emoji affiché à la place d'une photo)
    public const CATEGORIES = [
        'Légumes' => '🥬', 'Fruits' => '🍌', 'Huiles' => '🫒', 'Dattes & fruits secs' => '🌴',
        'Céréales' => '🌾', 'Épices & herbes' => '🌿', 'Autres' => '🧺',
    ];
    public const UNITS = ['kg', 'L', 'pièce', 'botte'];
    public const STATUSES = ['Publié', 'Brouillon'];

    private int $id = 0;
    private int $sellerId;
    private string $name;
    private string $category;
    private ?string $description;
    private float $priceDt;
    private string $unit;
    private int $stock;
    private string $status;
    private ?string $image;

    public function __construct(int $sellerId, string $name, string $category, ?string $description, float $priceDt, string $unit, int $stock, string $status, ?string $image = null) {
        $this->sellerId = $sellerId;
        $this->name = $name;
        $this->category = $category;
        $this->description = $description;
        $this->priceDt = $priceDt;
        $this->unit = $unit;
        $this->stock = $stock;
        $this->status = $status;
        $this->image = $image;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getSellerId(): int { return $this->sellerId; }
    public function getName(): string { return $this->name; }
    public function getCategory(): string { return $this->category; }
    public function getDescription(): ?string { return $this->description; }
    public function getPriceDt(): float { return $this->priceDt; }
    public function getUnit(): string { return $this->unit; }
    public function getStock(): int { return $this->stock; }
    public function getStatus(): string { return $this->status; }
    public function getImage(): ?string { return $this->image; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setSellerId(int $sellerId): void { $this->sellerId = $sellerId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setPriceDt(float $priceDt): void { $this->priceDt = $priceDt; }
    public function setUnit(string $unit): void { $this->unit = $unit; }
    public function setStock(int $stock): void { $this->stock = $stock; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setImage(?string $image): void { $this->image = $image; }

    /** Emoji affiché à la place d'une photo : selon le nom (tomate, banane…), sinon selon la catégorie. */
    public static function emoji(string $name, string $category = ''): string {
        $words = [
            'tomate'=>'🍅','banane'=>'🍌','pomme de terre'=>'🥔','patate'=>'🥔','pomme'=>'🍎','orange'=>'🍊','citron'=>'🍋',
            'fraise'=>'🍓','raisin'=>'🍇','pasteque'=>'🍉','melon'=>'🍈','peche'=>'🍑','poire'=>'🍐','carotte'=>'🥕','oignon'=>'🧅',
            'ail'=>'🧄','poivron'=>'🫑','piment'=>'🌶️','harissa'=>'🌶️','concombre'=>'🥒','courgette'=>'🥒','aubergine'=>'🍆',
            'salade'=>'🥬','laitue'=>'🥬','mais'=>'🌽','olive'=>'🫒','huile'=>'🫒','datte'=>'🌴','amande'=>'🌰','ble'=>'🌾',
            'orge'=>'🌾','miel'=>'🍯','menthe'=>'🌿','persil'=>'🌿','coriandre'=>'🌿',
        ];
        $n = ' ' . strtr(mb_strtolower($name), ['é'=>'e','è'=>'e','ê'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','û'=>'u','ù'=>'u','ç'=>'c']) . ' ';
        foreach ($words as $word => $emoji) {
            if (str_contains($n, ' ' . $word)) return $emoji;
        }
        return self::CATEGORIES[$category] ?? '🧺';
    }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['seller_id'] ?? 0), (string) ($row['name'] ?? ''), (string) ($row['category'] ?? 'Autres'), isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null, (float) ($row['price_dt'] ?? 0), (string) ($row['unit'] ?? 'kg'), (int) ($row['stock'] ?? 0), (string) ($row['status'] ?? 'Publié'), isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
