<?php
class Product {
    // Listes utilisées par les formulaires (catégorie => emoji affiché à la place d'une photo)
    public const CATEGORIES = [
        'Légumes' => '🥬', 'Fruits' => '🍌', 'Huiles' => '🫒', 'Dattes & fruits secs' => '🌴',
        'Céréales' => '🌾', 'Épices & herbes' => '🌿', 'Autres' => '🧺',
    ];
    public const UNITS = ['kg', 'L', 'pièce', 'botte'];

    private ?int $id = null;
    private int $sellerId;
    private string $name;
    private string $category;
    private ?string $description;
    private float $price;
    private string $unit;
    private int $stock;
    private string $status;

    public function __construct(int $sellerId, string $name, string $category, ?string $description, float $price, string $unit, int $stock, string $status = 'Publié') {
        $this->sellerId = $sellerId;
        $this->name = $name;
        $this->category = $category;
        $this->description = $description;
        $this->price = $price;
        $this->unit = $unit;
        $this->stock = $stock;
        $this->status = $status;
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getSellerId(): int { return $this->sellerId; }
    public function getName(): string { return $this->name; }
    public function getCategory(): string { return $this->category; }
    public function getDescription(): ?string { return $this->description; }
    public function getPrice(): float { return $this->price; }
    public function getUnit(): string { return $this->unit; }
    public function getStock(): int { return $this->stock; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setSellerId(int $sellerId): void { $this->sellerId = $sellerId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setPrice(float $price): void { $this->price = $price; }
    public function setUnit(string $unit): void { $this->unit = $unit; }
    public function setStock(int $stock): void { $this->stock = $stock; }
    public function setStatus(string $status): void { $this->status = $status; }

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
}
?>
