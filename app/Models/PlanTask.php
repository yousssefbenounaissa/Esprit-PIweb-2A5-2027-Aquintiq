<?php
namespace App\Models;

/** Tâche d'un plan de plantation (préparer le sol, semer, irriguer…). */
class PlanTask extends Model
{
    protected static string $table = 'plan_task';
    protected static array $fillable = ['plan_id', 'title', 'due_date', 'done'];

    /** Toutes les tâches avec les infos de leur plan (pour l'affichage du Back Office). */
    public static function allWithPlan(): array
    {
        $st = static::db()->query(
            'SELECT t.*, p.season, p.start_date AS plan_start, p.end_date AS plan_end,
                    f.name AS farm_name, c.name AS crop_name
             FROM plan_task t
             JOIN planting_plan p ON p.id = t.plan_id
             JOIN farm f ON f.id = p.farm_id
             JOIN crop c ON c.id = p.crop_id
             ORDER BY t.due_date ASC, t.id ASC'
        );
        return $st->fetchAll();
    }

    /** Règle métier : le titre doit être unique dans un même plan (sans tenir compte des majuscules). */
    public static function titleExists(int $planId, string $title, ?int $ignoreId = null): bool
    {
        $st = static::db()->prepare('SELECT COUNT(*) FROM plan_task WHERE plan_id = ? AND LOWER(title) = LOWER(?) AND id <> ?');
        $st->execute([$planId, $title, $ignoreId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }
}
