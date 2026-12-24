<?php
// Point d'entrée unique (comme dans l'atelier) : index.php?page=<clé>. Les clés sont définies dans app/routes.php :
// chaque clé pointe vers [Contrôleur, méthode, arguments]. Le contrôleur prépare les données puis affiche une vue (app/Views/pages).
require_once __DIR__ . '/app/init.php';

$routes = require __DIR__ . '/app/routes.php';
$page = (string) ($_GET['page'] ?? 'home');
$route = $routes[$page] ?? ['ErrorController', 'notFound'];
[$class, $method] = $route;
$args = $route[2] ?? [];

try {
    require_once __DIR__ . '/app/Controllers/' . $class . '.php';
    (new $class())->$method(...$args);
} catch (Throwable $e) {
    error_log((string) $e);
    echo '<p style="color:red">Une erreur est survenue. Veuillez réessayer.</p>';
}
