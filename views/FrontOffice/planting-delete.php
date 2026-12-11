<?php
// Supprimer un plan de plantation de SA ferme (POST + CSRF). Ses tâches sont supprimées avec lui.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $pC = new PlantingPlanController(); $plan = $pC->getPlantingPlanById((int) ($_POST['id'] ?? 0));
        if (!$plan || !$pC->canFollow($plan, $me) || !in_array($me['role'] ?? '', ['Agriculteur', 'Technicien', 'Administrateur'], true)) flash('err', 'Plan introuvable.');
        else { (new PlanTaskController())->deleteTasksOfPlan((int) $plan['id']); $pC->deletePlantingPlan((int) $plan['id']); flash('ok', 'Plan supprimé.'); }
    } catch (PDOException $e) { flash('err', 'Suppression impossible.'); }
}
redirect('planting');
