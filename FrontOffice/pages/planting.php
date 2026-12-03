<?php /** Variables : $plans (chaque plan contient 'tasks'), $error */ ?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('calendar', 40) ?></span><h1>Plans de plantation</h1><p class="lead">Quoi planter, sur quelle ferme et à quelle période, avec les tâches à faire.</p></div></header>
<section class="wrap">
  <?php if ($error): ?>
    <p class="note">Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.</p>
  <?php elseif (!$plans): ?>
    <p class="note">Aucun plan de plantation pour vos fermes pour le moment.</p>
  <?php endif; ?>

  <?php foreach ($plans as $p):
    $tot = (int) $p['tasks_total']; $dn = (int) $p['tasks_done']; $pct = $tot ? (int) round($dn * 100 / $tot) : 0; ?>
    <h3 class="tbl-title"><?= e($p['crop_name']) ?> – <?= e($p['farm_name']) ?> (<?= e($p['season']) ?>)</h3>
    <p class="note">Du <?= e((string) $p['start_date']) ?> au <?= e((string) $p['end_date']) ?> · Avancement : <?= $tot ? $dn . '/' . $tot . ' tâches (' . $pct . ' %)' : 'aucune tâche' ?></p>
    <?php if ($p['tasks']): ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>Tâche</th><th>Échéance</th><th>Terminée</th></tr></thead>
        <tbody>
        <?php foreach ($p['tasks'] as $t): ?>
          <tr><td><?= e($t['title']) ?></td><td><?= e((string) $t['due_date']) ?></td><td><?= chip($t['done'] ? 'Oui' : 'Non') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
  <?php endforeach; ?>
</section>
