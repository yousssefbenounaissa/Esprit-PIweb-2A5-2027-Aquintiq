<?php
require_once __DIR__ . '/../../includes/init.php';
// Déconnexion uniquement par POST + jeton CSRF (un simple lien ne suffit pas)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) redirect('home');
destroySession();
redirect('login');
