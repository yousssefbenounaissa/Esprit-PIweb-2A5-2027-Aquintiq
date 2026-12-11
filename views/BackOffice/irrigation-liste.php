<?php
// Irrigation (Back Office) : module interactif, mêmes vues que le Front (?view=control|planning|zones|water|history|alerts|recommendations|settings).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation.php';

requireRole('Administrateur');
$irrView = is_string($_GET['view'] ?? null) && isset(IRRIGATION_VIEWS[$_GET['view']]) ? $_GET['view'] : 'overview';
$title = 'Admin – Irrigation : ' . IRRIGATION_VIEWS[$irrView] . ' | AQUINTIQ'; $currentPage = 'admin-irrigation';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('drop', 28) ?></span><div><h1>Irrigation</h1><p><?= e(IRRIGATION_VIEWS[$irrView]) ?> · données de simulation</p></div></div>
<div id="irrigation-root" data-view="<?= e($irrView) ?>" data-area="back" data-links="<?= e(json_encode(irrigationLinks('back'), JSON_UNESCAPED_SLASHES)) ?>">
  <p class="note">Chargement du module d’irrigation… (JavaScript requis)</p>
</div>
</section>
<?php
$extraScripts = '<script src="' . asset('irrigation/irrigation-app.js') . '?v=1" defer></script>';
require __DIR__ . '/partials/bottom.php';
