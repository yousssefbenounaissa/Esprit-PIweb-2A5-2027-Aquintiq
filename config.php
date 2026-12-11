<?php
// Connexion à la base de données : même principe que l'exemple du prof (classe config + getConnexion()).
// À adapter si besoin. Valeurs par défaut de XAMPP : hôte localhost, base aquintiq, utilisateur root, mot de passe vide.
const APP_NAME = 'AQUINTIQ';
// E-mails (mot de passe oublié) : adresse d'expéditeur du site.
const MAIL_FROM = 'no-reply@aquintiq.tn';
// Envoi réel avec Gmail et adresse du site : mettez ces lignes dans un fichier config.local.php (copie de config.local.php.example).
// Ce fichier est ignoré par Git (.gitignore) : votre mot de passe ne part jamais sur GitHub.

class config {
    private static $pdo = null;

    public static function getConnexion() {
        if (self::$pdo === null) {
            $host = 'localhost';
            $dbname = 'aquintiq';
            $username = 'root';
            $password = '';

            // Une erreur de connexion (PDOException) remonte à la page, qui affiche un message clair.
            self::$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
        return self::$pdo;
    }
}

// Configuration propre à cette machine (e-mails, adresse du site) : non versionnée.
if (is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
