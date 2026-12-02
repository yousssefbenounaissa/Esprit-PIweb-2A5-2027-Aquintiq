<?php
require_once __DIR__ . '/Controller.php';

/** Contrôleur de la page « À propos » : fournit la liste de l'équipe. */
class AboutController extends Controller {
    public function getTeam(): array {
        return ['Ahmed Hech', 'Ahmed Kbaier', 'Youssef Ben Ounaissa', 'Hedi Aoun', 'Aziz Zayeni', 'Mohamed Taher Aziz Barbar'];
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « about » (vue : app/Views/pages/about.php) */
    public function index(): void {
        $team = (new AboutController())->getTeam();
        $title = 'À propos | AQUINTIQ'; $currentPage = 'about';
        $this->render('about', get_defined_vars(), null, 'front');
    }
}
