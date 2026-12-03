<?php
namespace App\Models;

/** Plan de plantation : une culture sur une ferme, pour une saison et une période. */
class PlantingPlan extends Model
{
    protected static string $table = 'planting_plan';
    protected static array $fillable = ['farm_id', 'crop_id', 'season', 'start_date', 'end_date'];

    /**
     * Plans avec nom de ferme, nom de culture et avancement des tâches.
     * $userId = null → tous les plans (admin) ; sinon seulement les fermes dont l'utilisateur est propriétaire ou technicien.
     */
    public static function allWithDetails(?int $userId = null): array
    {
        $sql = 'SELECT p.*, f.name AS farm_name, c.name AS crop_name,
                    (SELECT COUNT(*) FROM plan_task t WHERE t.plan_id = p.id) AS tasks_total,
                    (SELECT COUNT(*) FROM plan_task t WHERE t.plan_id = p.id AND t.done = 1) AS tasks_done
                FROM planting_plan p
                JOIN farm f ON f.id = p.farm_id
                JOIN crop c ON c.id = p.crop_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE f.owner_id = ? OR f.technician_id = ?';
            $params = [$userId, $userId];
        }
        $sql .= ' ORDER BY p.start_date DESC, p.id DESC';
        $st = static::db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Règle métier : existe-t-il déjà un plan (autre que $ignoreId) pour la même ferme et la même culture sur une période qui chevauche ? */
    public static function overlaps(int $farmId, int $cropId, string $start, string $end, ?int $ignoreId = null): bool
    {
        $st = static::db()->prepare(
            'SELECT COUNT(*) FROM planting_plan
             WHERE farm_id = ? AND crop_id = ? AND start_date <= ? AND end_date >= ? AND id <> ?'
        );
        $st->execute([$farmId, $cropId, $end, $start, $ignoreId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }
}
