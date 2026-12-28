<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/irrigation.php';
require_once __DIR__ . '/IrrigationZoneController.php';
require_once __DIR__ . '/IrrigationScheduleController.php';

/** Opérations d'irrigation (table `irrigation_operation` = historique) et réservoir (table `irrigation_tank`) : démarrer, arrêter, terminer, remplir, statistiques, alertes.
 *  Tout est enregistré en base ; sans capteur réel, le volume = durée x débit de la pompe et l'humidité est estimée (voir IRR_POINTS_PER_L_M2). */
class IrrigationOperationController extends Controller {
    private const CRITICAL_TANK_PCT = 5;

    public function __construct() { irrigationEnsureSchema(); }

    // ---------- Réservoir (un par ferme, créé au premier besoin) ----------

    public function getTank(int $farmId): array {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT * FROM `irrigation_tank` WHERE farm_id = :f");
        $q->execute(['f' => $farmId]);
        $t = $q->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            $db->prepare("INSERT INTO `irrigation_tank` (`farm_id`) VALUES (:f)")->execute(['f' => $farmId]);
            $q->execute(['f' => $farmId]);
            $t = $q->fetch(PDO::FETCH_ASSOC);
        }
        $t['pct'] = $t['capacity_l'] > 0 ? round(100 * $t['level_l'] / $t['capacity_l'], 1) : 0;
        return $t;
    }

    /** Règles T1 capacité 100 à 1 000 000 L, T2 débit 1 à 500 L/min, T3 seuil minimum 1 à 90 %, T4 le niveau actuel ne dépasse pas la capacité. */
    public function validateTank(array $d, array $tank): array {
        $e = [];
        $in = fn(string $v, int $a, int $b) => ctype_digit($v) && (int) $v >= $a && (int) $v <= $b;
        if (!$in($d['capacity_l'], 100, 1000000)) $e['capacity_l'] = 'Capacité : de 100 à 1 000 000 L.';
        if (!$in($d['flow_l_min'], 1, 500)) $e['flow_l_min'] = 'Débit de la pompe : de 1 à 500 L/min.';
        if (!$in($d['min_level_pct'], 1, 90)) $e['min_level_pct'] = 'Seuil minimum : de 1 à 90 %.';
        if (!isset($e['capacity_l']) && (int) $tank['level_l'] > (int) $d['capacity_l']) $e['capacity_l'] = 'La capacité ne peut pas être inférieure au niveau actuel (' . (int) $tank['level_l'] . ' L).';
        return $e;
    }

    public function updateTank(int $farmId, array $d): void {
        config::getConnexion()->prepare("UPDATE `irrigation_tank` SET capacity_l = :c, flow_l_min = :f, min_level_pct = :m WHERE farm_id = :id")
            ->execute(['c' => (int) $d['capacity_l'], 'f' => (int) $d['flow_l_min'], 'm' => (int) $d['min_level_pct'], 'id' => $farmId]);
    }

    /** Remplit le réservoir : $liters = null → plein. Renvoie un message d'erreur ou null. */
    public function refill(int $farmId, ?int $liters): ?string {
        $this->settle($farmId);
        $t = $this->getTank($farmId);
        $new = $liters === null ? (int) $t['capacity_l'] : (int) $t['level_l'] + $liters;
        if ($liters !== null && $liters < 1) return 'Entrez une quantité valide.';
        if ($new > (int) $t['capacity_l']) return 'Dépasse la capacité du réservoir (' . irrLitres($t['capacity_l']) . ').';
        config::getConnexion()->prepare("UPDATE `irrigation_tank` SET level_l = :l WHERE farm_id = :f")->execute(['l' => $new, 'f' => $farmId]);
        return null;
    }

    // ---------- Démarrer / arrêter / terminer ----------

    public function getOperationById(int $id): ?array {
        $q = config::getConnexion()->prepare("SELECT * FROM `irrigation_operation` WHERE id = :id");
        $q->execute(['id' => $id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function runningInFarm(int $farmId): ?array {
        $q = config::getConnexion()->prepare("SELECT * FROM `irrigation_operation` WHERE farm_id = :f AND status = 'En cours' ORDER BY id DESC LIMIT 1");
        $q->execute(['f' => $farmId]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Démarre un arrosage. Renvoie un message d'erreur, ou null si c'est lancé.
     *  O1 durée 1..durée max de la zone, O2 une seule zone à la fois par ferme (une pompe), O3 réservoir pas critique (et au-dessus du minimum si planifié),
     *  O4 assez d'eau dans le réservoir, O5 sol pas déjà au-dessus du maximum. */
    public function start(array $zone, int $plannedMin, string $trigger, ?int $scheduleId, ?int $userId): ?string {
        $this->settle((int) $zone['farm_id']);
        $zone = (new IrrigationZoneController())->getZoneById((int) $zone['id']) ?? $zone;
        if ($plannedMin < 1) return 'La durée doit être d’au moins 1 minute.';
        if ($plannedMin > (int) $zone['max_duration_min']) return 'La durée dépasse le maximum de la zone (' . (int) $zone['max_duration_min'] . ' min).';
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            if ($r = $this->runningInFarm((int) $zone['farm_id'])) { $db->rollBack(); return 'La pompe arrose déjà « ' . $r['zone_name'] . ' » : une seule zone à la fois.'; }
            $t = $this->getTank((int) $zone['farm_id']);
            if ($t['pct'] <= self::CRITICAL_TANK_PCT) { $db->rollBack(); return 'Réservoir presque vide (' . $t['pct'] . ' %) : remplissez-le avant d’arroser.'; }
            if ($trigger === 'Planifié' && $t['pct'] < (int) $t['min_level_pct']) { $db->rollBack(); return 'Niveau du réservoir (' . $t['pct'] . ' %) sous le minimum configuré (' . (int) $t['min_level_pct'] . ' %).'; }
            $need = $plannedMin * (int) $t['flow_l_min'];
            if ((int) $t['level_l'] < $need) { $db->rollBack(); return 'Le réservoir contient ' . irrLitres($t['level_l']) . ' mais cet arrosage demande environ ' . irrLitres($need) . '.'; }
            if ((int) $zone['soil_moisture'] >= (int) $zone['max_moisture']) { $db->rollBack(); return 'Le sol est déjà à ' . (int) $zone['soil_moisture'] . ' % (maximum ' . (int) $zone['max_moisture'] . ' %) : risque d’asphyxie des racines.'; }
            $db->prepare("INSERT INTO `irrigation_operation` (farm_id, zone_id, zone_name, schedule_id, user_id, started_at, planned_min, trigger_type, status, moisture_before)
                          VALUES (:f, :z, :zn, :s, :u, :st, :p, :tr, 'En cours', :mb)")
               ->execute(['f' => $zone['farm_id'], 'z' => $zone['id'], 'zn' => $zone['name'], 's' => $scheduleId, 'u' => $userId, 'st' => irrNow()->format('Y-m-d H:i:s'), 'p' => $plannedMin, 'tr' => $trigger, 'mb' => $zone['soil_moisture']]);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        return null;
    }

    /** Arrête l'arrosage en cours avant la fin prévue. Renvoie un message d'erreur ou null. */
    public function stop(int $opId): ?string {
        $op = $this->getOperationById($opId);
        if (!$op || $op['status'] !== 'En cours') return 'Aucun arrosage en cours.';
        $elapsed = (int) floor((irrNow()->getTimestamp() - (new DateTimeImmutable($op['started_at'], new DateTimeZone('Africa/Tunis')))->getTimestamp()) / 60);
        $this->finish($op, max(0, min($elapsed, (int) $op['planned_min'])), 'Arrêtée', irrNow());
        return null;
    }

    /** Termine les arrosages dont la durée prévue est écoulée (appelé à chaque affichage : il n'y a pas de tâche planifiée sur le serveur). */
    public function settle(?int $farmId = null): void {
        $sql = "SELECT * FROM `irrigation_operation` WHERE status = 'En cours'" . ($farmId !== null ? ' AND farm_id = ?' : '');
        $q = config::getConnexion()->prepare($sql); $q->execute($farmId !== null ? [$farmId] : []);
        $tz = new DateTimeZone('Africa/Tunis'); $now = irrNow();
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $op) {
            $end = (new DateTimeImmutable($op['started_at'], $tz))->modify('+' . (int) $op['planned_min'] . ' minutes');
            if ($end <= $now) $this->finish($op, (int) $op['planned_min'], 'Terminée', $end);
        }
    }

    /** Enregistre la fin : durée, volume (durée x débit, limité à l'eau disponible), niveau du réservoir et humidité estimée de la zone. */
    private function finish(array $op, int $minutes, string $status, DateTimeImmutable $at): void {
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $t = $this->getTank((int) $op['farm_id']);
            $vol = min($minutes * (int) $t['flow_l_min'], (int) $t['level_l']);
            $after = (int) $op['moisture_before'];
            if ($op['zone_id']) {
                $z = (new IrrigationZoneController())->getZoneById((int) $op['zone_id']);
                if ($z) {
                    $after = (int) min(100, max((int) $z['soil_moisture'], (int) $op['moisture_before']) + round($vol / max(1.0, (float) $z['area_m2']) * IRR_POINTS_PER_L_M2));
                    $db->prepare("UPDATE `irrigation_zone` SET soil_moisture = :m WHERE id = :id")->execute(['m' => $after, 'id' => $z['id']]);
                }
            }
            $db->prepare("UPDATE `irrigation_tank` SET level_l = level_l - :v WHERE farm_id = :f")->execute(['v' => $vol, 'f' => $op['farm_id']]);
            $db->prepare("UPDATE `irrigation_operation` SET ended_at = :e, duration_min = :d, volume_l = :v, status = :s, moisture_after = :ma WHERE id = :id AND status = 'En cours'")
               ->execute(['e' => $at->format('Y-m-d H:i:s'), 'd' => $minutes, 'v' => $vol, 's' => $status, 'ma' => $after, 'id' => $op['id']]);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }

    /** Met à jour l'humidité mesurée d'une zone (saisie manuelle, comme une lecture de capteur). Renvoie un message d'erreur ou null. */
    public function updateMoisture(int $zoneId, string $value): ?string {
        if (!ctype_digit($value) || (int) $value > 100) return 'Humidité : un entier de 0 à 100.';
        config::getConnexion()->prepare("UPDATE `irrigation_zone` SET soil_moisture = :m WHERE id = :id")->execute(['m' => (int) $value, 'id' => $zoneId]);
        return null;
    }

    /** Supprime une ligne de l'historique (Back Office) ; impossible tant qu'elle est en cours. */
    public function deleteOperation(int $id): ?string {
        $op = $this->getOperationById($id);
        if (!$op) return 'Opération introuvable.';
        if ($op['status'] === 'En cours') return 'Arrêtez d’abord cet arrosage.';
        config::getConnexion()->prepare("DELETE FROM `irrigation_operation` WHERE id = :id")->execute(['id' => $id]);
        return null;
    }

    // ---------- Historique et statistiques ----------

    /** Historique, du plus récent au plus ancien. Filtres : fermes, zone, statut, nombre de jours. */
    public function getHistory(?array $farmIds = null, ?int $zoneId = null, string $status = '', int $days = 0, int $limit = 200): array {
        if ($farmIds !== null && !$farmIds) return [];
        $sql = "SELECT o.*, f.name AS farm_name FROM `irrigation_operation` o JOIN `farm` f ON f.id = o.farm_id WHERE 1=1"; $p = [];
        if ($farmIds !== null) { $sql .= ' AND o.farm_id IN (' . implode(',', array_fill(0, count($farmIds), '?')) . ')'; array_push($p, ...array_values($farmIds)); }
        if ($zoneId)  { $sql .= ' AND o.zone_id = ?'; $p[] = $zoneId; }
        if (in_array($status, ['En cours', 'Terminée', 'Arrêtée'], true)) { $sql .= ' AND o.status = ?'; $p[] = $status; }
        if ($days > 0) { $sql .= ' AND o.started_at >= ?'; $p[] = irrNow()->modify("-$days day")->format('Y-m-d 00:00:00'); }
        $q = config::getConnexion()->prepare($sql . ' ORDER BY o.started_at DESC, o.id DESC LIMIT ' . (int) $limit);
        $q->execute($p);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Eau consommée par jour sur les $days derniers jours : [['date','litres','count'], …] du plus ancien au plus récent (jours sans arrosage = 0). */
    public function dailyUsage(int $farmId, int $days = 7): array {
        $from = irrNow()->modify('-' . ($days - 1) . ' day')->format('Y-m-d');
        $q = config::getConnexion()->prepare("SELECT SUBSTR(started_at, 1, 10) AS d, SUM(volume_l) AS l, COUNT(*) AS c FROM `irrigation_operation`
            WHERE farm_id = :f AND SUBSTR(started_at, 1, 10) >= :from AND status <> 'En cours' GROUP BY SUBSTR(started_at, 1, 10)");
        $q->execute(['f' => $farmId, 'from' => $from]);
        $by = []; foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $by[$r['d']] = $r;
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = irrNow()->modify("-$i day")->format('Y-m-d');
            $out[] = ['date' => $d, 'litres' => (int) ($by[$d]['l'] ?? 0), 'count' => (int) ($by[$d]['c'] ?? 0)];
        }
        return $out;
    }

    // ---------- Alertes et conseils (calculés à partir des données) ----------

    /** Liste d'alertes pour une ferme : réservoir bas, sol trop sec ou trop humide (avec arrosage conseillé), réservoir insuffisant pour la prochaine programmation. */
    public function alerts(array $zones, array $tank, array $schedules): array {
        $out = [];
        if ($tank['pct'] <= self::CRITICAL_TANK_PCT) $out[] = ['level' => 'critical', 'text' => 'Réservoir presque vide (' . $tank['pct'] . ' %). Les arrosages sont bloqués.'];
        elseif ($tank['pct'] < (int) $tank['min_level_pct']) $out[] = ['level' => 'warning', 'text' => 'Réservoir bas (' . $tank['pct'] . ' %, minimum ' . (int) $tank['min_level_pct'] . ' %).'];
        $zc = new IrrigationZoneController();
        foreach ($zones as $z) {
            $m = (int) $z['soil_moisture'];
            if ($m < (int) $z['min_moisture']) {
                $min = $zc->suggestedMinutes($z, (int) $tank['flow_l_min']);
                $out[] = ['level' => 'warning', 'zone_id' => (int) $z['id'], 'minutes' => $min, 'text' => 'Sol trop sec dans « ' . $z['name'] . ' » (' . $m . ' % pour un minimum de ' . (int) $z['min_moisture'] . ' %). Arrosage conseillé : ' . irrDuration($min) . '.'];
            } elseif ($m > (int) $z['max_moisture']) {
                $out[] = ['level' => 'info', 'text' => 'Sol trop humide dans « ' . $z['name'] . ' » (' . $m . ' %) : n’arrosez pas.'];
            }
        }
        if ($next = (new IrrigationScheduleController())->upcoming($schedules, 1)[0] ?? null) {
            $need = (int) $next['schedule']['duration_min'] * (int) $tank['flow_l_min'];
            if ((int) $tank['level_l'] < $need) $out[] = ['level' => 'warning', 'text' => 'Le réservoir (' . irrLitres($tank['level_l']) . ') ne suffira pas pour « ' . $next['schedule']['name'] . ' » (environ ' . irrLitres($need) . ').'];
        }
        return $out;
    }
}
