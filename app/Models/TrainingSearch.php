<?php
namespace App\Models;

/**
 * Métier avancé : recherche active de formations.
 * Une ligne = une recherche enregistrée par un utilisateur (critères réutilisables).
 * Les requêtes INSERT / UPDATE / SELECT / DELETE lisent et écrivent via les getters et setters.
 */
class TrainingSearch extends Model
{
    protected static string $table = 'training_search';
    protected static array $fillable = ['user_id', 'label', 'keyword', 'level', 'max_duration_h', 'only_open'];

    public const MAX_PER_USER = 12;

    private ?int $id = null;
    private int $userId = 0;
    private string $label = '';
    private string $keyword = '';
    private string $level = '';
    /** Filtre Back Office uniquement (Publié / Brouillon). Vide = tous les statuts. */
    private string $statusFilter = '';
    private ?int $maxDuration = null;
    private bool $onlyOpen = false;
    private ?string $createdAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getLabel(): string { return $this->label; }
    public function setLabel(string $label): void { $this->label = trim($label); }

    public function getKeyword(): string { return $this->keyword; }
    public function setKeyword(string $keyword): void { $this->keyword = trim($keyword); }

    public function getLevel(): string { return $this->level; }
    public function setLevel(string $level): void
    {
        $this->level = in_array($level, Course::LEVELS, true) ? $level : '';
    }

    public function getStatusFilter(): string { return $this->statusFilter; }
    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, Course::STATUSES, true) ? $status : '';
    }

    public function getMaxDuration(): ?int { return $this->maxDuration; }
    public function setMaxDuration(?int $hours): void
    {
        $this->maxDuration = ($hours !== null && $hours >= 1 && $hours <= 200) ? $hours : null;
    }

    public function isOnlyOpen(): bool { return $this->onlyOpen; }
    public function setOnlyOpen(bool $onlyOpen): void { $this->onlyOpen = $onlyOpen; }

    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function setCreatedAt(?string $createdAt): void { $this->createdAt = $createdAt; }

    /** Au moins un critère de recherche (hors nom et hors filtre de statut admin). */
    public function hasCriteria(): bool
    {
        return $this->getKeyword() !== '' || $this->getLevel() !== '' || $this->getMaxDuration() !== null || $this->isOnlyOpen();
    }

    /** Critères issus de l'URL (GET) : q, level, max_h, open. */
    public function applyQuery(array $query): void
    {
        $this->setKeyword((string) ($query['q'] ?? ''));
        $this->setLevel((string) ($query['level'] ?? ''));
        $raw = trim((string) ($query['max_h'] ?? ''));
        $this->setMaxDuration($raw !== '' && preg_match('/^\d{1,5}$/', $raw) ? (int) $raw : null);
        $this->setOnlyOpen(($query['open'] ?? '') === '1');
        $this->setStatusFilter((string) ($query['status'] ?? ''));
    }

    /** Chaîne de requête pour relancer cette recherche (SELECT). */
    public function queryString(): string
    {
        $params = array_filter([
            'q' => $this->getKeyword(),
            'level' => $this->getLevel(),
            'max_h' => $this->getMaxDuration(),
            'open' => $this->isOnlyOpen() ? '1' : null,
        ], fn($v) => $v !== null && $v !== '');
        return http_build_query($params);
    }

    /** Valeurs de formulaire (lues via les getters). */
    public function toForm(): array
    {
        return [
            'id' => $this->getId(),
            'label' => $this->getLabel(),
            'keyword' => $this->getKeyword(),
            'level' => $this->getLevel(),
            'max_h' => $this->getMaxDuration() ?? '',
            'only_open' => $this->isOnlyOpen() ? '1' : '',
        ];
    }

    public static function fromRow(array $row): self
    {
        $s = new self();
        $s->setId(isset($row['id']) ? (int) $row['id'] : null);
        $s->setUserId((int) ($row['user_id'] ?? 0));
        $s->setLabel((string) ($row['label'] ?? ''));
        $s->setKeyword((string) ($row['keyword'] ?? ''));
        $s->setLevel((string) ($row['level'] ?? ''));
        $max = $row['max_duration_h'] ?? null;
        $s->setMaxDuration($max === null || $max === '' ? null : (int) $max);
        $s->setOnlyOpen(!empty($row['only_open']));
        $s->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        return $s;
    }

    /** SELECT — recherches enregistrées de l'utilisateur. */
    public static function forUser(int $userId): array
    {
        $st = static::db()->prepare('SELECT * FROM training_search WHERE user_id = ? ORDER BY id DESC');
        $st->execute([$userId]);
        return array_map(fn(array $row) => self::fromRow($row), $st->fetchAll());
    }

    public static function countForUser(int $userId): int
    {
        $st = static::db()->prepare('SELECT COUNT(*) FROM training_search WHERE user_id = ?');
        $st->execute([$userId]);
        return (int) $st->fetchColumn();
    }

    /** SELECT — une recherche, seulement si elle appartient à l'utilisateur. */
    public static function findOwned(int $id, int $userId): ?self
    {
        $st = static::db()->prepare('SELECT * FROM training_search WHERE id = ? AND user_id = ?');
        $st->execute([$id, $userId]);
        $row = $st->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** INSERT — les valeurs liées viennent des getters. */
    public function insert(): int
    {
        $st = static::db()->prepare('INSERT INTO training_search (user_id, label, keyword, level, max_duration_h, only_open)
            VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([
            $this->getUserId(),
            $this->getLabel(),
            $this->getKeyword(),
            $this->getLevel() === '' ? null : $this->getLevel(),
            $this->getMaxDuration(),
            $this->isOnlyOpen() ? 1 : 0,
        ]);
        $this->setId((int) static::db()->lastInsertId());
        return (int) $this->getId();
    }

    /** UPDATE — seulement la ligne de cet utilisateur. */
    public function save(): bool
    {
        $st = static::db()->prepare('UPDATE training_search
            SET label = ?, keyword = ?, level = ?, max_duration_h = ?, only_open = ?
            WHERE id = ? AND user_id = ?');
        return $st->execute([
            $this->getLabel(),
            $this->getKeyword(),
            $this->getLevel() === '' ? null : $this->getLevel(),
            $this->getMaxDuration(),
            $this->isOnlyOpen() ? 1 : 0,
            $this->getId(),
            $this->getUserId(),
        ]);
    }

    /** DELETE — seulement la ligne de cet utilisateur. */
    public function remove(): bool
    {
        $st = static::db()->prepare('DELETE FROM training_search WHERE id = ? AND user_id = ?');
        return $st->execute([$this->getId(), $this->getUserId()]);
    }
}
