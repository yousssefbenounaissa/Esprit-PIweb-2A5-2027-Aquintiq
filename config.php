<?php
// Connexion à la base de données : même principe que l'exemple du prof (classe config + getConnexion()).
// À adapter si besoin. Valeurs par défaut de XAMPP : hôte localhost, base aquintiq, utilisateur root, mot de passe vide.
const APP_NAME = 'AQUINTIQ';
// E-mails (mot de passe oublié) : adresse d'expéditeur et adresse publique du site (utilisée dans le lien envoyé).
// Décommentez et adaptez APP_URL, ex. : const APP_URL = 'http://localhost/Esprit-PIweb-2A5-2027-Aquintiq';
const MAIL_FROM = 'no-reply@aquintiq.tn';
// ENVOI RÉEL des e-mails avec Gmail : décommentez les 5 lignes ci-dessous et remplissez-les.
// Le mot de passe est un « mot de passe d'application » Google (16 lettres), PAS votre mot de passe Gmail
// (compte Google > Sécurité > Validation en 2 étapes activée > Mots de passe des applications).
// const MAIL_SMTP_HOST = 'smtp.gmail.com';
// const MAIL_SMTP_PORT = 587;
// const MAIL_SMTP_SECURE = 'tls';
// const MAIL_SMTP_USER = 'votre.adresse@gmail.com';
// const MAIL_SMTP_PASS = 'xxxx xxxx xxxx xxxx';
// Plus simple et plus sûr : mettez ces lignes (et APP_URL) dans un fichier config.local.php (copie de config.local.php.example).
// Il est ignoré par Git (.gitignore), donc votre mot de passe ne part jamais sur GitHub, et chaque machine a sa propre configuration.
// const APP_URL = 'http://localhost/Esprit-PIweb-2A5-2027-Aquintiq';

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
