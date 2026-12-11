<?php
// Mon panier : produits ajoutés, quantités modifiables, total, validation de la commande.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CartController.php';

$me = $_SESSION['user'] ?? null;
try {
    $items = (new CartController())->items();
} catch (PDOException $e) {
    $items = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$total = array_sum(array_column($items, 'line_total'));
$flash = takeFlash();
$title = 'Mon panier | Marketplace'; $currentPage = 'cart';
$extraScripts = '<script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › Panier</p>
    <h1>Mon panier</h1>
    <p class="lead"><?= count($items) ?> produit<?= count($items) > 1 ? 's' : '' ?> dans votre panier.</p>
  </div>
</section>

<div class="wrap mp-wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!$items): ?>
    <div class="mp-empty"><span>🛒</span><h3>Votre panier est vide</h3><p>Ajoutez des produits depuis le catalogue.</p><p><a class="btn btn-green" href="<?= e(url('marketplace')) ?>">Voir le catalogue</a></p></div>
  <?php else: ?>
  <form method="post" action="<?= e(url('cart-update')) ?>" class="mp-cartform">
    <?= csrfField() ?>
    <div class="tbl-wrap"><table class="tbl mp-carttbl">
      <thead><tr><th>Produit</th><th>Vendeur</th><th>Prix</th><th>Quantité</th><th>Total</th><th class="r"></th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><a class="mp-link" href="<?= e(url('marketplace-product', ['id' => (int) $it['id']])) ?>"><span class="mp-mini"><?= productPhoto($it) ?></span> <?= e($it['name']) ?></a></td>
          <td><?= e($it['seller_name']) ?></td>
          <td><?= e(dt($it['price_dt'])) ?> / <?= e($it['unit']) ?></td>
          <td><input class="mp-qtyin" type="number" name="qty[<?= (int) $it['id'] ?>]" value="<?= (int) $it['cart_qty'] ?>" min="0" max="<?= (int) $it['stock'] ?>" step="1" aria-label="Quantité de <?= e($it['name']) ?>"> <?= e($it['unit']) ?><br><small class="mp-hint"><?= e(qty($it['stock'])) ?> <?= e($it['unit']) ?> en stock</small></td>
          <td><b><?= e(dt($it['line_total'])) ?></b></td>
          <td class="r"><button class="mp-btn del" type="submit" name="remove" value="<?= (int) $it['id'] ?>">Retirer</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="4" class="r"><b>Total du panier</b></td><td colspan="2"><b class="mp-grand"><?= e(dt($total)) ?></b></td></tr></tfoot>
    </table></div>
    <div class="mp-actions mp-cartactions">
      <button class="btn mp-outline" type="submit" name="action" value="update">Mettre à jour les quantités</button>
      <button class="btn mp-outline" type="submit" name="action" value="clear">Vider le panier</button>
      <a class="btn mp-outline" href="<?= e(url('marketplace')) ?>">Continuer mes achats</a>
    </div>
  </form>

  <div class="mp-checkout">
    <?php if ($me): ?>
      <p>Acheteur : <b><?= e($me['name']) ?></b> · Total : <b class="mp-grand"><?= e(dt($total)) ?></b></p>
      <p><a class="btn btn-green" href="<?= e(url('cart-checkout')) ?>">Valider la commande</a></p>
    <?php else: ?>
      <p>Connectez-vous pour valider votre commande.</p>
      <p><a class="btn btn-green" href="<?= e(url('login')) ?>">Se connecter</a></p>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php
require __DIR__ . '/includes/bottom.php';
