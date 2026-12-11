<?php
// Basculer une tâche « terminée / à faire » (POST + CSRF) : propriétaire ou technicien de la ferme, ou administrateur.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';
require_once __DIR__ . '/../../controllers/PlanTaskController.php';

$me = requireAuth();
$back = ($_POST['from'] ?? '') === 'admin-planting' && ($me['role'] ?? '') === 'Administrateur' ? 'admin-planting' : 'planting';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $tC = new PlanTaskController(); $t = $tC->getPlanTaskById((int) ($_POST['id'] ?? 0));
        $plan = $t ? (new PlantingPlanController())->getPlantingPlanById((int) $t['plan_id']) : null;
        if (!$t || !$plan || !(new PlantingPlanController())->canFollow($plan, $me)) flash('err', 'Tâche introuvable.');
        else { $tC->setDone((int) $t['id'], !$t['done']); flash('ok', $t['done'] ? 'Tâche remise « à faire ».' : 'Tâche terminée.'); }
    } catch (PDOException $e) { flash('err', 'Erreur de base de données.'); }
}
redirect($back);
