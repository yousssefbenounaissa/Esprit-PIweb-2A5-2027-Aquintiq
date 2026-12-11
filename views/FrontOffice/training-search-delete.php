<?php
// Supprimer une de ses recherches enregistrées (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/TrainingSearchController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try { (new TrainingSearchController())->deleteSearch((int) ($_POST['id'] ?? 0), (int) $me['id']); flash('ok', 'Recherche supprimée.'); }
    catch (PDOException $e) { flash('err', 'Suppression impossible : erreur de base de données.'); }
}
redirect('training');
