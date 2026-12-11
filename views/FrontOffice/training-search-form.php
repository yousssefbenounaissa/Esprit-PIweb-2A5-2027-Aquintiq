<?php
// Enregistrer la recherche courante (POST + CSRF) : nom unique par utilisateur, 12 recherches maximum.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/TrainingSearchController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $c = new TrainingSearchController();
        [$s, $errors] = $c->fromPost($_POST, (int) $me['id']);
        if ($errors) flash('err', implode(' ', $errors));
        else { $c->addSearch($s); flash('ok', 'Recherche « ' . $s->getLabel() . ' » enregistrée.'); }
    } catch (PDOException $e) { flash('err', 'Enregistrement impossible : erreur de base de données.'); }
}
redirect('training');
