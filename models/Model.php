<?php
/** Classe de base des entités : aucune requête SQL ici (le SQL est dans les contrôleurs). */
abstract class Model {
    /** Retourne l'entité sous forme de tableau associatif, à partir de ses getters. */
    public function toArray(): array {
        $out = [];
        foreach (get_class_methods($this) as $m) {
            if (strncmp($m, 'get', 3) === 0 && strlen($m) > 3) { $out[lcfirst(substr($m, 3))] = $this->$m(); }
        }
        return $out;
    }
}
