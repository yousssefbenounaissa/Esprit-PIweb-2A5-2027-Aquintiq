<?php
require_once __DIR__ . '/Controller.php';

/** Pages d'erreur : 403 (accès refusé) et 404 (page introuvable). */
class ErrorController extends Controller {

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « 403 » (vue : app/Views/pages/403.php) */
    public function forbidden(): void {
        $title = '403 | AQUINTIQ'; $currentPage = '403';
        http_response_code(403);
        $this->render('403', get_defined_vars(), null, 'front');
    }

    /** Page « 404 » (vue : app/Views/pages/404.php) */
    public function notFound(): void {
        $title = '404 | AQUINTIQ'; $currentPage = '404';
        http_response_code(404);
        $this->render('404', get_defined_vars(), null, 'front');
    }
}
