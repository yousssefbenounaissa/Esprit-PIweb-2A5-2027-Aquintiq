<?php
require_once __DIR__ . '/../../config.php';

/**
 * Classe de base des contrôleurs (comme Controller.php de l'atelier « Template Integration »).
 * - db() : connexion PDO (config::getConnexion()).
 * - render() : met le HTML d'une vue (app/Views/pages/<vue>.php) dans $content puis l'inclut dans le layout commun.
 * Les vues ne contiennent que du HTML : toute la logique est dans les contrôleurs.
 */
abstract class Controller {
    /** Clé de la page courante (sert à la sidebar / navbar pour l'état actif). */
    protected string $page = 'home';
    /** Titre affiché dans <title>. */
    protected string $title = 'AQUINTIQ';

    protected function db(): PDO {
        return config::getConnexion();
    }

    /**
     * @param string      $view        nom du fichier de vue (sans .php) dans Views/pages
     * @param array       $data        variables à extraire dans la vue (et dans le layout)
     * @param string|null $scriptsView nom d'un fichier de scripts spécifique à la page (sans .php), facultatif
     * @param string      $layout      'back' (layout.php), 'front' (layout_front.php) ou 'none' (page autonome)
     */
    protected function render(string $view, array $data = [], ?string $scriptsView = null, string $layout = 'back'): void {
        $content = $this->capture(__DIR__ . '/../Views/pages/' . $view . '.php', $data);
        $extraScripts = $data['extraScripts'] ?? ($scriptsView ? $this->capture(__DIR__ . '/../Views/pages/' . $scriptsView . '.php', $data) : '');
        if ($layout === 'none') { echo $content; return; }
        $title = $data['title'] ?? $this->title;
        $currentPage = $data['currentPage'] ?? $this->page;
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/' . ($layout === 'front' ? 'layout_front.php' : 'layout.php');
    }

    /** Exécute un fichier de vue et retourne son HTML sous forme de chaîne. */
    private function capture(string $__file, array $data): string {
        extract($data, EXTR_SKIP);
        ob_start();
        require $__file;
        return (string) ob_get_clean();
    }
}
