<?php
require_once __DIR__ . '/../config.php';

/** Classe de base des contrôleurs : fournit la connexion PDO (config::getConnexion()) aux classes filles. */
abstract class Controller {
    protected function db(): PDO {
        return config::getConnexion();
    }
}
