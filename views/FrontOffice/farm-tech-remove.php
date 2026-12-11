<?php
// L'agriculteur retire un technicien de SA ferme (le compte n'est pas supprimé).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

$me = requireAuth();
$farmId = (int) ($_POST['farm_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    try {
        $farmC = new FarmController();
        $farm = $farmC->getFarmById($farmId);
        if ($farm && $farmC->canManage($farm, $me)) { $farmC->unlinkTechnician($farmId, (int) ($_POST['user_id'] ?? 0)); flash('ok', 'Technicien retiré de la ferme.'); }
    } catch (PDOException $e) { flash('err', 'Opération impossible.'); }
}
redirect('farm', ['id' => $farmId]);
