<?php
require_once __DIR__ . '/Controller.php';

/** Contrôleur de la page d'accueil : fournit les modules présentés sur la page. */
class HomeController extends Controller {
    public function getModules(): array {
        return modules();
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « index » (vue : app/Views/pages/index.php) */
    public function index(): void {
        $title = 'Accueil | AQUINTIQ'; $currentPage = 'home';
        $m = $this->getModules();
        $this->render('index', get_defined_vars(), null, 'front');
    }
}
