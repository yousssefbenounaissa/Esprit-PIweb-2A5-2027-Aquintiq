<?php
// Démarrage commun à toutes les pages : chemin de base, en-têtes de sécurité, session durcie, fonctions utilitaires.
// Chaque page commence par : require_once __DIR__ . '/../../includes/init.php';
declare(strict_types=1);

// Les erreurs PHP ne sont jamais affichées à l'écran : elles vont dans le journal (XAMPP : apache/logs/error.log).
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Chemin de base détecté automatiquement (/Esprit-PIweb-2A5-2027-Aquintiq sous XAMPP, vide avec php -S) : ne rien modifier
$root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($doc !== '' && stripos($root, $doc) === 0) ? rtrim(substr($root, strlen($doc)), '/') : '');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/helpers.php';

// ---- En-têtes de sécurité HTTP (atelier Sessions et Sécurité) ----
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://api.qrserver.com; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

// ---- Session durcie ----
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/', 'secure' => !empty($_SERVER['HTTPS'])]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Expiration après 30 minutes d'inactivité
const SESSION_TIMEOUT = 1800;
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    destroySession();
    session_start();
    flash('err', 'Session expirée après 30 minutes d’inactivité : reconnectez-vous.');
}
$_SESSION['last_activity'] = time();
