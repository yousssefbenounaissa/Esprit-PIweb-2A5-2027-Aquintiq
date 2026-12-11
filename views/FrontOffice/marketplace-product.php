<?php
// Détail d'un produit + commande (comme subscription-form.php du prof). Il faut être connecté pour commander.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

$productC = new ProductController();
$orderC   = new OrderController();
$me = $_SESSION['user'] ?? null;
$id = (int) ($_GET['id'] ?? 0);
try {
    $p = $productC->getProductById($id);
    // Un brouillon n'est visible que par son vendeur (ou l'administrateur)
    if (!$p || ($p['status'] !== 'Publié' && !($me && $productC->canEdit($p, $me)))) notFound();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$me) redirect('login');
        if (!canBuy()) forbidden();
        if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
        elseif ($msg = $orderC->placeOrder($id, (int) $me['id'], (int) ($_POST['quantity'] ?? 0))) flash('err', $msg);
        else flash('ok', 'Commande enregistrée avec succès.');
        redirect('marketplace-product', ['id' => $id]);   // POST → Redirect → GET
    }
    $others = $productC->getOtherProducts((int) $p['seller_id'], $id);
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
    redirect('marketplace');
}
$stock = (int) $p['stock'];
$out   = $stock <= 0;
$mine  = $me && (int) $me['id'] === (int) $p['seller_id'];
$flash = takeFlash();
$title = $p['name'] . ' | Marketplace'; $currentPage = 'marketplace';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › <?= e($p['category']) ?></p>
    <h1><?= e($p['name']) ?></h1>
  </div>
</section>

<div class="wrap mp-wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if ($p['status'] !== 'Publié'): ?><div class="flash err" role="status">Brouillon : ce produit n’est visible que par vous.</div><?php endif; ?>

  <div class="mp-detail">
    <div class="mp-visual"><?= productPhoto($p) ?><em><?= e($p['category']) ?></em></div>

    <div class="mp-info">
      <p class="mp-bigprice"><?= e(dt($p['price_dt'])) ?><small> / <?= e($p['unit']) ?></small></p>

      <ul class="mp-facts">
        <li><?= icon('users', 20) ?><span>Vendeur</span><b><?= e($p['seller_name']) ?></b></li>
        <li><?= icon('shop', 20) ?><span>Quantité disponible</span><b class="<?= $out ? 'bad' : '' ?>"><?= $out ? 'Rupture de stock' : e(qty($stock)) . ' ' . e($p['unit']) ?></b></li>
        <li><?= icon('drop', 20) ?><span>Prix unitaire</span><b><?= e(dt($p['price_dt'])) ?> le <?= e($p['unit']) ?></b></li>
        <?php if (!empty($p['seller_phone'])): ?><li><?= icon('mail', 20) ?><span>Téléphone du vendeur</span><b><?= e($p['seller_phone']) ?></b></li><?php endif; ?>
      </ul>

      <?php if (!empty($p['description'])): ?><p class="mp-desc"><?= nl2br(e($p['description'])) ?></p><?php endif; ?>

      <?php if ($out || $p['status'] !== 'Publié'): ?>
        <p class="note">Ce produit est momentanément indisponible.</p>
      <?php elseif ($mine): ?>
        <p class="note">C’est votre produit. <a href="<?= e(url('marketplace-sell', ['id' => (int) $p['id']])) ?>">Le modifier</a></p>
      <?php elseif (!$me): ?>
        <p class="note">Ajoutez-le au panier, puis connectez-vous pour valider votre commande.</p>
        <form class="mp-order" method="post" action="<?= e(url('cart-add')) ?>">
          <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back" value="<?= e(url('marketplace-product', ['id' => (int) $p['id']])) ?>">
          <label>Quantité (<?= e($p['unit']) ?>)<input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" step="1" required></label>
          <button class="btn mp-cart-big" type="submit"><?= icon('cart', 18) ?> Ajouter au panier</button>
        </form>
        <p><a class="btn btn-green" href="<?= e(url('login')) ?>">Se connecter</a></p>
      <?php else: ?>
        <form class="mp-order" method="post" action="<?= e(url('marketplace-product', ['id' => (int) $p['id']])) ?>" data-price="<?= e((string) $p['price_dt']) ?>" data-max="<?= $stock ?>">
          <?= csrfField() ?>
          <p class="mp-buyer">Acheteur : <b><?= e($me['name']) ?></b></p>
          <label>Quantité (<?= e($p['unit']) ?>)
            <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="<?= $stock ?>" step="1" required>
          </label>
          <p class="mp-total">Total : <b id="totalOut"><?= e(dt($p['price_dt'])) ?></b></p>
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <input type="hidden" name="back" value="<?= e(url('marketplace-product', ['id' => (int) $p['id']])) ?>">
          <button class="btn btn-green" type="submit">Commander maintenant</button>
          <button class="btn mp-cart-big" type="submit" formaction="<?= e(url('cart-add')) ?>"><?= icon('cart', 18) ?> Ajouter au panier</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($others): ?>
    <h2 class="mp-sub">Autres produits de <?= e($p['seller_name']) ?></h2>
    <div class="mp-grid">
      <?php foreach ($others as $item): $card = $item; require __DIR__ . '/includes/product-card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php
$extraScripts = '<script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
