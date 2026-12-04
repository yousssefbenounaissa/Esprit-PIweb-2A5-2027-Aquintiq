<?php
/** Marketplace — Back Office : liste des produits (modifier / supprimer) et des commandes. Même principe que activites-liste.php + delete-activite.php du prof. */
require_once __DIR__ . '/../../app/Controllers/ProductController.php';
require_once __DIR__ . '/../../app/Controllers/OrderController.php';

$productC = new ProductController();
$orderC   = new OrderController();

// Actions : supprimer / masquer un produit (liens GET), changer le statut d'une commande (formulaire POST)
if (isset($_GET['action'], $_GET['id'])) {
    if ($_GET['action'] === 'delete') $productC->deleteProduct((int) $_GET['id']);
    if ($_GET['action'] === 'toggle') $productC->toggleStatus((int) $_GET['id']);
    header('Location: ' . url('admin-marketplace'));
    exit;
}
if (isset($_POST['order_id'], $_POST['status'])) {
    $orderC->updateOrderStatus((int) $_POST['order_id'], (string) $_POST['status']);
    header('Location: ' . url('admin-marketplace'));
    exit;
}

$products = $productC->getAllProducts();
$orders   = $orderC->getAllOrders();

$published = count(array_filter($products, fn($p) => $p['status'] === 'Publié'));
$revenue   = 0;
foreach ($orders as $o) { if ($o['status'] !== 'Annulée') $revenue += $o['quantity'] * (float) $o['unit_price_dt']; }

$pst = fn(string $s) => '<span class="chip ' . ($s === 'Publié' ? 'ok' : 'off') . '">' . e($s) . '</span>';
?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('shop', 28) ?></span><div><h1>Marketplace</h1><p>Supervision des produits mis en vente et des commandes.</p></div></div>

<div class="mp-stats">
  <div class="card"><span class="big-n"><?= count($products) ?></span><p>Produits</p></div>
  <div class="card"><span class="big-n"><?= $published ?></span><p>Publiés</p></div>
  <div class="card"><span class="big-n"><?= count($orders) ?></span><p>Commandes</p></div>
  <div class="card"><span class="big-n"><?= e(number_format($revenue, 3, ',', ' ')) ?><small> DT</small></span><p>Ventes (hors annulées)</p></div>
</div>

<section class="card tcard">
  <div class="tcard-head"><h2>Produits</h2>
    <span><a class="btn-add" href="<?= e(url('marketplace-sell&back=admin')) ?>" style="text-decoration:none">+ Nouveau produit</a>
    <a class="btn-add" href="<?= e(url('marketplace')) ?>" style="text-decoration:none">Voir le catalogue</a></span>
  </div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Produit</th><th>Vendeur</th><th>Catégorie</th><th>Prix</th><th>Quantité</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td>#<?= (int) $p['id'] ?></td>
        <td><?= Product::emoji((string) $p['name'], (string) $p['category']) ?> <?= e($p['name']) ?></td>
        <td><?= e($p['seller_name']) ?></td><td><?= e($p['category']) ?></td>
        <td><?= e(dt($p['price_dt'])) ?> / <?= e($p['unit']) ?></td>
        <td><?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?></td>
        <td><?= $pst($p['status']) ?></td>
        <td class="r mp-acts">
          <a class="act" href="<?= e(url('marketplace-sell&id=' . (int) $p['id'] . '&back=admin')) ?>">Modifier</a>
          <a class="act" href="<?= e(url('admin-marketplace&action=toggle&id=' . (int) $p['id'])) ?>"><?= $p['status'] === 'Publié' ? 'Masquer' : 'Publier' ?></a>
          <a class="act del" href="<?= e(url('admin-marketplace&action=delete&id=' . (int) $p['id'])) ?>" onclick="return confirm('Supprimer ce produit et ses commandes ?');">Supprimer</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="8" class="mp-none">Aucun produit pour le moment.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Commandes</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>N°</th><th>Produit</th><th>Vendeur</th><th>Acheteur</th><th>Quantité</th><th>Total</th><th>Date</th><th class="r">Statut</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td>#<?= (int) $o['id'] ?></td><td><?= e($o['product_name']) ?></td><td><?= e($o['seller_name']) ?></td><td><?= e($o['buyer_name']) ?></td>
        <td><?= e(qty($o['quantity'])) ?> <?= e($o['unit']) ?></td><td><?= e(dt($o['quantity'] * (float) $o['unit_price_dt'])) ?></td>
        <td><?= e(date('d/m/Y', strtotime((string) $o['ordered_at']))) ?></td>
        <td class="r">
          <form method="post" action="" class="mp-statusform"><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
            <select name="status" onchange="this.form.submit()" aria-label="Statut de la commande #<?= (int) $o['id'] ?>">
              <?php foreach (Order::STATUSES as $s): ?><option <?= $o['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="8" class="mp-none">Aucune commande.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
