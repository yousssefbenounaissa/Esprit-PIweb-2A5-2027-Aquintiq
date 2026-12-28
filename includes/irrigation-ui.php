<?php
/** Aides d'affichage du module Irrigation (Front Office) : accès, choix de la ferme, onglets, jauges. */
require_once __DIR__ . '/irrigation.php';
require_once __DIR__ . '/../controllers/IrrigationZoneController.php';
require_once __DIR__ . '/../controllers/IrrigationScheduleController.php';
require_once __DIR__ . '/../controllers/IrrigationOperationController.php';

/** Seuls l'agriculteur, le technicien et l'administrateur pilotent l'irrigation. Renvoie l'utilisateur connecté. */
function irrAccess(): array {
    $me = requireAuth();
    if (!in_array($me['role'] ?? '', ['Agriculteur', 'Technicien', 'Administrateur'], true)) forbidden();
    return $me;
}

/** Ferme sélectionnée (?farm=ID, sinon la première) parmi celles que l'utilisateur peut piloter. Renvoie [fermes, ferme|null]. */
function irrFarmContext(array $me, ?int $wanted = null): array {
    $farms = (new IrrigationZoneController())->farmsFor($me);
    $wanted ??= isset($_GET['farm']) ? (int) $_GET['farm'] : 0;
    $sel = null;
    foreach ($farms as $f) if ((int) $f['id'] === $wanted) $sel = $f;
    return [$farms, $sel ?? ($farms[0] ?? null)];
}

/** Onglets du module. $farmId est conservé dans les liens. */
function irrTabs(string $active, ?int $farmId): string {
    $tabs = ['irrigation' => 'Tableau de bord', 'irrigation-zones' => 'Zones', 'irrigation-planning' => 'Planning', 'irrigation-water' => 'Eau', 'irrigation-history' => 'Historique'];
    $h = '<nav class="ir-tabs" aria-label="Sections de l’irrigation">';
    foreach ($tabs as $k => $label) $h .= '<a class="' . ($k === $active ? 'on' : '') . '" href="' . e(url($k, $farmId ? ['farm' => $farmId] : [])) . '"' . ($k === $active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    return $h . '</nav>';
}

/** Sélecteur de ferme (affiché seulement s'il y en a plusieurs). */
function irrFarmPicker(string $page, array $farms, ?array $farm): string {
    if (count($farms) < 2) return '';
    $h = '<form class="ir-farmpick" method="get" action="' . e(url($page)) . '"><label>Ferme <select name="farm" onchange="this.form.submit()">';
    foreach ($farms as $f) $h .= '<option value="' . (int) $f['id'] . '"' . ($farm && (int) $farm['id'] === (int) $f['id'] ? ' selected' : '') . '>' . e($f['name']) . '</option>';
    return $h . '</select></label><noscript><button class="btn-sec" type="submit">Afficher</button></noscript></form>';
}

/** Barre de niveau avec repères min / cible / max (zone) ou simple jauge. */
function irrBar(int $value, array $marks = [], string $tone = 'ok'): string {
    $h = '<div class="ir-bar ' . e($tone) . '" role="img" aria-label="' . $value . ' %"><span style="width:' . max(0, min(100, $value)) . '%"></span>';
    foreach ($marks as $m) $h .= '<i style="left:' . max(0, min(100, (int) $m)) . '%"></i>';
    return $h . '</div>';
}

/** Ferme autorisée pour une action POST : renvoie la zone si l'utilisateur peut la piloter, sinon null. */
function irrZoneFor(int $zoneId, array $me): ?array {
    $zc = new IrrigationZoneController();
    $z = $zoneId > 0 ? $zc->getZoneById($zoneId) : null;
    return $z && $zc->canUse($z, $me) ? $z : null;
}
