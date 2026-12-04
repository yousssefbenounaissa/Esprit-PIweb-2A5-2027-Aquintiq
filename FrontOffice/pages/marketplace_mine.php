<?php
/** « Mes produits » : uniquement les produits mis en vente par le compte connecté (Modifier / Supprimer). */
require_once __DIR__ . '/../../app/Controllers/ProductController.php';
require_once __DIR__ . '/../../app/Controllers/SellerController.php';

// Il faut être connecté pour avoir « ses » produits
if (empty($_SESSION['user'])) {
    echo '<section class="page-head mp-head slim"><div class="wrap"><p class="kicker"><a href="' . e(url('marketplace')) . '">Marketplace</a> › Mes produits</p><h1>Mes produits à vendre</h1></div></section>';
    echo '<div class="wrap mp-wrap"><div class="mp-empty"><span>🔒</span><h3>Connectez-vous pour voir vos produits</h3><p>Vos produits sont liés à votre compte.</p><p><a class="btn btn-green" href="' . e(url('login')) . '">Se connecter</a></p></div></div>';
    return;
}

$productC = new ProductController();
$sellerC  = new SellerController();
$seller   = $sellerC->getSellerForUser($_SESSION['user']);   // le vendeur qui correspond au compte connecté
$sellerId = $seller ? (int) $seller['id'] : 0;

// Suppression d'un de ses produits (lien GET, comme delete-activite.php du prof)
if ($sellerId && ($_GET['action'] ?? '') === 'delete' && isset($_GET['id'])) {
    $p = $productC->getProductById((int) $_GET['id']);
    if ($p && (int) $p['seller_id'] === $sellerId) $productC->deleteProduct((int) $p['id']);
    header('Location: ' . url('marketplace-mine'));
    exit;
}

$products = $sellerId ? $productC->getProductsBySeller($sellerId) : [];
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › Mes produits</p>
    <h1>Mes produits à vendre</h1>
    <p class="lead">Les produits que vous mettez en vente avec votre compte, <?= e($_SESSION['user']['name']) ?>.</p>
  </div>
</section>

<div class="wrap mp-wrap">
  <div class="mp-title-row">
    <h2 class="tbl-title"><?= count($products) ?> produit<?= count($products) > 1 ? 's' : '' ?> en vente</h2>
    <a class="btn btn-lime" href="<?= e(url('marketplace-sell')) ?>">+ Vendre un produit</a>
  </div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Quantité</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($products as $x): ?>
      <tr>
        <td><a class="mp-link" href="<?= e(url('marketplace-product&id=' . (int) $x['id'])) ?>"><?= Product::emoji((string) $x['name'], (string) $x['category']) ?> <?= e($x['name']) ?></a></td>
        <td><?= e($x['category']) ?></td>
        <td><?= e(dt($x['price_dt'])) ?> / <?= e($x['unit']) ?></td>
        <td><?= (int) $x['stock'] > 0 ? e(qty($x['stock'])) . ' ' . e($x['unit']) : '<span class="chip off">Rupture</span>' ?></td>
        <td><span class="chip <?= $x['status'] === 'Publié' ? 'ok' : 'off' ?>"><?= e($x['status']) ?></span></td>
        <td class="r mp-acts">
          <a class="mp-btn" href="<?= e(url('marketplace-sell&id=' . (int) $x['id'])) ?>">Modifier</a>
          <a class="mp-btn del" href="<?= e(url('marketplace-mine&action=delete&id=' . (int) $x['id'])) ?>" onclick="return confirm('Supprimer ce produit ?');">Supprimer</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="6" class="mp-none">Vous ne vendez encore aucun produit. Cliquez sur « Vendre un produit » pour commencer.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
