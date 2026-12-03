<?php
namespace App\Controllers;

use App\Models\PlanTask;
use App\Models\PlantingPlan;
use PDOException;

/**
 * Front Office – Plans de plantation (lecture). Il faut être connecté.
 * Un agriculteur / technicien voit les plans de SES fermes ; un administrateur les voit tous.
 * Route : index.php?page=planting
 */
class PlantingController extends Controller
{
    protected string $area  = 'front';
    protected string $page  = 'planting';
    protected string $title = 'Plans de plantation | AQUINTIQ';

    public function index(): void
    {
        $me = $this->requireAuth();
        $error = false;
        try {
            $plans = PlantingPlan::allWithDetails(($me['role'] ?? '') === 'Administrateur' ? null : (int) $me['id']);
            foreach ($plans as &$p) {
                $tasks = PlanTask::where('plan_id', (int) $p['id']);
                usort($tasks, fn($a, $b) => strcmp((string) $a['due_date'], (string) $b['due_date']));
                $p['tasks'] = $tasks;
            }
            unset($p);
        } catch (PDOException $e) {
            $plans = []; $error = true;
        }
        $this->render('planting', ['plans' => $plans, 'error' => $error]);
    }
}
