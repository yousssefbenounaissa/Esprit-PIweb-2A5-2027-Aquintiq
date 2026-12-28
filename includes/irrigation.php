<?php
/** Module Irrigation : aides communes (heure de Tunis, création automatique des tables, libellés).
 *  Les tables sont décrites dans database/update-irrigation.sql ; si la base a été importée avant ce module, elles sont créées au premier affichage. */
require_once __DIR__ . '/../config.php';

/** Estimation : chaque litre par m² arrosé fait monter l'humidité du sol de 6 points (il n'y a pas de capteur réel : c'est une estimation documentée). */
const IRR_POINTS_PER_L_M2 = 6;

/** Date et heure actuelles en Tunisie. */
function irrNow(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')); }
function irrToday(): string { return irrNow()->format('Y-m-d'); }

/** Message d'erreur SQL lisible (détail technique inclus pour comprendre la cause : table manquante, clé étrangère, etc.). */
function irrDbError(PDOException $e): string {
    return 'Erreur de base de données : ' . $e->getMessage() . ' — importez database/update-irrigation.sql dans phpMyAdmin (base aquintiq sélectionnée).';
}

/** Colonnes indispensables de chaque table du module (sert à détecter une ancienne table du même nom mais d'une autre structure). */
const IRR_REQUIRED_COLUMNS = [
    'irrigation_operation' => 'farm_id, zone_id, zone_name, schedule_id, user_id, started_at, ended_at, planned_min, duration_min, volume_l, trigger_type, status, moisture_before, moisture_after',
    'irrigation_schedule'  => 'zone_id, name, start_time, duration_min, recurrence, days, start_date, enabled',
    'irrigation_tank'      => 'farm_id, capacity_l, level_l, flow_l_min, min_level_pct',
    'irrigation_zone'      => 'farm_id, plot_id, crop_id, name, area_m2, min_moisture, target_moisture, max_moisture, max_duration_min, soil_moisture',
];

/** Auto-réparation : (1) une ancienne table du même nom mais d'une autre structure est renommée en `<nom>_old_AAAAMMJJHHMM` (rien n'est perdu) ;
 *  (2) les tables manquantes sont créées ; (3) si les clés étrangères sont refusées, on recrée sans elles. */
function irrigationEnsureSchema(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $db = config::getConnexion();
    $ok = function (string $t, string $cols) use ($db): bool {
        try { $db->query("SELECT $cols FROM `$t` LIMIT 1")->closeCursor(); return true; } catch (PDOException $e) { return false; }
    };
    $exists = function (string $t) use ($db): bool {
        try { $db->query("SELECT 1 FROM `$t` LIMIT 1")->closeCursor(); return true; } catch (PDOException $e) { return false; }
    };
    $allOk = function () use ($ok): bool { foreach (IRR_REQUIRED_COLUMNS as $t => $c) if (!$ok($t, $c)) return false; return true; };
    if ($allOk()) return;
    // (1) anciennes tables incompatibles -> sauvegarde par renommage (les enfants d'abord)
    $stamp = date('YmdHi');
    try { $db->exec('SET FOREIGN_KEY_CHECKS=0'); } catch (PDOException $e) {}
    $stale = false;
    foreach (IRR_REQUIRED_COLUMNS as $t => $c) if ($exists($t) && !$ok($t, $c)) $stale = true;
    foreach (IRR_REQUIRED_COLUMNS as $t => $c) {   // une table incompatible : on met de côté tout l'ancien groupe (les clés étrangères se suivent)
        if ($stale && $exists($t)) { try { $db->exec("RENAME TABLE `$t` TO `{$t}_old_$stamp`"); } catch (PDOException $e) { /* la page affichera l'erreur */ } }
    }
    try { $db->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (PDOException $e) {}
    // (2) création
    $sql = (string) @file_get_contents(__DIR__ . '/../database/update-irrigation.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $stmts = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($stmts as $stmt) { try { $db->exec($stmt); } catch (PDOException $e) { /* on réessaie sans clés étrangères ci-dessous */ } }
    if ($allOk()) return;
    // (3) sans FOREIGN KEY (les règles de suppression sont alors faites par le code PHP)
    foreach ($stmts as $stmt) {
        $plain = preg_replace('/,\s*FOREIGN KEY \([^)]*\) REFERENCES \w+\(\w+\)( ON DELETE (CASCADE|SET NULL))?/i', '', $stmt);
        try { $db->exec($plain); } catch (PDOException $e) { /* la page affichera l'erreur détaillée */ }
    }
}

/** Pastille de statut d'une zone selon son humidité. */
function irrMoistureState(array $z): array {
    $m = (int) $z['soil_moisture'];
    if ($m < (int) $z['min_moisture']) return ['Sol sec', 'off'];
    if ($m > (int) $z['max_moisture']) return ['Trop humide', 'warn'];
    return ['Correct', 'ok'];
}

/** « 1h05 » ou « 40 min ». */
function irrDuration(int $min): string { return $min >= 60 ? intdiv($min, 60) . ' h ' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT) : $min . ' min'; }
/** Litres avec séparateur d'espaces : « 1 250 L ». */
function irrLitres($l): string { return number_format((float) $l, 0, ',', ' ') . ' L'; }
