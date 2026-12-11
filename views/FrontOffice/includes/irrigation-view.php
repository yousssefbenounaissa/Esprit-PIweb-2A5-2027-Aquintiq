<?php
/** Page du module Irrigation (Front Office). Variable attendue : $irrView (clé de IRRIGATION_VIEWS). Les données sont simulées (aucun matériel réel). */
require_once __DIR__ . '/../../../includes/init.php';
require_once __DIR__ . '/../../../includes/irrigation.php';

requireAuth();
$viewLabel = IRRIGATION_VIEWS[$irrView];
$title = $viewLabel . ' | Irrigation | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Irrigation intelligente</h1>
  <p class="lead">Pilotez la pompe solaire, planifiez les arrosages et suivez l’eau zone par zone.</p></div></header>
<div id="irrigation-root" data-view="<?= e($irrView) ?>" data-area="front" data-links="<?= e(json_encode(irrigationLinks('front'), JSON_UNESCAPED_SLASHES)) ?>">
  <div class="wrap"><p class="note">Chargement du module d’irrigation… (JavaScript requis)</p></div>
</div>
<?php
$extraScripts = '<script src="' . asset('irrigation/irrigation-app.js') . '?v=1" defer></script>';
require __DIR__ . '/bottom.php';
