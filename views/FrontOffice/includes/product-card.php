<?php
/** Carte produit. Variable attendue : $card (ligne product + seller_name). Bouton « Ajouter au panier » en bas de la carte. */
require_once __DIR__ . '/../../../models/Product.php';
$cStock = (int) $card['stock'];
$cOut   = $cStock <= 0;
$cLow   = !$cOut && $cStock <= 20;
$cMine  = !empty($_SESSION['user']) && (int) $_SESSION['user']['id'] === (int) $card['seller_id'];
?>
<article class="mp-card <?= $cOut ? 'is-out' : '' ?>">
  <a class="mp-card-link" href="<?= e(url('marketplace-product', ['id' => (int) $card['id']])) ?>">
    <span class="mp-thumb">
      <?= productPhoto($card) ?>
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
  <?php if (!$cOut && !$cMine && canBuy()): ?>
  <form class="mp-add" method="post" action="<?= e(url('cart-add')) ?>">
    <?= csrfField() ?>
    <input type="hidden" name="id" value="<?= (int) $card['id'] ?>">
    <input type="hidden" name="quantity" value="1">
    <input type="hidden" name="back" value="<?= e((string) ($_SERVER['REQUEST_URI'] ?? '')) ?>">
    <button class="mp-cart-btn" type="submit" title="Ajouter 1 <?= e($card['unit']) ?> au panier"><?= icon('cart', 18) ?> Ajouter au panier</button>
  </form>
  <?php elseif ($cMine && canSell()): ?><p class="mp-add mp-own">Votre produit</p><?php endif; ?>
</article>
