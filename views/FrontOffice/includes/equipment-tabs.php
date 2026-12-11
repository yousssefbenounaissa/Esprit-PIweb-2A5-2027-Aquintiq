<?php
/** En-tête et onglets du module Partage d'équipements. Variable attendue : $eqTab (catalogue | mine | bookings | requests). */
$tabs = ['catalogue' => ['equipment', 'Catalogue'], 'mine' => ['equipment-mine', 'Mes équipements'], 'bookings' => ['equipment-bookings', 'Mes réservations'], 'requests' => ['equipment-requests', 'Demandes reçues']];
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('tool', 40) ?></span><h1>Partage d’équipements</h1>
  <p class="lead">Prêtez ou louez du matériel entre agriculteurs de la région : tracteurs, pulvérisateurs, pompes…</p></div></header>
<section class="wrap eq">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <nav class="eq-tabs" aria-label="Sections du module">
    <?php foreach ($tabs as $k => [$key, $label]): if ($k !== 'catalogue' && empty($_SESSION['user'])) continue; ?>
      <a class="<?= $eqTab === $k ? 'on' : '' ?>" href="<?= e(url($key)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <?php if (empty($_SESSION['user'])): ?><a class="eq-login" href="<?= e(url('login')) ?>">Connectez-vous pour réserver ou proposer du matériel</a><?php endif; ?>
  </nav>
