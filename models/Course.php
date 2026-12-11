<?php
/** Entité « Course » : un cours (leçon) d'une formation : article, vidéo, durée et ordre. Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class Course extends Model {
    private int $id = 0;
    private int $formationId;
    private string $title;
    private ?string $description;
    private ?string $article;
    private ?string $videoUrl;
    private int $durationH;
    private int $sortOrder;

    public function __construct(int $formationId, string $title, ?string $description, ?string $article, ?string $videoUrl, int $durationH, int $sortOrder) {
        $this->formationId = $formationId;
        $this->title = $title;
        $this->description = $description;
        $this->article = $article;
        $this->videoUrl = $videoUrl;
        $this->durationH = $durationH;
        $this->sortOrder = $sortOrder;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFormationId(): int { return $this->formationId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getArticle(): ?string { return $this->article; }
    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function getDurationH(): int { return $this->durationH; }
    public function getSortOrder(): int { return $this->sortOrder; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFormationId(int $formationId): void { $this->formationId = $formationId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setArticle(?string $article): void { $this->article = $article; }
    public function setVideoUrl(?string $videoUrl): void { $this->videoUrl = $videoUrl; }
    public function setDurationH(int $durationH): void { $this->durationH = $durationH; }
    public function setSortOrder(int $sortOrder): void { $this->sortOrder = $sortOrder; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['formation_id'] ?? 0), (string) ($row['title'] ?? ''), isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null, isset($row['article']) && $row['article'] !== '' ? (string) $row['article'] : null, isset($row['video_url']) && $row['video_url'] !== '' ? (string) $row['video_url'] : null, (int) ($row['duration_h'] ?? 0), (int) ($row['sort_order'] ?? 0));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }

    /** URL web valide (http / https) pour les ressources du cours. */
    public static function validWebUrl(string $url): bool {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) && (string) parse_url($url, PHP_URL_HOST) !== '';
    }

    /** Convertit une URL YouTube en URL d'intégration ; garde les vidéos MP4/WebM (importées ou en ligne). Renvoie null si l'URL n'est pas acceptée. */
    public static function videoSource(?string $url): ?string {
        if (!$url) return null;
        if (preg_match('~^uploads/training/[a-f0-9]{32}\.(?:mp4|webm)$~i', $url)) return rtrim((string) BASE_URL, '/') . '/' . ltrim($url, '/');
        if (!self::validWebUrl($url)) return null;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        $id = null; $query = [];
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) $id = trim($path, '/');
        elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            if (str_starts_with($path, '/embed/')) $id = substr($path, 7);
            elseif (str_starts_with($path, '/shorts/')) $id = substr($path, 8);
            else parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $id ??= $query['v'] ?? null;
        }
        if ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) return 'https://www.youtube.com/embed/' . $id;
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'webm'], true) ? $url : null;
    }
}
