<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/irrigation.php';
require_once __DIR__ . '/../models/IrrigationSchedule.php';
require_once __DIR__ . '/IrrigationZoneController.php';

/** Accès à la table `irrigation_schedule` (PDO, requêtes préparées) et règles métier des programmations : durée, minuit, conflits de pompe. Les erreurs PDO remontent à la page. */
class IrrigationScheduleController extends Controller {

    public function __construct() { irrigationEnsureSchema(); }

    public function addSchedule(IrrigationSchedule $s): int {
        $db = config::getConnexion();
        $db->prepare("INSERT INTO `irrigation_schedule` (`zone_id`, `name`, `start_time`, `duration_min`, `recurrence`, `days`, `start_date`, `enabled`)
                      VALUES (:zone_id, :name, :start_time, :duration_min, :recurrence, :days, :start_date, :enabled)")->execute($this->params($s));
        return (int) $db->lastInsertId();
    }

    public function getAllSchedules(): array {
        return config::getConnexion()->query("SELECT * FROM `irrigation_schedule` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getScheduleById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `irrigation_schedule` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateSchedule(IrrigationSchedule $s, int $id): void {
        $p = $this->params($s); $p['id'] = $id;
        config::getConnexion()->prepare("UPDATE `irrigation_schedule` SET `zone_id` = :zone_id, `name` = :name, `start_time` = :start_time, `duration_min` = :duration_min,
            `recurrence` = :recurrence, `days` = :days, `start_date` = :start_date, `enabled` = :enabled WHERE id = :id")->execute($p);
    }

    public function deleteSchedule(int $id): void {
        $db = config::getConnexion();
        $db->prepare("UPDATE `irrigation_operation` SET schedule_id = NULL WHERE schedule_id = :id")->execute(['id' => $id]);
        $db->prepare("DELETE FROM `irrigation_schedule` WHERE id = :id")->execute(['id' => $id]);
    }

    public function setEnabled(int $id, bool $on): void {
        config::getConnexion()->prepare("UPDATE `irrigation_schedule` SET enabled = :e WHERE id = :id")->execute(['e' => $on ? 1 : 0, 'id' => $id]);
    }

    private function params(IrrigationSchedule $s): array {
        return ['zone_id' => $s->getZoneId(), 'name' => $s->getName(), 'start_time' => $s->getStartTime(), 'duration_min' => $s->getDurationMin(),
            'recurrence' => $s->getRecurrence(), 'days' => $s->getDays(), 'start_date' => $s->getStartDate(), 'enabled' => $s->isEnabled() ? 1 : 0];
    }

    /** Programmations avec zone et ferme. $farmIds : null = toutes. */
    public function getSchedulesWithDetails(?array $farmIds = null): array {
        if ($farmIds !== null && !$farmIds) return [];
        $sql = "SELECT s.*, z.name AS zone_name, z.farm_id, z.max_duration_min, f.name AS farm_name
                FROM `irrigation_schedule` s JOIN `irrigation_zone` z ON z.id = s.zone_id JOIN `farm` f ON f.id = z.farm_id";
        $params = [];
        if ($farmIds !== null) { $sql .= ' WHERE z.farm_id IN (' . implode(',', array_fill(0, count($farmIds), '?')) . ')'; $params = array_values($farmIds); }
        $query = config::getConnexion()->prepare($sql . ' ORDER BY s.start_time, s.id');
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------- Calendrier ----------

    /** Cette programmation a-t-elle lieu à cette date (Y-m-d) ? Jours de la semaine : 1 = lundi … 7 = dimanche. */
    public static function occursOn(array $s, string $date): bool {
        if ($date < $s['start_date']) return false;
        return match ($s['recurrence']) {
            'Une fois'     => $date === $s['start_date'],
            'Quotidien'    => true,
            'Hebdomadaire' => in_array((string) (new DateTimeImmutable($date))->format('N'), explode(',', (string) $s['days']), true),
            default        => false,
        };
    }

    private static function minutes(string $hhmm): int { [$h, $m] = array_map('intval', explode(':', $hhmm)); return $h * 60 + $m; }

    /** Prochaines occurrences (activées) à partir de maintenant : [['date','time','schedule'], …], triées. */
    public function upcoming(array $schedules, int $count = 5, int $horizonDays = 14): array {
        $now = irrNow(); $out = [];
        for ($i = 0; $i < $horizonDays; $i++) {
            $day = $now->modify("+$i day")->format('Y-m-d');
            foreach ($schedules as $s) {
                if (!$s['enabled'] || !self::occursOn($s, $day)) continue;
                if ($day === $now->format('Y-m-d') && $s['start_time'] <= $now->format('H:i')) continue;   // déjà passée aujourd'hui
                $out[] = ['date' => $day, 'time' => $s['start_time'], 'schedule' => $s];
            }
        }
        usort($out, fn($a, $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);
        return array_slice($out, 0, $count);
    }

    /** Programmations de la même ferme qui chevauchent celle-ci (même jour, heures qui se croisent) : une seule pompe, une zone à la fois. */
    public function conflicts(array $d, ?int $exceptId, int $farmId, int $horizonDays = 28): array {
        $msgs = [];
        $cs = self::minutes($d['start_time']); $ce = $cs + (int) $d['duration_min'];
        $cand = ['recurrence' => $d['recurrence'], 'days' => $d['days'] ?? '', 'start_date' => $d['start_date']];
        $from = max($d['start_date'], irrToday());
        foreach ($this->getSchedulesWithDetails([$farmId]) as $o) {
            if (!$o['enabled'] || (int) $o['id'] === (int) $exceptId) continue;
            $os = self::minutes($o['start_time']); $oe = $os + (int) $o['duration_min'];
            if (!($cs < $oe && $os < $ce)) continue;
            for ($i = 0; $i < $horizonDays; $i++) {
                $day = (new DateTimeImmutable($from))->modify("+$i day")->format('Y-m-d');
                if (self::occursOn($cand, $day) && self::occursOn($o, $day)) { $msgs[] = 'Chevauche « ' . $o['name'] . ' » (' . $o['zone_name'] . ', ' . $o['start_time'] . ' – ' . sprintf('%02d:%02d', intdiv($oe, 60), $oe % 60) . ') : la pompe ne sert qu’une zone à la fois.'; break; }
            }
        }
        return $msgs;
    }

    // ---------- Validation et règles métier ----------

    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        $days = array_values(array_unique(array_filter(array_map('strval', (array) ($post['days'] ?? [])), fn($v) => ctype_digit($v) && (int) $v >= 1 && (int) $v <= 7)));
        sort($days);
        return ['zone_id' => $g('zone_id'), 'name' => $g('name'), 'start_time' => $g('start_time'), 'duration_min' => $g('duration_min'), 'recurrence' => $g('recurrence'),
            'days' => implode(',', $days), 'start_date' => $g('start_date'), 'enabled' => !empty($post['enabled']) ? '1' : '0'];
    }

    /** Validation PHP (identique au JavaScript). S1 nom 2-60, S2 zone valide, S3 heure HH:MM, S4 durée 1..durée max de la zone et fin avant minuit, S5 récurrence valide,
     *  S6 au moins un jour si hebdomadaire, S7 date valide (« Une fois » : pas dans le passé), S8 pas de chevauchement avec une autre programmation de la ferme. */
    public function validate(array $d, ?int $id): array {
        $e = [];
        $len = mb_strlen($d['name']);
        if ($len < 2 || $len > 60) $e['name'] = 'Nom : 2 à 60 caractères.';
        $zone = ctype_digit($d['zone_id']) ? (new IrrigationZoneController())->getZoneById((int) $d['zone_id']) : null;
        if (!$zone) $e['zone_id'] = 'Choisissez une zone.';
        $okTime = (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['start_time']);
        if (!$okTime) $e['start_time'] = 'Heure de début invalide (HH:MM).';
        if (!ctype_digit($d['duration_min']) || (int) $d['duration_min'] < 1) $e['duration_min'] = 'Durée : au moins 1 minute.';
        elseif ($zone && (int) $d['duration_min'] > (int) $zone['max_duration_min']) $e['duration_min'] = 'Dépasse la durée maximale de la zone (' . (int) $zone['max_duration_min'] . ' min).';
        elseif ($okTime && self::minutes($d['start_time']) + (int) $d['duration_min'] > 1440) $e['duration_min'] = 'L’arrosage doit se terminer avant minuit.';
        if (!in_array($d['recurrence'], IrrigationSchedule::RECURRENCES, true)) $e['recurrence'] = 'Récurrence invalide.';
        elseif ($d['recurrence'] === 'Hebdomadaire' && $d['days'] === '') $e['days'] = 'Choisissez au moins un jour.';
        $dt = DateTime::createFromFormat('Y-m-d', $d['start_date']);
        if (!$dt || $dt->format('Y-m-d') !== $d['start_date']) $e['start_date'] = 'Date invalide.';
        elseif ($d['recurrence'] === 'Une fois' && $d['start_date'] < irrToday() && ($id === null || ($this->getScheduleById($id)['start_date'] ?? null) !== $d['start_date'])) $e['start_date'] = 'La date ne peut pas être dans le passé.';
        if ($id !== null && !$this->getScheduleById($id)) $e['name'] = 'Programmation introuvable.';
        if (!$e && $d['enabled'] === '1' && ($c = $this->conflicts($d, $id, (int) $zone['farm_id']))) $e['start_time'] = $c[0];
        return $e;
    }

    public function makeSchedule(array $d): IrrigationSchedule {
        return new IrrigationSchedule((int) $d['zone_id'], $d['name'], $d['start_time'], (int) $d['duration_min'], $d['recurrence'],
            $d['recurrence'] === 'Hebdomadaire' ? $d['days'] : null, $d['start_date'], $d['enabled'] === '1');
    }

    /** « Tous les jours à 06:30 », « Lun, Jeu à 18:00 », « Le 2027-03-05 à 07:00 ». */
    public static function describe(array $s): string {
        $t = ' à ' . $s['start_time'];
        return match ($s['recurrence']) {
            'Quotidien'    => 'Tous les jours' . $t,
            'Hebdomadaire' => implode(', ', array_map(fn($n) => IrrigationSchedule::DAYS[(int) $n] ?? '', explode(',', (string) $s['days']))) . $t,
            default        => 'Le ' . date('d/m/Y', strtotime($s['start_date'])) . $t,
        };
    }
}
