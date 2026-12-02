<?php
namespace App\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use PDOException;

/**
 * Front Office – Partage d'équipements.  Route : index.php?page=equipment
 *
 * Onglets (?tab=) : catalogue (visible par tous) | mine (mes équipements) | bookings (mes réservations) | requests (demandes reçues)
 * POST action : eq-create | eq-update | eq-delete            (CRUD Équipement, propriétaire uniquement)
 *               bk-create | bk-update | bk-cancel | bk-delete (CRUD Réservation, locataire)
 *               bk-confirm | bk-refuse | bk-finish            (décisions du propriétaire)
 * Toujours POST → Redirect → GET, avec jeton CSRF.
 */
class EquipmentController extends Controller
{
    protected string $area  = 'front';
    protected string $page  = 'equipment';
    protected string $title = 'Partage d’équipements | AQUINTIQ';

    private const TABS = ['catalogue', 'mine', 'bookings', 'requests'];

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $me = $this->requireAuth();
            if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); $this->redirect('equipment'); }
            $this->handle((int) $me['id']);   // redirige toujours
        }

        $tab = is_string($_GET['tab'] ?? null) && in_array($_GET['tab'], self::TABS, true) ? $_GET['tab'] : 'catalogue';
        $me  = ($tab !== 'catalogue' || isset($_GET['book'])) ? $this->requireAuth() : ($_SESSION['user'] ?? null);
        $uid = $me ? (int) $me['id'] : 0;
        $q    = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 60) : '';
        $type = is_string($_GET['type'] ?? null) && in_array($_GET['type'], Equipment::TYPES, true) ? $_GET['type'] : '';

        $v = ['tab' => $tab, 'me' => $me, 'q' => $q, 'type' => $type, 'today' => Booking::today(),
              'items' => [], 'bookings' => [], 'edit' => null, 'bookEq' => null, 'editBk' => null];
        try {
            switch ($tab) {
                case 'catalogue':
                    $v['items'] = Equipment::search($q, $type);
                    if (isset($_GET['book'])) {
                        $eq = Equipment::find((int) $_GET['book']);
                        if ($eq && (int) $eq['owner_id'] !== $uid) $v['bookEq'] = $eq;
                    }
                    break;
                case 'mine':
                    $v['items'] = Equipment::search('', '', $uid);
                    if (isset($_GET['edit'])) {
                        $eq = Equipment::find((int) $_GET['edit']);
                        if ($eq && (int) $eq['owner_id'] === $uid) $v['edit'] = $eq;
                    }
                    break;
                case 'bookings':
                    $v['bookings'] = Booking::details(['renter_id' => $uid]);
                    if (isset($_GET['edit'])) {
                        $b = Booking::find((int) $_GET['edit']);
                        if ($b && (int) $b['renter_id'] === $uid && $b['status'] === 'En attente') {
                            $v['editBk'] = $b;
                            $v['bookEq'] = Equipment::find((int) $b['equipment_id']);
                        }
                    }
                    break;
                case 'requests':
                    $v['bookings'] = Booking::details(['owner_id' => $uid]);
                    break;
            }
        } catch (PDOException $e) {
            flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
        }

        $this->render('equipment', $v + ['flash' => takeFlash(), 'old' => $_SESSION['old'] ?? [], 'errors' => $_SESSION['errors'] ?? []]);
        unset($_SESSION['old'], $_SESSION['errors']);
    }

    private function handle(int $uid): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        $back   = 'equipment';
        try {
            $back = match ($action) {
                'eq-create'                           => $this->saveEquipment($uid, 0),
                'eq-update'                           => $this->saveEquipment($uid, $id),
                'eq-delete'                           => $this->deleteEquipment($uid, $id),
                'bk-create'                           => $this->saveBooking($uid, 0),
                'bk-update'                           => $this->saveBooking($uid, $id),
                'bk-cancel', 'bk-delete'              => $this->renterAction($uid, $id, $action),
                'bk-confirm', 'bk-refuse', 'bk-finish' => $this->ownerAction($uid, $id, $action),
                default                               => $this->unknown(),
            };
        } catch (PDOException $e) {
            flash('err', 'Erreur base de données.');
        }
        $this->redirect($back);
    }

    private function unknown(): string { flash('err', 'Action inconnue.'); return 'equipment'; }

    /** Garde la saisie et les erreurs en session puis réaffiche le formulaire. */
    private function fail(array $old, array $errors, string $back): never
    {
        $_SESSION['old'] = $old; $_SESSION['errors'] = $errors;
        flash('err', 'Formulaire invalide : corrigez les champs en rouge.');
        $this->redirect($back);
    }

    /* ------------------------------ Équipements ------------------------------ */

    private function saveEquipment(int $uid, int $id): string
    {
        $cur = null;
        if ($id) {
            $cur = Equipment::find($id);
            if (!$cur || (int) $cur['owner_id'] !== $uid) { flash('err', 'Équipement introuvable.'); return 'equipment&tab=mine'; }
        }
        $d = Equipment::fromInput($_POST);
        $e = Equipment::validate($d);
        // Règle : pas de maintenance si des locations confirmées sont prévues
        if (!$e && $cur && $d['status'] === 'Maintenance' && $cur['status'] !== 'Maintenance'
            && Equipment::confirmedUpcoming($id, Booking::today()) > 0) {
            $e['status'] = 'Des réservations confirmées sont prévues : mise en maintenance impossible.';
        }
        if ($e) $this->fail($d, $e, 'equipment&tab=mine' . ($id ? '&edit=' . $id : ''));

        $d['daily_rate_dt'] = round((float) $d['daily_rate_dt'], 3);
        if ($id) { Equipment::update($id, $d); flash('ok', 'Équipement modifié.'); }
        else     { Equipment::create($d + ['owner_id' => $uid]); flash('ok', 'Équipement ajouté : les autres agriculteurs peuvent maintenant le réserver.'); }
        return 'equipment&tab=mine';
    }

    private function deleteEquipment(int $uid, int $id): string
    {
        $eq = Equipment::find($id);
        if (!$eq || (int) $eq['owner_id'] !== $uid) { flash('err', 'Équipement introuvable.'); return 'equipment&tab=mine'; }
        if (Equipment::activeBookings($id, Booking::today()) > 0) {
            flash('err', 'Suppression impossible : des réservations en cours ou à venir existent. Refusez-les ou attendez leur fin.');
            return 'equipment&tab=mine';
        }
        Equipment::delete($id);
        flash('ok', 'Équipement supprimé.');
        return 'equipment&tab=mine';
    }

    /* ------------------------------ Réservations (locataire) ------------------------------ */

    private function saveBooking(int $uid, int $id): string
    {
        $d = Booking::fromInput($_POST);
        if ($id) {
            $cur = Booking::find($id);
            if (!$cur || (int) $cur['renter_id'] !== $uid || $cur['status'] !== 'En attente') {
                flash('err', 'Seule une demande « En attente » peut être modifiée.');
                return 'equipment&tab=bookings';
            }
            $d['equipment_id'] = (int) $cur['equipment_id'];   // on ne change pas d'équipement
        }
        $d['renter_id'] = $uid;
        $d['status']    = 'En attente';                        // le propriétaire décide ensuite
        $e = Booking::validate($d, $id, true);
        if ($e) $this->fail($d, $e, $id ? 'equipment&tab=bookings&edit=' . $id : 'equipment&book=' . $d['equipment_id']);

        $eq    = Equipment::find($d['equipment_id']);
        $total = Booking::days($d['start_date'], $d['end_date']) * (float) $eq['daily_rate_dt'];
        if ($id) { Booking::update($id, $d); flash('ok', 'Demande modifiée. Total estimé : ' . self::dt($total) . '.'); }
        else     { Booking::create($d);      flash('ok', 'Demande envoyée au propriétaire. Total estimé : ' . self::dt($total) . '.'); }
        return 'equipment&tab=bookings';
    }

    private function renterAction(int $uid, int $id, string $action): string
    {
        $back = 'equipment&tab=bookings';
        $b = Booking::find($id);
        if (!$b || (int) $b['renter_id'] !== $uid) { flash('err', 'Réservation introuvable.'); return $back; }

        if ($action === 'bk-cancel') {
            if ($b['status'] === 'En attente' || ($b['status'] === 'Confirmée' && $b['start_date'] > Booking::today())) {
                Booking::update($id, ['status' => 'Annulée']);
                flash('ok', 'Réservation annulée.');
            } else {
                flash('err', 'Annulation impossible : la location a déjà commencé ou est terminée.');
            }
            return $back;
        }
        // bk-delete : une réservation confirmée doit d'abord être annulée
        if ($b['status'] === 'Confirmée') { flash('err', 'Annulez d’abord cette réservation confirmée.'); return $back; }
        Booking::delete($id);
        flash('ok', 'Réservation supprimée de votre historique.');
        return $back;
    }

    /* ------------------------------ Demandes reçues (propriétaire) ------------------------------ */

    private function ownerAction(int $uid, int $id, string $action): string
    {
        $back  = 'equipment&tab=requests';
        $b     = Booking::findDetails($id);
        $today = Booking::today();
        if (!$b || (int) $b['owner_id'] !== $uid) { flash('err', 'Demande introuvable.'); return $back; }

        switch ($action) {
            case 'bk-confirm':
                $eq = Equipment::find((int) $b['equipment_id']);
                if ($b['status'] !== 'En attente')       { flash('err', 'Seule une demande « En attente » peut être confirmée.'); break; }
                if ($b['start_date'] < $today)          { flash('err', 'La date de début est passée : refusez cette demande.'); break; }
                if ($eq['status'] === 'Maintenance')    { flash('err', 'Votre équipement est en maintenance : repassez-le « Disponible » d’abord.'); break; }
                if (Booking::overlapsConfirmed((int) $b['equipment_id'], $b['start_date'], $b['end_date'], $id)) {
                    flash('err', 'Une autre réservation confirmée occupe déjà ces dates.'); break;
                }
                Booking::update($id, ['status' => 'Confirmée']);
                $n = Booking::cancelPendingOverlaps((int) $b['equipment_id'], $b['start_date'], $b['end_date'], $id);
                flash('ok', 'Réservation confirmée.' . ($n ? " $n autre(s) demande(s) sur les mêmes dates refusée(s) automatiquement." : ''));
                break;
            case 'bk-refuse':
                if ($b['status'] !== 'En attente') { flash('err', 'Seule une demande « En attente » peut être refusée.'); break; }
                Booking::update($id, ['status' => 'Annulée']);
                flash('ok', 'Demande refusée.');
                break;
            case 'bk-finish':
                if ($b['status'] !== 'Confirmée' || $b['start_date'] > $today) {
                    flash('err', 'Seule une location confirmée et commencée peut être terminée.'); break;
                }
                Booking::update($id, ['status' => 'Terminée']);
                flash('ok', 'Location terminée : l’équipement est de retour.');
                break;
        }
        return $back;
    }

    private static function dt(float $v): string { return number_format($v, 3, ',', ' ') . ' DT'; }
}
