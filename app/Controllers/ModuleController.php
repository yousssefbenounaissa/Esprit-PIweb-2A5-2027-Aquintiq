<?php
require_once __DIR__ . '/Controller.php';

/** Contrôleur des pages de départ des modules : retrouve un module (libellé, entités, données d'exemple). */
class ModuleController extends Controller {
    public function getModule(string $key): ?array {
        return modules()[$key] ?? null;
    }

    public function getAllModules(): array {
        return modules();
    }

    // ---------- Pages (vues dans app/Views/pages) ----------

    /** Page de départ d'un module (Front Office) : vue app/Views/pages/module.php */
    public function show(string $moduleKey): void {
        $m = $this->getModule($moduleKey);
        if (!$m || empty($m['front'])) { (new ErrorController())->notFound(); return; }
        $title = $m['label'] . ' | AQUINTIQ'; $currentPage = $moduleKey;
        $this->render('module', get_defined_vars(), null, 'front');
    }

    /** Page de départ d'un module (Back Office, administrateurs) : vue app/Views/pages/module-admin.php */
    public function admin(string $moduleKey): void {
        requireRole('Administrateur');
        $m = $this->getModule($moduleKey);
        if (!$m) { (new ErrorController())->notFound(); return; }
        $title = 'Admin – ' . $m['label'] . ' | AQUINTIQ'; $currentPage = 'admin-' . $moduleKey;
        $this->render('module-admin', get_defined_vars(), null, 'back');
    }
}
