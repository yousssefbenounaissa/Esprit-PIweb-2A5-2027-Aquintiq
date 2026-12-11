<?php
require_once __DIR__ . '/../../includes/init.php';
$title = '404 | AQUINTIQ'; $currentPage = '404';
http_response_code(404);
require __DIR__ . '/includes/top.php';
?>
<div class="container py-5 text-center"><h1>404</h1><p>Page introuvable.</p><a href="<?= url('home') ?>">Retour à l'accueil</a></div>
<?php require __DIR__ . '/includes/bottom.php'; ?>
