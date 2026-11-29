<?php
namespace App\Models;

/** Private question conversation between an enrolled learner and course trainer/admin. */
class CourseChatMessage extends Model
{
    protected static string $table = 'course_chat_message';
    protected static array $fillable = ['course_id', 'farmer_id', 'sender_id', 'body'];

    private ?int $id = null;
    private int $courseId = 0;
    private int $farmerId = 0;
    private int $senderId = 0;
    private string $body = '';
    private ?string $sentAt = null;
    private ?string $readAt = null;

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getCourseId(): int { return $this->courseId; }
    public function setCourseId(int $id): void { $this->courseId = $id; }
    public function getFarmerId(): int { return $this->farmerId; }
    public function setFarmerId(int $id): void { $this->farmerId = $id; }
    public function getSenderId(): int { return $this->senderId; }
    public function setSenderId(int $id): void { $this->senderId = $id; }
    public function getBody(): string { return $this->body; }
    public function setBody(string $body): void { $this->body = trim($body); }
    public function getSentAt(): ?string { return $this->sentAt; }
    public function setSentAt(?string $sentAt): void { $this->sentAt = $sentAt; }
    public function getReadAt(): ?string { return $this->readAt; }
    public function setReadAt(?string $readAt): void { $this->readAt = $readAt; }

    public function toRow(): array
    {
        return [
            'course_id' => $this->getCourseId(),
            'farmer_id' => $this->getFarmerId(),
            'sender_id' => $this->getSenderId(),
            'body' => $this->getBody(),
        ];
    }

    /** Messages in one learner's private course thread. */
    public static function messages(int $courseId, int $farmerId): array
    {
        $st = static::db()->prepare('SELECT m.*, u.name AS sender_name
            FROM course_chat_message m JOIN user u ON u.id = m.sender_id
            WHERE m.course_id = ? AND m.farmer_id = ? ORDER BY m.id');
        $st->execute([$courseId, $farmerId]);
        return $st->fetchAll();
    }

    /** Thread list for a trainer or an administrator, newest activity first. */
    public static function inbox(?int $trainerId = null): array
    {
        $sql = 'SELECT t.course_id, t.farmer_id, t.last_id, t.unread_count, c.title AS course_title,
                       f.name AS farmer_name, last_message.body AS last_body, last_message.sent_at AS last_sent_at
                FROM (SELECT m.course_id, m.farmer_id, MAX(m.id) AS last_id,
                             SUM(CASE WHEN m.sender_id = m.farmer_id AND m.read_at IS NULL THEN 1 ELSE 0 END) AS unread_count
                      FROM course_chat_message m GROUP BY m.course_id, m.farmer_id) t
                JOIN course c ON c.id = t.course_id
                JOIN user f ON f.id = t.farmer_id
                JOIN course_chat_message last_message ON last_message.id = t.last_id';
        $params = [];
        if ($trainerId !== null) {
            $sql .= ' WHERE c.trainer_id = ?';
            $params[] = $trainerId;
        }
        $sql .= ' ORDER BY t.last_id DESC';
        $st = static::db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function hasThread(int $courseId, int $farmerId): bool
    {
        $st = static::db()->prepare('SELECT COUNT(*) FROM course_chat_message WHERE course_id = ? AND farmer_id = ?');
        $st->execute([$courseId, $farmerId]);
        return (int) $st->fetchColumn() > 0;
    }

    public static function markReadByFarmer(int $courseId, int $farmerId): void
    {
        $st = static::db()->prepare('UPDATE course_chat_message SET read_at = CURRENT_TIMESTAMP
            WHERE course_id = ? AND farmer_id = ? AND sender_id <> farmer_id AND read_at IS NULL');
        $st->execute([$courseId, $farmerId]);
    }

    public static function markReadByInstructor(int $courseId, int $farmerId): void
    {
        $st = static::db()->prepare('UPDATE course_chat_message SET read_at = CURRENT_TIMESTAMP
            WHERE course_id = ? AND farmer_id = ? AND sender_id = farmer_id AND read_at IS NULL');
        $st->execute([$courseId, $farmerId]);
    }
}
