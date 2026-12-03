<?php
namespace App\Controllers;

use App\Models\Crop;
use App\Models\Farm;
use App\Models\PlanTask;
use App\Models\PlantingPlan;
use DateTime;
use PDOException;

/**
 * Back Office – Plans de plantation + Tâches (CRUD complet). Réservé aux Administrateurs.
 * Route : index.php?page=admin-planting
 * GET  = liste + formulaires (?edit_plan=ID ou ?edit_task=ID pour modifier)
 * POST = action : plan_create | plan_update | plan_delete | task_create | task_update | task_delete | task_toggle
 */
class AdminPlantingController extends Controller
{
    protected string $area  = 'back';
    protected string $page  = 'admin-planting';
    protected string $title = 'Admin – Plans de plantation | AQUINTIQ';

    public const SEASONS = ['Automne', 'Hiver', 'Printemps', 'Été'];

    public function index(): void
    {
        $this->requireRole('Administrateur');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); $this->redirect('admin-planting'); }
            $this->handle();   // redirige toujours (POST → Redirect → GET)
        }

        try {
            $plans = PlantingPlan::allWithDetails();
            $tasks = PlanTask::allWithPlan();
            $farms = Farm::all('name');
            $crops = Crop::all('name');
            $editPlan = isset($_GET['edit_plan']) ? PlantingPlan::find((int) $_GET['edit_plan']) : null;
            $editTask = isset($_GET['edit_task']) ? PlanTask::find((int) $_GET['edit_task']) : null;
        } catch (PDOException $e) {
            $plans = $tasks = $farms = $crops = []; $editPlan = $editTask = null;
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }

        $old = $_SESSION['pl_old'] ?? [];
        $err = $_SESSION['pl_err'] ?? [];
        unset($_SESSION['pl_old'], $_SESSION['pl_err']);

        $this->render('planting', [
            'plans' => $plans, 'tasks' => $tasks, 'farms' => $farms, 'crops' => $crops, 'seasons' => self::SEASONS,
            'editPlan' => $editPlan, 'editTask' => $editTask,
            'oldPlan'  => ($old['form'] ?? '') === 'plan' ? $old['data'] : [],
            'errPlan'  => ($err['form'] ?? '') === 'plan' ? $err['errors'] : [],
            'oldTask'  => ($old['form'] ?? '') === 'task' ? $old['data'] : [],
            'errTask'  => ($err['form'] ?? '') === 'task' ? $err['errors'] : [],
            'flash'    => takeFlash(),
        ]);
    }

    private function handle(): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        try {
            match ($action) {
                'plan_create' => $this->savePlan(null),
                'plan_update' => $this->savePlan($id),
                'plan_delete' => $this->deletePlan($id),
                'task_create' => $this->saveTask(null),
                'task_update' => $this->saveTask($id),
                'task_delete' => $this->deleteTask($id),
                'task_toggle' => $this->toggleTask($id),
                default       => flash('err', 'Action inconnue.'),
            };
        } catch (PDOException $e) {
            flash('err', ($e->errorInfo[1] ?? 0) === 1452 ? 'Ferme, culture ou plan introuvable.' : 'Erreur base de données.');
        }
        $this->redirect('admin-planting');
    }

    /** Enregistre les erreurs + anciennes valeurs en session puis revient sur le formulaire. */
    private function fail(string $form, array $data, array $errors, string $backTo): never
    {
        $_SESSION['pl_old'] = ['form' => $form, 'data' => $data];
        $_SESSION['pl_err'] = ['form' => $form, 'errors' => $errors];
        flash('err', 'Formulaire invalide : corrigez les champs en rouge.');
        $this->redirect($backTo);
    }

    private function validDate(string $v): ?DateTime
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $d : null;
    }

    /* ------------------------------ PLANS ------------------------------ */

    /** Validation PHP (la même que le JS) + règles métier, puis INSERT / UPDATE. */
    private function savePlan(?int $id): void
    {
        $d = [
            'farm_id'    => (int) ($_POST['farm_id'] ?? 0),
            'crop_id'    => (int) ($_POST['crop_id'] ?? 0),
            'season'     => trim((string) ($_POST['season'] ?? '')),
            'start_date' => trim((string) ($_POST['start_date'] ?? '')),
            'end_date'   => trim((string) ($_POST['end_date'] ?? '')),
        ];
        $e = [];
        if (!Farm::find($d['farm_id']))                   $e['farm_id'] = 'Ferme invalide.';
        if (!Crop::find($d['crop_id']))                   $e['crop_id'] = 'Culture invalide.';
        if (!in_array($d['season'], self::SEASONS, true)) $e['season']  = 'Saison invalide.';
        $start = $this->validDate($d['start_date']);
        $end   = $this->validDate($d['end_date']);
        if (!$start) $e['start_date'] = 'Date de début invalide.';
        if (!$end)   $e['end_date']   = 'Date de fin invalide.';
        if ($start && $end && $end <= $start) $e['end_date'] = 'La date de fin doit être après la date de début.';
        if ($id !== null && !PlantingPlan::find($id))     $e['farm_id'] = 'Plan introuvable.';

        // Règle métier 1 : pas deux plans qui se chevauchent pour la même ferme et la même culture
        if (!$e && PlantingPlan::overlaps($d['farm_id'], $d['crop_id'], $d['start_date'], $d['end_date'], $id)) {
            $e['start_date'] = 'Un plan existe déjà pour cette ferme et cette culture sur cette période.';
        }
        // Règle métier 2 : en modifiant les dates, aucune tâche existante ne doit sortir de la période
        if (!$e && $id !== null) {
            foreach (PlanTask::where('plan_id', $id) as $t) {
                if ($t['due_date'] !== null && ($t['due_date'] < $d['start_date'] || $t['due_date'] > $d['end_date'])) {
                    $e['end_date'] = 'La tâche « ' . $t['title'] . ' » sortirait de ces dates : modifiez-la d’abord.';
                    break;
                }
            }
        }
        if ($e) $this->fail('plan', $d, $e, $id ? 'admin-planting&edit_plan=' . $id : 'admin-planting');

        if ($id === null) { PlantingPlan::create($d); flash('ok', 'Plan de plantation créé.'); }
        else              { PlantingPlan::update($id, $d); flash('ok', 'Plan de plantation modifié.'); }
    }

    private function deletePlan(int $id): void
    {
        if (!PlantingPlan::find($id)) { flash('err', 'Plan introuvable.'); return; }
        PlantingPlan::delete($id);   // les tâches sont supprimées par ON DELETE CASCADE
        flash('ok', 'Plan supprimé (ses tâches aussi).');
    }

    /* ------------------------------ TÂCHES ------------------------------ */

    private function saveTask(?int $id): void
    {
        $d = [
            'plan_id'  => (int) ($_POST['plan_id'] ?? 0),
            'title'    => trim((string) ($_POST['title'] ?? '')),
            'due_date' => trim((string) ($_POST['due_date'] ?? '')),
            'done'     => isset($_POST['done']) ? 1 : 0,
        ];
        $e = [];
        $plan = PlantingPlan::find($d['plan_id']);
        if (!$plan) $e['plan_id'] = 'Plan invalide.';
        if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 120) $e['title'] = 'Titre : 3 à 120 caractères.';
        if (!$this->validDate($d['due_date'])) {
            $e['due_date'] = 'Date d’échéance invalide.';
        } elseif ($plan && ($d['due_date'] < $plan['start_date'] || $d['due_date'] > $plan['end_date'])) {
            // Règle métier 3 : l'échéance doit être dans la période du plan
            $e['due_date'] = 'L’échéance doit être entre le ' . $plan['start_date'] . ' et le ' . $plan['end_date'] . '.';
        }
        if ($id !== null && !PlanTask::find($id)) $e['title'] = 'Tâche introuvable.';
        // Règle métier 4 : titre unique dans un même plan
        if (!isset($e['plan_id']) && !isset($e['title']) && PlanTask::titleExists($d['plan_id'], $d['title'], $id)) {
            $e['title'] = 'Une tâche avec ce titre existe déjà dans ce plan.';
        }
        if ($e) $this->fail('task', $d, $e, $id ? 'admin-planting&edit_task=' . $id : 'admin-planting');

        if ($id === null) { PlanTask::create($d); flash('ok', 'Tâche créée.'); }
        else              { PlanTask::update($id, $d); flash('ok', 'Tâche modifiée.'); }
    }

    private function deleteTask(int $id): void
    {
        if (!PlanTask::find($id)) { flash('err', 'Tâche introuvable.'); return; }
        PlanTask::delete($id);
        flash('ok', 'Tâche supprimée.');
    }

    /** Règle métier 5 : basculer terminée / à faire (l'avancement du plan est recalculé à l'affichage). */
    private function toggleTask(int $id): void
    {
        $t = PlanTask::find($id);
        if (!$t) { flash('err', 'Tâche introuvable.'); return; }
        PlanTask::update($id, ['done' => $t['done'] ? 0 : 1]);
        flash('ok', $t['done'] ? 'Tâche remise « à faire ».' : 'Tâche terminée.');
    }
}
