<?php
/** Données de démonstration automatiques : si le site est installé sans les fichiers seed-*.sql, les pages Formations et Plans de plantation
 *  ne restent pas vides. Exécuté UNE SEULE FOIS (fichier marqueur dans storage/) et seulement si la table est vide et qu'un administrateur existe.
 *  Supprimer storage/demo-*.done ne recrée rien si les tables contiennent déjà des données. Les tests créent les marqueurs pour désactiver ce mécanisme. */
require_once __DIR__ . '/../config.php';

function demoSeedRun(string $name, callable $fill): void {
    $marker = dirname(__DIR__) . '/storage/demo-' . $name . '.done';
    if (is_file($marker)) return;
    try {
        $db = config::getConnexion();
        $admin = $db->query("SELECT u.id FROM `user` u JOIN `role` r ON r.id = u.role_id WHERE r.name = 'Administrateur' ORDER BY u.id LIMIT 1")->fetchColumn();
        if ($admin === false) return;   // pas encore d'administrateur : on réessaiera
        $db->beginTransaction();
        try { $fill($db, (int) $admin); $db->commit(); } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); @file_put_contents(dirname($marker) . '/demo-' . $name . '.error.log', date('c') . ' ' . $e->getMessage() . "\n", FILE_APPEND); return; }
        if (!is_dir(dirname($marker))) @mkdir(dirname($marker), 0755, true);
        @file_put_contents($marker, date('c'));
    } catch (Throwable $e) { /* tables absentes : la page affiche déjà son message */ }
}

function demoSeedFormations(): void {
    demoSeedRun('formations', function (PDO $db, int $admin) {
        if ((int) $db->query("SELECT COUNT(*) FROM `formation`")->fetchColumn() > 0) return;
        $data = [
          ['Irrigation goutte-à-goutte', 'Installer et entretenir un réseau économe en eau pour une petite exploitation.', 'Débutant', 8, 25, 'Publié', [
            ['Comprendre le réseau', 'Identifier les composants et lire un schéma simple.', 'Repérez la source d’eau, le filtre, le régulateur et les lignes de goutteurs.', 2],
            ['Installer les goutteurs', 'Placer les lignes selon la culture et le sol.', 'Une implantation régulière aide à distribuer l’eau près des racines.', 3],
            ['Entretenir le système', 'Nettoyer les filtres et repérer les fuites.', 'Rincez les filtres, contrôlez les extrémités de ligne et remplacez les goutteurs bouchés.', 3]]],
          ['Calendrier des cultures', 'Planifier les semis et associer les cultures selon les saisons tunisiennes.', 'Débutant', 6, 30, 'Publié', [
            ['Lire le calendrier saisonnier', 'Relier températures et dates de semis.', 'Comparez les périodes de semis aux températures locales et au risque de gel.', 2],
            ['Associer les cultures', 'Choisir des associations adaptées à la parcelle.', 'Tenez compte des besoins en eau et de la durée de culture.', 2],
            ['Préparer la rotation', 'Alterner les familles de plantes.', 'La rotation limite l’épuisement du sol et les ravageurs récurrents.', 2]]],
          ['Agriculture durable en Tunisie', 'Améliorer le sol et protéger les cultures avec des pratiques adaptées au climat local.', 'Intermédiaire', 9, 20, 'Publié', [
            ['Améliorer la matière organique', 'Apporter compost et résidus de culture au bon moment.', 'Un sol couvert et riche en matière organique retient mieux l’humidité.', 3],
            ['Protéger les sols contre l’érosion', 'Réduire le ruissellement sur les parcelles.', 'Couverts végétaux, haies et travail du sol adaptés au relief.', 3],
            ['Observer les ravageurs', 'Surveiller les cultures avant toute intervention.', 'Inspectez régulièrement les feuilles et notez les foyers observés.', 3]]],
          ['Énergie solaire agricole', 'Dimensionner et entretenir une installation solaire destinée au pompage.', 'Avancé', 10, 15, 'Publié', [
            ['Calculer les besoins de pompage', 'Estimer le débit et la hauteur manométrique.', 'La puissance dépend du débit recherché et de la hauteur de pompage.', 4],
            ['Choisir panneaux et pompe', 'Comparer puissance, tension et conditions d’installation.', 'Vérifiez la compatibilité entre panneaux, contrôleur et pompe.', 3],
            ['Entretenir l’installation', 'Contrôler les câbles et nettoyer les panneaux.', 'Une inspection régulière maintient les performances.', 3]]],
          ['Maraîchage sous serre', 'Maîtriser la ventilation, l’irrigation et la protection des cultures sous serre.', 'Intermédiaire', 8, 18, 'Brouillon', [
            ['Réguler la température', 'Aérer la serre selon la météo.', 'L’ouverture des aérations réduit l’accumulation de chaleur.', 3],
            ['Gérer l’irrigation', 'Adapter les apports à la culture et à la saison.', 'Suivez l’humidité du sol et évitez les excès qui favorisent les maladies.', 3],
            ['Prévenir les maladies', 'Repérer tôt les symptômes sur les plants.', 'Retirez les parties atteintes et améliorez l’aération.', 2]]],
        ];
        $insF = $db->prepare("INSERT INTO `formation` (`trainer_id`, `title`, `description`, `level`, `duration_h`, `capacity`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insC = $db->prepare("INSERT INTO `course` (`formation_id`, `title`, `description`, `article`, `duration_h`, `sort_order`) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($data as [$title, $desc, $level, $dur, $cap, $status, $courses]) {
            $insF->execute([$admin, $title, $desc, $level, $dur, $cap, $status]);
            $fid = (int) $db->lastInsertId();
            foreach ($courses as $i => [$ct, $cd, $ca, $ch]) $insC->execute([$fid, $ct, $cd, $ca, $ch, $i + 1]);
        }
    });
}

function demoSeedPlantation(): void {
    demoSeedRun('plantation', function (PDO $db, int $admin) {
        if ((int) $db->query("SELECT COUNT(*) FROM `planting_plan`")->fetchColumn() > 0) return;
        $farmId = function (string $name, string $region, float $area) use ($db, $admin): int {
            $q = $db->prepare("SELECT id FROM `farm` WHERE name = ?"); $q->execute([$name]);
            if ($id = $q->fetchColumn()) return (int) $id;
            $db->prepare("INSERT INTO `farm` (`owner_id`, `name`, `region`, `area_ha`) VALUES (?, ?, ?, ?)")->execute([$admin, $name, $region, $area]);
            return (int) $db->lastInsertId();
        };
        $cropId = function (string $name) use ($db): ?int {
            $q = $db->prepare("SELECT id FROM `crop` WHERE name = ?"); $q->execute([$name]); $id = $q->fetchColumn();
            if ($id) return (int) $id;
            $db->prepare("INSERT INTO `crop` (`name`, `water_need_mm`) VALUES (?, ?)")->execute([$name, 500]);   // culture absente : on la crée
            return (int) $db->lastInsertId();
        };
        $plans = [
          ['Ferme Ben Salah', 'Kairouan', 12.5, 'Tomate', 'Printemps', '2027-03-01', '2027-06-30', [['Préparer le sol', '2027-03-10', 1], ['Installer le goutte-à-goutte', '2027-03-20', 1], ['Semer les plants', '2027-04-05', 0], ['Premier désherbage', '2027-05-01', 0], ['Récolte', '2027-06-20', 0]]],
          ['Ferme Ben Salah', 'Kairouan', 12.5, 'Olivier', 'Automne', '2027-09-15', '2027-12-15', [['Taille d’entretien', '2027-10-01', 0], ['Fertilisation', '2027-10-20', 0], ['Début de la récolte', '2027-11-15', 0]]],
          ['Domaine El Medina', 'Sidi Bouzid', 8.0, 'Blé', 'Hiver', '2027-11-01', '2028-03-31', [['Labour du champ', '2027-11-10', 0], ['Semis', '2027-11-25', 0], ['Désherbage', '2028-01-15', 0], ['Contrôle avant la moisson', '2028-03-20', 0]]],
          ['Domaine El Medina', 'Sidi Bouzid', 8.0, 'Piment', 'Été', '2027-06-01', '2027-09-30', [['Préparer les planches', '2027-06-05', 1], ['Repiquage', '2027-06-15', 1], ['Contrôle de l’irrigation', '2027-07-10', 0], ['Première récolte', '2027-08-20', 0]]],
        ];
        $insP = $db->prepare("INSERT INTO `planting_plan` (`farm_id`, `crop_id`, `season`, `start_date`, `end_date`) VALUES (?, ?, ?, ?, ?)");
        $insT = $db->prepare("INSERT INTO `plan_task` (`plan_id`, `title`, `due_date`, `done`) VALUES (?, ?, ?, ?)");
        foreach ($plans as [$farm, $region, $area, $crop, $season, $s, $e, $tasks]) {
            $cid = $cropId($crop); if ($cid === null) continue;
            $insP->execute([$farmId($farm, $region, $area), $cid, $season, $s, $e]);
            $pid = (int) $db->lastInsertId();
            foreach ($tasks as [$t, $d, $done]) $insT->execute([$pid, $t, $d, $done]);
        }
    });
}

/** Irrigation : si aucune zone n'existe encore, chaque ferme qui a des parcelles reçoit des zones basées sur ses parcelles (2 au plus), un réservoir, 2 programmations et un petit historique. */
function demoSeedIrrigation(): void {
    demoSeedRun('irrigation', function (PDO $db, int $admin) {
        require_once __DIR__ . '/irrigation.php';
        irrigationEnsureSchema();
        if ((int) $db->query("SELECT COUNT(*) FROM `irrigation_zone`")->fetchColumn() > 0) return;
        $farms = $db->query("SELECT id FROM `farm` ORDER BY id LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
        $insZ = $db->prepare("INSERT INTO `irrigation_zone` (`farm_id`, `plot_id`, `crop_id`, `name`, `area_m2`, `min_moisture`, `target_moisture`, `max_moisture`, `max_duration_min`, `soil_moisture`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insS = $db->prepare("INSERT INTO `irrigation_schedule` (`zone_id`, `name`, `start_time`, `duration_min`, `recurrence`, `days`, `start_date`, `enabled`) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $insO = $db->prepare("INSERT INTO `irrigation_operation` (`farm_id`, `zone_id`, `zone_name`, `started_at`, `ended_at`, `planned_min`, `duration_min`, `volume_l`, `trigger_type`, `status`, `moisture_before`, `moisture_after`)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Terminée', ?, ?)");
        $today = irrNow();
        foreach ($farms as $farmId) {
            $farmId = (int) $farmId;
            $db->prepare("INSERT INTO `irrigation_tank` (`farm_id`, `capacity_l`, `level_l`, `flow_l_min`, `min_level_pct`) SELECT ?, 5000, 3600, 20, 20 WHERE NOT EXISTS (SELECT 1 FROM `irrigation_tank` WHERE farm_id = ?)")->execute([$farmId, $farmId]);
            $q = $db->prepare("SELECT id, label, crop_id, area_ha FROM `plot` WHERE farm_id = ? ORDER BY id LIMIT 2"); $q->execute([$farmId]); $plots = $q->fetchAll(PDO::FETCH_ASSOC);
            $defs = [];
            foreach ($plots as $i => $p) $defs[] = ['Zone ' . $p['label'], (int) $p['id'], $p['crop_id'] ? (int) $p['crop_id'] : null, max(50.0, min(100000.0, round((float) $p['area_ha'] * 10000))), $i === 0 ? 33 : 66];
            if (!$defs) continue;   // seules les VRAIES parcelles de la base donnent des zones
            $ids = [];
            foreach ($defs as $i => [$name, $plotId, $cropId, $area, $moist]) {
                $insZ->execute([$farmId, $plotId, $cropId, $name, $area, $i === 0 ? 40 : 45, $i === 0 ? 60 : 65, $i === 0 ? 80 : 82, 40, $moist]);
                $ids[] = [(int) $db->lastInsertId(), $name, $moist];
            }
            $insS->execute([$ids[0][0], 'Arrosage du matin', '06:30', 20, 'Quotidien', null, $today->modify('-7 day')->format('Y-m-d')]);
            if (isset($ids[1])) $insS->execute([$ids[1][0], 'Arrosage du soir', '18:30', 25, 'Hebdomadaire', '2,5', $today->modify('-7 day')->format('Y-m-d')]);
            foreach ([[1, 0, 20, 'Planifié', 38, 52], [1, 1, 25, 'Planifié', 41, 55], [2, 0, 20, 'Planifié', 36, 50]] as [$daysAgo, $zi, $min, $trig, $mb, $ma]) {
                if (!isset($ids[$zi])) continue;
                $start = $today->modify("-$daysAgo day")->setTime(6, 30);
                $insO->execute([$farmId, $ids[$zi][0], $ids[$zi][1], $start->format('Y-m-d H:i:s'), $start->modify("+$min minutes")->format('Y-m-d H:i:s'), $min, $min, $min * 20, $trig, $mb, $ma]);
            }
        }
    });
}
