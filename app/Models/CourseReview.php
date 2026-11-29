<?php
namespace App\Models;

/** A user's verified rating of a formation they completed. */
class CourseReview extends Model
{
    protected static string $table = 'course_review';
    protected static array $fillable = ['course_id', 'user_id', 'rating', 'comment'];

    private ?int $id = null;
    private int $courseId = 0;
    private int $userId = 0;
    private int $rating = 5;
    private ?string $comment = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getCourseId(): int { return $this->courseId; }
    public function setCourseId(int $id): void { $this->courseId = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $id): void { $this->userId = $id; }
    public function getRating(): int { return $this->rating; }
    public function setRating(int $rating): void
    {
        if ($rating < 1 || $rating > 5) throw new \InvalidArgumentException('La note doit être comprise entre 1 et 5.');
        $this->rating = $rating;
    }
    public function getComment(): ?string { return $this->comment; }
    public function setComment(?string $comment): void
    {
        $comment = $comment === null ? null : trim($comment);
        $this->comment = $comment === '' ? null : $comment;
    }
    public function toRow(): array
    {
        return ['course_id' => $this->getCourseId(), 'user_id' => $this->getUserId(), 'rating' => $this->getRating(), 'comment' => $this->getComment()];
    }

    public static function forUserCourse(int $userId, int $courseId): ?array
    {
        $st = static::db()->prepare('SELECT * FROM course_review WHERE user_id = ? AND course_id = ?');
        $st->execute([$userId, $courseId]);
        return $st->fetch() ?: null;
    }

    public static function forAdmin(): array
    {
        return static::db()->query('SELECT r.*, u.name AS user_name, u.email AS user_email, c.title AS course_title
            FROM course_review r JOIN user u ON u.id = r.user_id JOIN course c ON c.id = r.course_id
            ORDER BY r.id DESC')->fetchAll();
    }

    public static function forCourses(array $courseIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $courseIds), fn($id) => $id > 0)));
        if (!$ids) return [];
        $st = static::db()->prepare('SELECT r.*, u.name AS user_name FROM course_review r JOIN user u ON u.id = r.user_id
            WHERE r.course_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY r.created_at DESC');
        $st->execute($ids);
        $reviews = [];
        foreach ($st->fetchAll() as $review) $reviews[(int) $review['course_id']][] = $review;
        return $reviews;
    }

    public static function remove(int $id): void
    {
        $st = static::db()->prepare('DELETE FROM course_review WHERE id = ?');
        $st->execute([$id]);
    }
}
