<?php
require_once __DIR__ . '/../../includes/init.php';
$title = '403 | AQUINTIQ'; $currentPage = '403';
http_response_code(403);
require __DIR__ . '/includes/top.php';
?>
<div class="container py-5 text-center"><h1>403</h1><p>Accès refusé : vous n’avez pas le droit d’ouvrir cette page.</p><a href="<?= url('home') ?>">Retour à l'accueil</a></div>
<?php require __DIR__ . '/includes/bottom.php'; ?>
