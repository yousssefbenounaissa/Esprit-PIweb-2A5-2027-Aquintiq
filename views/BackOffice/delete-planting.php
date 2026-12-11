<?php
// Suppression (POST + CSRF) d'un plan (ses tâches partent avec lui) ou d'une tâche.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlanTaskController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else {
        $type = (string) ($_POST['type'] ?? ''); $id = (int) ($_POST['id'] ?? 0);
        try {
            if ($type === 'plan') {
                $c = new PlantingPlanController();
                if (!$c->getPlantingPlanById($id)) flash('err', 'Plan introuvable.');
                else { (new PlanTaskController())->deleteTasksOfPlan($id); $c->deletePlantingPlan($id); flash('ok', 'Plan supprimé (ses tâches aussi).'); }
            } elseif ($type === 'task') {
                $c = new PlanTaskController();
                if (!$c->getPlanTaskById($id)) flash('err', 'Tâche introuvable.');
                else { $c->deletePlanTask($id); flash('ok', 'Tâche supprimée.'); }
            } else flash('err', 'Élément inconnu.');
        } catch (PDOException $e) { flash('err', 'Suppression impossible (base de données).'); }
    }
}
redirect('admin-planting');
