<?php
/** Carte produit. Variable attendue : $card (ligne product + seller_name) */
require_once __DIR__ . '/../../app/Models/Product.php';
$cStock = (int) $card['stock'];
$cOut   = $cStock <= 0;
$cLow   = !$cOut && $cStock <= 20;
?>
<a class="mp-card <?= $cOut ? 'is-out' : '' ?>" href="<?= e(url('marketplace-product&id=' . (int) $card['id'])) ?>">
  <span class="mp-thumb" aria-hidden="true">
    <span class="mp-emoji"><?= Product::emoji((string) $card['name'], (string) $card['category']) ?></span>
    <span class="mp-cat"><?= e($card['category']) ?></span>
    <?php if ($cOut): ?><span class="mp-flag out">Rupture</span><?php elseif ($cLow): ?><span class="mp-flag low">Bientôt épuisé</span><?php endif; ?>
  </span>
  <span class="mp-body">
    <h3><?= e($card['name']) ?></h3>
    <span class="mp-seller"><?= icon('users', 16) ?> <?= e($card['seller_name']) ?></span>
    <span class="mp-row">
      <span class="mp-price"><?= e(dt($card['price_dt'])) ?><small> / <?= e($card['unit']) ?></small></span>
      <span class="mp-qty"><?= $cOut ? 'Indisponible' : e(qty($cStock)) . ' ' . e($card['unit']) . ' dispo.' ?></span>
    </span>
  </span>
</a>
