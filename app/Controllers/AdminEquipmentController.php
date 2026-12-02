<?php
namespace App\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use PDOException;

/**
 * Back Office – Partage d'équipements (réservé aux Administrateurs).  Route : index.php?page=admin-equipment
 * CRUD complet sur les deux entités : Équipement et Réservation.
 * POST action : eq-create | eq-update | eq-delete | bk-create | bk-update | bk-delete
 * GET : ?edit=ID (équipement), ?editbk=ID (réservation), filtres ?q=&type=&status=&bstatus=
 */
class AdminEquipmentController extends Controller
{
    protected string $area  = 'back';
    protected string $page  = 'admin-equipment';
    protected string $title = 'Admin – Partage d’équipements | AQUINTIQ';

    public function index(): void
    {
        $this->requireRole('Administrateur');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); $this->redirect('admin-equipment'); }
            $this->handle();   // redirige toujours
        }

        $q       = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 60) : '';
        $type    = is_string($_GET['type'] ?? null) && in_array($_GET['type'], Equipment::TYPES, true) ? $_GET['type'] : '';
        $status  = is_string($_GET['status'] ?? null) && in_array($_GET['status'], Equipment::STATUSES, true) ? $_GET['status'] : '';
        $bstatus = is_string($_GET['bstatus'] ?? null) && in_array($_GET['bstatus'], Booking::STATUSES, true) ? $_GET['bstatus'] : '';

        $v = ['users' => [], 'items' => [], 'allItems' => [], 'bookings' => [], 'edit' => null, 'editBk' => null,
              'stats' => null, 'q' => $q, 'type' => $type, 'status' => $status, 'bstatus' => $bstatus];
        try {
            $v['users']    = User::all('name');
            $v['items']    = Equipment::search($q, $type, null, $status);
            $v['allItems'] = Equipment::search();
            $v['bookings'] = Booking::details(['status' => $bstatus]);
            $v['edit']     = isset($_GET['edit'])   ? Equipment::find((int) $_GET['edit'])  : null;
            $v['editBk']   = isset($_GET['editbk']) ? Booking::find((int) $_GET['editbk']) : null;
            $v['stats']    = Equipment::stats() + Booking::stats();
        } catch (PDOException $e) {
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }

        $this->render('equipment', $v + ['flash' => takeFlash(), 'old' => $_SESSION['old'] ?? [], 'errors' => $_SESSION['errors'] ?? [],
                                         'form' => $_SESSION['form'] ?? '']);
        unset($_SESSION['old'], $_SESSION['errors'], $_SESSION['form']);
    }

    private function handle(): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        try {
            match ($action) {
                'eq-create' => $this->saveEquipment(0),
                'eq-update' => $this->saveEquipment($id),
                'eq-delete' => $this->deleteEquipment($id),
                'bk-create' => $this->saveBooking(0),
                'bk-update' => $this->saveBooking($id),
                'bk-delete' => $this->deleteBooking($id),
                default     => flash('err', 'Action inconnue.'),
            };
        } catch (PDOException $e) {
            flash('err', 'Erreur base de données.');
        }
        $this->redirect('admin-equipment');
    }

    /** $form = 'eq' ou 'bk' : indique quel formulaire doit réafficher la saisie. */
    private function fail(string $form, array $old, array $errors, string $back): never
    {
        $_SESSION['old'] = $old; $_SESSION['errors'] = $errors; $_SESSION['form'] = $form;
        flash('err', 'Formulaire invalide : corrigez les champs en rouge.');
        $this->redirect($back);
    }

    private function saveEquipment(int $id): void
    {
        $cur = $id ? Equipment::find($id) : null;
        if ($id && !$cur) { flash('err', 'Équipement introuvable.'); return; }

        $d = Equipment::fromInput($_POST) + ['owner_id' => (int) ($_POST['owner_id'] ?? 0)];
        $e = Equipment::validate($d);
        if (!$d['owner_id'] || !User::find($d['owner_id'])) $e['owner_id'] = 'Choisissez un propriétaire.';
        if (!$e && $cur && $d['status'] === 'Maintenance' && $cur['status'] !== 'Maintenance'
            && Equipment::confirmedUpcoming($id, Booking::today()) > 0) {
            $e['status'] = 'Des réservations confirmées sont prévues : mise en maintenance impossible.';
        }
        if ($e) $this->fail('eq', $d, $e, 'admin-equipment' . ($id ? '&edit=' . $id : ''));

        $d['daily_rate_dt'] = round((float) $d['daily_rate_dt'], 3);
        if ($id) { Equipment::update($id, $d); flash('ok', 'Équipement modifié.'); }
        else     { Equipment::create($d);      flash('ok', 'Équipement ajouté.'); }
    }

    private function deleteEquipment(int $id): void
    {
        if (!Equipment::find($id)) { flash('err', 'Équipement introuvable.'); return; }
        $n = Equipment::activeBookings($id, Booking::today());
        if ($n > 0) { flash('err', "Suppression impossible : $n réservation(s) en attente ou confirmée(s). Annulez-les d’abord."); return; }
        Equipment::delete($id);   // les anciennes réservations (terminées/annulées) sont supprimées en cascade
        flash('ok', 'Équipement supprimé.');
    }

    private function saveBooking(int $id): void
    {
        if ($id && !Booking::find($id)) { flash('err', 'Réservation introuvable.'); return; }
        $d = Booking::fromInput($_POST);
        $e = Booking::validate($d, $id, false);   // l'administrateur peut saisir un historique (dates passées)
        if ($e) $this->fail('bk', $d, $e, 'admin-equipment' . ($id ? '&editbk=' . $id : '') . '#bookings');

        if ($id) { Booking::update($id, $d); $msg = 'Réservation modifiée.'; }
        else     { $id = Booking::create($d); $msg = 'Réservation ajoutée.'; }
        if ($d['status'] === 'Confirmée') {
            $n = Booking::cancelPendingOverlaps($d['equipment_id'], $d['start_date'], $d['end_date'], $id);
            if ($n) $msg .= " $n demande(s) en attente sur les mêmes dates annulée(s).";
        }
        flash('ok', $msg);
    }

    private function deleteBooking(int $id): void
    {
        if (!Booking::find($id)) { flash('err', 'Réservation introuvable.'); return; }
        Booking::delete($id);
        flash('ok', 'Réservation supprimée.');
    }
}
