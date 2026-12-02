<?php
require_once __DIR__ . '/Controller.php';

/** Contrôleur du tableau de bord (Back Office) : fournit les données affichées. */
class DashboardController extends Controller {
    /** Consommation d'eau des 7 derniers jours (données d'exemple en attendant les capteurs). */
    public function getWaterUsage(): array {
        return ['days' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'], 'values' => [320, 280, 350, 300, 260, 310, 290]];
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page « dashboard » (vue : app/Views/pages/dashboard.php) */
    public function index(): void {
        requireRole('Administrateur');
        $title = 'Tableau de bord | AQUINTIQ'; $currentPage = 'admin-dashboard';
        // Graphique « eau utilisée par jour » : le contrôleur calcule la géométrie du SVG, la vue ne fait que l'afficher.
        $water = $this->getWaterUsage(); $days = $water['days']; $vals = $water['values'];
        $W = 600; $H = 190; $pl = 34; $pb = 26; $pt = 12; $max = 400;
        $pts = [];
        foreach ($vals as $i => $v) { $pts[] = [round($pl + ($W - $pl - 10) * $i / 6, 1), round($pt + ($H - $pt - $pb) * (1 - $v / $max), 1)]; }
        $line = implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pts));
        $area = $pl . ',' . ($H - $pb) . ' ' . $line . ' ' . ($W - 10) . ',' . ($H - $pb);
        $this->render('dashboard', get_defined_vars(), null, 'back');
    }
}
