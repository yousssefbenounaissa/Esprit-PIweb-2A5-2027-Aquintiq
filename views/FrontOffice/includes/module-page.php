<?php
// Page de départ d'un module (Front Office) : affiche les entités du module avec leurs données d'exemple.
// Le responsable du module la remplace par son CRUD : liste, détail, formulaire (voir le module Utilisateurs en Back Office).
require_once __DIR__ . '/../../../includes/init.php';
if (($_SESSION['user']['role'] ?? '') === 'Acheteur' && $moduleKey !== 'marketplace') forbidden();   // compte Acheteur : Marketplace uniquement
$m = modules()[$moduleKey] ?? null;
if (!$m || empty($m['front'])) { require __DIR__ . '/../404.php'; exit; }
$title = $m['label'] . ' | AQUINTIQ'; $currentPage = $moduleKey;
require __DIR__ . '/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon($m['icon'], 40) ?></span><h1><?= e($m['label']) ?></h1><p class="lead"><?= e($m['desc']) ?></p></div></header>
<section class="wrap">
  <p class="note">Page de départ : le responsable du module la remplace par son CRUD Front Office (liste, détail, ajout, modification).</p>
  <?php foreach ($m['entities'] as $i => [$name, $cols, $rows]): ?>
    <h3 class="tbl-title"><?= e($name) ?></h3>
    <div class="tbl-wrap <?= $i ? 'alt' : '' ?>"><table class="tbl">
      <thead><tr><?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><?php foreach ($r as $v): ?><td><?= e((string)$v) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/bottom.php'; ?>
