<?php
// « Mes produits » : les produits mis en vente par le compte connecté (Modifier / Supprimer) et ses commandes passées.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

$me = requireAuth();
try {
    $products = (new ProductController())->getProductsBySeller((int) $me['id']);
    $orders   = (new OrderController())->getOrdersWithDetails((int) $me['id']);
} catch (PDOException $e) {
    $products = $orders = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$title = 'Mes produits | Marketplace'; $currentPage = 'marketplace';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › Mes produits</p>
    <h1><?= canSell() ? 'Mes produits et commandes' : 'Mes commandes' ?></h1>
    <p class="lead"><?= canSell() ? 'Vos ventes et vos achats dans le Marketplace, ' . e($me['name']) . '.' : 'Vos achats dans le Marketplace, ' . e($me['name']) . '.' ?></p>
  </div>
</section>

<?php if (canSell()): ?>
<div class="wrap mp-wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <div class="mp-title-row">
    <h2 class="tbl-title"><?= count($products) ?> produit<?= count($products) > 1 ? 's' : '' ?> en vente</h2>
    <a class="btn btn-lime" href="<?= e(url('marketplace-sell')) ?>">+ Vendre un produit</a>
  </div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Quantité</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $x): ?>
      <tr>
        <td><a class="mp-link" href="<?= e(url('marketplace-product', ['id' => (int) $x['id']])) ?>"><span class="mp-mini"><?= productPhoto($x) ?></span> <?= e($x['name']) ?></a></td>
        <td><?= e($x['category']) ?></td>
        <td><?= e(dt($x['price_dt'])) ?> / <?= e($x['unit']) ?></td>
        <td><?= (int) $x['stock'] > 0 ? e(qty($x['stock'])) . ' ' . e($x['unit']) : '<span class="chip off">Rupture</span>' ?></td>
        <td><span class="chip <?= $x['status'] === 'Publié' ? 'ok' : 'off' ?>"><?= e($x['status']) ?></span></td>
        <td class="r mp-acts">
          <a class="mp-btn" href="<?= e(url('marketplace-sell', ['id' => (int) $x['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('product-delete')) ?>" data-confirm="Supprimer « <?= e($x['name']) ?> » ?"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="mp-btn del" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="6" class="mp-none">Vous ne vendez encore aucun produit. Cliquez sur « Vendre un produit » pour commencer.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php endif; ?>

<div class="wrap mp-wrap">
  <?php if (!canSell() && !empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <h2 class="tbl-title"><?= count($orders) ?> commande<?= count($orders) > 1 ? 's' : '' ?> passée<?= count($orders) > 1 ? 's' : '' ?></h2>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>N°</th><th>Produit</th><th>Vendeur</th><th>Quantité</th><th>Total</th><th>Date</th><th>Statut</th><th class="r">Reçu</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr><td>#<?= (int) $o['id'] ?></td><td><?= e($o['product_name']) ?></td><td><?= e($o['seller_name']) ?></td>
        <td><?= e(qty($o['quantity'])) ?> <?= e($o['unit']) ?></td><td><?= e(dt($o['quantity'] * (float) $o['unit_price_dt'])) ?></td>
        <td><?= e(date('d/m/Y', strtotime((string) $o['ordered_at']))) ?></td><td><?= chip((string) $o['status']) ?></td>
        <td class="r"><a class="mp-btn" href="<?= e(url('order-receipt', ['id' => (int) $o['id'], 'dl' => 1])) ?>" title="Télécharger le reçu en PDF">Reçu PDF</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="8" class="mp-none">Vous n’avez encore passé aucune commande.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script><script src="' . asset('js/marketplace.js') . '"></script>';   // confirmation avant suppression (data-confirm)
require __DIR__ . '/includes/bottom.php';
