<?php
/** Module Irrigation : liste des vues du module JavaScript (assets/irrigation/irrigation-app.js, sources dans irrigation-src/). */
const IRRIGATION_VIEWS = [
    'overview'        => 'Vue d’ensemble',
    'control'         => 'Contrôle de l’irrigation',
    'planning'        => 'Planification',
    'zones'           => 'Champs et zones',
    'water'           => 'Consommation d’eau',
    'history'         => 'Historique',
    'alerts'          => 'Alertes et notifications',
    'recommendations' => 'Recommandations',
    'settings'        => 'Paramètres',
];

/** URL de chaque vue, transmises au module JavaScript (onglets et boutons). $area : 'front' ou 'back'. */
function irrigationLinks(string $area): array {
    $links = [];
    foreach (array_keys(IRRIGATION_VIEWS) as $key) {
        if ($area === 'back') $links[$key] = $key === 'overview' ? url('admin-irrigation') : url('admin-irrigation', ['view' => $key]);
        else                  $links[$key] = $key === 'overview' ? url('irrigation') : url('irrigation-' . $key);
    }
    return $links;
}
