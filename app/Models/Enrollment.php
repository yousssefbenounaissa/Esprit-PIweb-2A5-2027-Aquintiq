<?php
namespace App\Models;

/** Entité « Inscription » (module Formations) : lie un utilisateur à un cours, avec statut et progression (0-100 %). */
class Enrollment extends Model
{
    protected static string $table = 'enrollment';
    protected static array $fillable = ['course_id', 'user_id', 'status', 'progress', 'enrolled_at'];

    public const STATUSES = ['Inscrit', 'En cours', 'Terminé', 'Annulé'];

    private ?int $id = null;
    private int $courseId = 0;
    private int $userId = 0;
    private string $status = 'Inscrit';
    private int $progress = 0;
    private ?string $enrolledAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getCourseId(): int { return $this->courseId; }
    public function setCourseId(int $courseId): void { $this->courseId = $courseId; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Statut invalide.');
        }
        $this->status = $status;
    }

    public function getProgress(): int { return $this->progress; }
    public function setProgress(int $progress): void { $this->progress = $progress; }

    public function getEnrolledAt(): ?string { return $this->enrolledAt; }
    public function setEnrolledAt(?string $enrolledAt): void { $this->enrolledAt = $enrolledAt; }

    /** Ligne prête pour INSERT / UPDATE : colonnes lues via les getters. */
    public function toRow(): array
    {
        $row = [
            'course_id' => $this->getCourseId(),
            'user_id'   => $this->getUserId(),
            'status'    => $this->getStatus(),
            'progress'  => $this->getProgress(),
        ];
        if ($this->getEnrolledAt() !== null) {
            $row['enrolled_at'] = $this->getEnrolledAt();
        }
        return $row;
    }

    /** Toutes les inscriptions avec titre du cours et identité de l'apprenant (Back Office). */
    public static function listDetailed(): array
    {
        return static::db()->query('SELECT e.*, c.title AS course_title, u.name AS user_name, u.email AS user_email
            FROM enrollment e JOIN course c ON c.id = e.course_id JOIN user u ON u.id = e.user_id ORDER BY e.id DESC')->fetchAll();
    }

    /** Inscriptions d'un utilisateur, indexées par course_id (Front Office). */
    public static function forUser(int $userId): array
    {
        $st = static::db()->prepare('SELECT e.*, c.title AS course_title, c.level AS course_level, c.duration_h AS course_duration
            FROM enrollment e JOIN course c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.enrolled_at DESC');
        $st->execute([$userId]);
        return array_column($st->fetchAll(), null, 'course_id');
    }

    public static function findFor(int $courseId, int $userId): ?array
    {
        $st = static::db()->prepare('SELECT * FROM enrollment WHERE course_id = ? AND user_id = ?');
        $st->execute([$courseId, $userId]);
        return $st->fetch() ?: null;
    }
}
