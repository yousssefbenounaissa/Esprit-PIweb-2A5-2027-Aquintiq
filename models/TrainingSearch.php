<?php
/** Entité « TrainingSearch » : une recherche de formations enregistrée par un utilisateur (métier avancé : recherche active). Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class TrainingSearch extends Model {
    public const MAX_PER_USER = 12;
    private int $id = 0;
    private int $userId;
    private string $label;
    private string $keyword;
    private string $level;
    private ?int $maxDurationH;
    private bool $onlyOpen;

    public function __construct(int $userId = 0, string $label = '', string $keyword = '', string $level = '', ?int $maxDurationH = null, bool $onlyOpen = false) {
        $this->userId = $userId;
        $this->label = $label;
        $this->keyword = $keyword;
        $this->level = $level;
        $this->maxDurationH = $maxDurationH;
        $this->onlyOpen = $onlyOpen;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getLabel(): string { return $this->label; }
    public function getKeyword(): string { return $this->keyword; }
    public function getLevel(): string { return $this->level; }
    public function getMaxDurationH(): ?int { return $this->maxDurationH; }
    public function getOnlyOpen(): bool { return $this->onlyOpen; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setLabel(string $label): void { $this->label = $label; }
    public function setKeyword(string $keyword): void { $this->keyword = $keyword; }
    public function setLevel(string $level): void { $this->level = $level; }
    public function setMaxDurationH(?int $maxDurationH): void { $this->maxDurationH = $maxDurationH; }
    public function setOnlyOpen(bool $onlyOpen): void { $this->onlyOpen = $onlyOpen; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['user_id'] ?? 0), (string) ($row['label'] ?? ''), (string) ($row['keyword'] ?? ''), (string) ($row['level'] ?? ''), isset($row['max_duration_h']) ? (int) $row['max_duration_h'] : null, !empty($row['only_open']));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }

    /** Filtre Back Office uniquement (Publié / Brouillon), non enregistré. */
    private string $statusFilter = '';
    public function getStatusFilter(): string { return $this->statusFilter; }
    public function setStatusFilter(string $status): void { $this->statusFilter = in_array($status, Formation::STATUSES, true) ? $status : ''; }

    /** Au moins un critère de recherche (hors nom et hors filtre de statut). */
    public function hasCriteria(): bool { return $this->keyword !== '' || $this->level !== '' || $this->maxDurationH !== null || $this->onlyOpen; }

    /** Critères issus de l'URL (GET) : q, level, max_h, open, status. */
    public function applyQuery(array $query): void {
        $this->keyword = mb_substr(trim((string) ($query['q'] ?? '')), 0, 80);
        $level = (string) ($query['level'] ?? '');
        $this->level = in_array($level, Formation::LEVELS, true) ? $level : '';
        $raw = trim((string) ($query['max_h'] ?? ''));
        $this->maxDurationH = ($raw !== '' && preg_match('/^\d{1,5}$/', $raw) && (int) $raw >= 1 && (int) $raw <= 200) ? (int) $raw : null;
        $this->onlyOpen = ($query['open'] ?? '') === '1';
        $this->setStatusFilter((string) ($query['status'] ?? ''));
    }

    /** Chaîne de requête pour relancer cette recherche. */
    public function queryString(): string {
        $p = array_filter(['q' => $this->keyword, 'level' => $this->level, 'max_h' => $this->maxDurationH, 'open' => $this->onlyOpen ? '1' : null], fn($v) => $v !== null && $v !== '');
        return http_build_query($p);
    }

    /** Valeurs de formulaire. */
    public function toForm(): array {
        return ['id' => $this->getId() ?: null, 'label' => $this->label, 'keyword' => $this->keyword, 'level' => $this->level, 'max_h' => $this->maxDurationH ?? '', 'only_open' => $this->onlyOpen ? '1' : ''];
    }
}
