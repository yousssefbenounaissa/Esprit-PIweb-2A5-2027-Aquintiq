<?php
// Approuver ou refuser une demande de partenariat (POST + jeton CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerRequestController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new PartnerRequestController();
            $id = (int) ($_POST['id'] ?? 0);
            if (($_POST['decision'] ?? '') === 'approve') {
                $msg = $c->approve($id);
                flash($msg ? 'err' : 'ok', $msg ?? 'Demande approuvée : le partenaire a été ajouté à l’annuaire.');
            } elseif (($_POST['decision'] ?? '') === 'reject') {
                $msg = $c->reject($id);
                flash($msg ? 'err' : 'ok', $msg ?? 'La demande a été refusée.');
            } else {
                flash('err', 'Action inconnue.');
            }
        } catch (PDOException $e) {
            flash('err', 'Action impossible (base de données).');
        }
    }
}
redirect('admin-partners');
