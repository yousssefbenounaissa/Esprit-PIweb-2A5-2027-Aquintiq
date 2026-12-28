<?php
// Appelé par le minuteur de la page (fetch, POST + CSRF) : termine les arrosages dont le temps est écoulé. Répond en JSON {running: n}.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

header('Content-Type: application/json; charset=utf-8');
$me = irrAccess(); $farm = (int) ($_POST['farm'] ?? 0); $running = -1;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid() && (new IrrigationZoneController())->canUseFarm($farm, $me)) {
    try { $opC = new IrrigationOperationController(); $opC->settle($farm); $running = $opC->runningInFarm($farm) ? 1 : 0; } catch (PDOException $e) { $running = -1; }
}
echo json_encode(['running' => $running]);
