<?php
namespace App\Models;

/** Entité « Cours » (module Formations). Une ligne = une formation animée par un formateur (Technicien ou Administrateur). */
class Course extends Model
{
    protected static string $table = 'course';
    protected static array $fillable = ['trainer_id', 'title', 'description', 'level', 'duration_h', 'capacity', 'status', 'article', 'video_url'];

    public const LEVELS   = ['Débutant', 'Intermédiaire', 'Avancé'];
    public const STATUSES = ['Publié', 'Brouillon'];
    /** Rôles autorisés à être formateur. */
    public const TRAINER_ROLES = ['Technicien', 'Administrateur'];

    private const SEATS = "(SELECT COUNT(*) FROM enrollment e WHERE e.course_id = c.id AND e.status <> 'Annulé')";

    private ?int $id = null;
    private int $trainerId = 0;
    private string $title = '';
    private ?string $description = null;
    private string $level = 'Débutant';
    private int $durationH = 1;
    private int $capacity = 30;
    private string $status = 'Publié';
    private ?string $article = null;
    private ?string $videoUrl = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getTrainerId(): int { return $this->trainerId; }
    public function setTrainerId(int $trainerId): void { $this->trainerId = $trainerId; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = trim($title); }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void
    {
        $description = $description === null ? null : trim($description);
        $this->description = ($description === null || $description === '') ? null : $description;
    }

    public function getLevel(): string { return $this->level; }
    public function setLevel(string $level): void
    {
        if (!in_array($level, self::LEVELS, true)) {
            throw new \InvalidArgumentException('Niveau invalide.');
        }
        $this->level = $level;
    }

    public function getDurationH(): int { return $this->durationH; }
    public function setDurationH(int $hours): void { $this->durationH = $hours; }

    public function getCapacity(): int { return $this->capacity; }
    public function setCapacity(int $capacity): void { $this->capacity = $capacity; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }
        $this->status = $status;
    }

    public function getArticle(): ?string { return $this->article; }
    public function setArticle(?string $article): void
    {
        $article = $article === null ? null : trim($article);
        $this->article = $article === '' ? null : $article;
    }

    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function setVideoUrl(?string $url): void
    {
        $url = $url === null ? null : trim($url);
        $this->videoUrl = $url === '' ? null : $url;
    }

    /** Ligne prête pour INSERT / UPDATE : toutes les colonnes sont lues via les getters. */
    public function toRow(): array
    {
        return [
            'trainer_id'  => $this->getTrainerId(),
            'title'       => $this->getTitle(),
            'description' => $this->getDescription(),
            'level'       => $this->getLevel(),
            'duration_h'  => $this->getDurationH(),
            'capacity'    => $this->getCapacity(),
            'status'      => $this->getStatus(),
            'article'     => $this->getArticle(),
            'video_url'   => $this->getVideoUrl(),
        ];
    }

    /** Tous les cours avec nom du formateur et places prises (Back Office). */
    public static function listWithTrainer(): array
    {
        return static::db()->query('SELECT c.*, u.name AS trainer_name, ' . self::SEATS . ' AS seats_taken
            FROM course c JOIN user u ON u.id = c.trainer_id ORDER BY c.id DESC')->fetchAll();
    }

    /** Cours publiés avec formateur et places prises (Front Office, catalogue sans filtre). */
    public static function publishedWithSeats(): array
    {
        return static::db()->query("SELECT c.*, u.name AS trainer_name, " . self::SEATS . " AS seats_taken
            FROM course c JOIN user u ON u.id = c.trainer_id WHERE c.status = 'Publié' ORDER BY c.title")->fetchAll();
    }

    /**
     * SELECT du métier avancé « recherche active ».
     * Front ($publishedOnly) : cours publiés seulement. Back : tous, ou le statut demandé.
     * Mot-clé sur le titre et la description, niveau, durée max, places encore libres.
     */
    public static function search(TrainingSearch $search, bool $publishedOnly = true): array
    {
        $where = [];
        $params = [];

        if ($publishedOnly) {
            $where[] = "c.status = 'Publié'";
        } elseif ($search->getStatusFilter() !== '') {
            $where[] = 'c.status = ?';
            $params[] = $search->getStatusFilter();
        }

        $keyword = $search->getKeyword();
        if ($keyword !== '') {
            $where[] = "(c.title LIKE ? ESCAPE '\\\\' OR IFNULL(c.description, '') LIKE ? ESCAPE '\\\\')";
            $like = '%' . self::escapeLike($keyword) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($search->getLevel() !== '') {
            $where[] = 'c.level = ?';
            $params[] = $search->getLevel();
        }
        if ($search->getMaxDuration() !== null) {
            $where[] = 'c.duration_h <= ?';
            $params[] = $search->getMaxDuration();
        }
        if ($search->isOnlyOpen()) {
            $where[] = self::SEATS . ' < c.capacity';
        }

        $sql = 'SELECT c.*, u.name AS trainer_name, ' . self::SEATS . ' AS seats_taken,
            (SELECT COUNT(*) FROM enrollment te WHERE te.course_id = c.id AND te.status <> \'Annulé\') AS enrollment_count,
            IFNULL(rv.average_rating, 0) AS average_rating, IFNULL(rv.review_count, 0) AS review_count
            FROM course c JOIN user u ON u.id = c.trainer_id
            LEFT JOIN (SELECT course_id, AVG(rating) AS average_rating, COUNT(*) AS review_count
                       FROM course_review GROUP BY course_id) rv ON rv.course_id = c.id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= $publishedOnly
            ? ' ORDER BY enrollment_count DESC, average_rating DESC, review_count DESC, c.title'
            : ' ORDER BY c.id DESC';

        $st = static::db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Full details and ratings for catalogue results and a user's enrolled courses. */
    public static function detailsFor(array $courseIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $courseIds), fn($id) => $id > 0)));
        if (!$ids) return [];
        $sql = 'SELECT c.*, u.name AS trainer_name, ' . self::SEATS . ' AS seats_taken,
            (SELECT COUNT(*) FROM enrollment te WHERE te.course_id = c.id AND te.status <> \'Annulé\') AS enrollment_count,
            IFNULL(rv.average_rating, 0) AS average_rating, IFNULL(rv.review_count, 0) AS review_count
            FROM course c JOIN user u ON u.id = c.trainer_id
            LEFT JOIN (SELECT course_id, AVG(rating) AS average_rating, COUNT(*) AS review_count
                       FROM course_review GROUP BY course_id) rv ON rv.course_id = c.id
            WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $st = static::db()->prepare($sql);
        $st->execute($ids);
        return array_column($st->fetchAll(), null, 'id');
    }

    /** Courses assigned to a trainer, including drafts they author. */
    public static function idsForTrainer(int $trainerId): array
    {
        $st = static::db()->prepare('SELECT id FROM course WHERE trainer_id = ?');
        $st->execute([$trainerId]);
        return array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Liens de ressources pour plusieurs formations (une seule SELECT). */
    public static function linksForCourses(array $courseIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $courseIds), fn($id) => $id > 0)));
        if (!$ids) return [];
        $st = static::db()->prepare('SELECT course_id, url FROM course_link WHERE course_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY course_id, id');
        $st->execute($ids);
        $links = [];
        foreach ($st->fetchAll() as $row) $links[(int) $row['course_id']][] = $row['url'];
        return $links;
    }

    /** Remplace les liens d'une formation après validation. */
    public static function replaceLinks(int $courseId, array $urls): void
    {
        $db = static::db();
        $db->prepare('DELETE FROM course_link WHERE course_id = ?')->execute([$courseId]);
        $st = $db->prepare('INSERT INTO course_link (course_id, url) VALUES (?, ?)');
        foreach ($urls as $url) $st->execute([$courseId, $url]);
    }

    /** Validation URLs web pour les ressources du cours. */
    public static function validWebUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) && (string) parse_url($url, PHP_URL_HOST) !== '';
    }

    /** Convertit les URLs vidéo YouTube en URL d'intégration ; conserve les vidéos mp4 web. */
    public static function videoSource(?string $url): ?string
    {
        if (!$url) return null;
        if (preg_match('~^uploads/training/[a-f0-9]{32}\.(?:mp4|webm)$~i', $url)) {
            return rtrim((string) BASE_URL, '/') . '/' . ltrim($url, '/');
        }
        if (!self::validWebUrl($url)) return null;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        $id = null;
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

    /** Places occupées = inscriptions non annulées (on peut exclure une inscription, ex. celle qu'on modifie). */
    public static function seatsTaken(int $courseId, ?int $excludeEnrollmentId = null): int
    {
        $st = static::db()->prepare("SELECT COUNT(*) FROM enrollment WHERE course_id = ? AND status <> 'Annulé' AND id <> ?");
        $st->execute([$courseId, $excludeEnrollmentId ?? 0]);
        return (int) $st->fetchColumn();
    }

    /** Inscriptions encore actives (Inscrit / En cours) : elles bloquent la suppression du cours. */
    public static function ongoingEnrollments(int $courseId): int
    {
        $st = static::db()->prepare("SELECT COUNT(*) FROM enrollment WHERE course_id = ? AND status IN ('Inscrit','En cours')");
        $st->execute([$courseId]);
        return (int) $st->fetchColumn();
    }

    /** Un autre cours porte-t-il déjà ce titre ? (insensible à la casse) */
    public static function titleExists(string $title, ?int $exceptId = null): bool
    {
        $st = static::db()->prepare('SELECT COUNT(*) FROM course WHERE LOWER(title) = LOWER(?) AND id <> ?');
        $st->execute([$title, $exceptId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    /** Échappe % et _ pour un LIKE (le caractère d'échappement est \). */
    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
