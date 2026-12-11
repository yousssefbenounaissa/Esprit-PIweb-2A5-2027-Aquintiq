<?php
// Marketplace (Back Office) : liste des produits (modifier / masquer / supprimer) et des commandes (changer le statut).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

requireRole('Administrateur');
try {
    $products = (new ProductController())->getAllProducts();
    $orders   = (new OrderController())->getOrdersWithDetails();
} catch (PDOException $e) {
    $products = $orders = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$published = count(array_filter($products, fn($p) => $p['status'] === 'Publié'));
$revenue   = 0;
foreach ($orders as $o) { if ($o['status'] !== 'Annulée') $revenue += $o['quantity'] * (float) $o['unit_price_dt']; }
$pst = fn(string $s) => '<span class="chip ' . ($s === 'Publié' ? 'ok' : 'off') . '">' . e($s) . '</span>';
$title = 'Admin – Marketplace | AQUINTIQ'; $currentPage = 'admin-marketplace';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('shop', 28) ?></span><div><h1>Marketplace</h1><p>Supervision des produits mis en vente et des commandes.</p></div></div>

<div class="mp-stats">
  <div class="card"><span class="big-n"><?= count($products) ?></span><p>Produits</p></div>
  <div class="card"><span class="big-n"><?= $published ?></span><p>Publiés</p></div>
  <div class="card"><span class="big-n"><?= count($orders) ?></span><p>Commandes</p></div>
  <div class="card"><span class="big-n"><?= e(number_format($revenue, 3, ',', ' ')) ?><small> DT</small></span><p>Ventes (hors annulées)</p></div>
</div>

<section class="card tcard">
  <div class="tcard-head"><h2>Produits</h2>
    <span><a class="btn-add" href="<?= e(url('admin-product-form')) ?>" style="text-decoration:none">+ Nouveau produit</a>
    <a class="btn-add" href="<?= e(url('marketplace')) ?>" style="text-decoration:none">Voir le catalogue</a></span>
  </div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Produit</th><th>Vendeur</th><th>Catégorie</th><th>Prix</th><th>Quantité</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td>#<?= (int) $p['id'] ?></td>
        <td><span class="mp-mini"><?= productPhoto($p) ?></span> <?= e($p['name']) ?></td>
        <td><?= e($p['seller_name']) ?></td><td><?= e($p['category']) ?></td>
        <td><?= e(dt($p['price_dt'])) ?> / <?= e($p['unit']) ?></td>
        <td><?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?></td>
        <td><?= $pst($p['status']) ?></td>
        <td class="r mp-acts">
          <a class="act" href="<?= e(url('admin-product-form', ['id' => (int) $p['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-product-toggle')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="act link-btn" type="submit"><?= $p['status'] === 'Publié' ? 'Masquer' : 'Publier' ?></button></form>
          <form class="inline-form" method="post" action="<?= e(url('admin-product-delete')) ?>" data-confirm="Supprimer ce produit et ses commandes ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="8" class="mp-none">Aucun produit pour le moment.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Commandes</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>N°</th><th>Produit</th><th>Vendeur</th><th>Acheteur</th><th>Livraison</th><th>Quantité</th><th>Total</th><th>Date</th><th class="r">Statut</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td>#<?= (int) $o['id'] ?></td><td><?= e($o['product_name']) ?></td><td><?= e($o['seller_name']) ?></td><td><?= e($o['buyer_name']) ?></td>
        <td class="mp-ship"><?php if (!empty($o['ship_address'])): ?><b><?= e((string) $o['ship_name']) ?></b> · <?= e((string) $o['ship_phone']) ?><br><?= e((string) $o['ship_address']) ?>, <?= e((string) $o['ship_postal']) ?> <?= e((string) $o['ship_city']) ?> (<?= e((string) $o['ship_region']) ?>)<?php if (!empty($o['ship_note'])): ?><br><i><?= e((string) $o['ship_note']) ?></i><?php endif; ?><?php else: ?><span class="mp-none">—</span><?php endif; ?></td>
        <td><?= e(qty($o['quantity'])) ?> <?= e($o['unit']) ?></td><td><?= e(dt($o['quantity'] * (float) $o['unit_price_dt'])) ?></td>
        <td><?= e(date('d/m/Y', strtotime((string) $o['ordered_at']))) ?></td>
        <td class="r">
          <form method="post" action="<?= e(url('admin-order-status')) ?>" class="mp-statusform"><?= csrfField() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
            <select name="status" data-autosubmit aria-label="Statut de la commande #<?= (int) $o['id'] ?>">
              <?php foreach (Order::STATUSES as $s): ?><option <?= $o['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="9" class="mp-none">Aucune commande.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script><script src="' . asset('js/marketplace.js') . '"></script>';   // confirmation (data-confirm) et liste déroulante qui se valide seule (data-autosubmit)
require __DIR__ . '/partials/bottom.php';
