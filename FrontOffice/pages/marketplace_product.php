<?php
/** Détail d'un produit + formulaire de commande (Front Office). Même principe que subscription-form.php du prof. */
require_once __DIR__ . '/../../app/Controllers/ProductController.php';
require_once __DIR__ . '/../../app/Controllers/SellerController.php';
require_once __DIR__ . '/../../app/Controllers/OrderController.php';

$productC = new ProductController();
$sellerC  = new SellerController();
$orderC   = new OrderController();

$id = (int) ($_GET['id'] ?? 0);
$p  = $productC->getProductById($id);

if (!$p || $p['status'] !== 'Publié') {
    http_response_code(404);
    echo '<section class="page-head mp-head slim"><div class="wrap"><h1>Produit introuvable</h1></div></section>';
    echo '<div class="wrap mp-wrap"><p><a class="btn btn-green" href="' . e(url('marketplace')) . '">Retour au catalogue</a></p></div>';
    return;
}

$sellers = $sellerC->getAllSellers();
$me = !empty($_SESSION['user']) ? $sellerC->getSellerForUser($_SESSION['user']) : null;   // connecté : l'acheteur est le compte ; sinon on le choisit dans la liste
$error = '';

if (isset($_POST['buyer_id']) && isset($_POST['quantity'])) {
    $buyerId  = $me ? (int) $me['id'] : (int) $_POST['buyer_id'];
    $quantity = (int) $_POST['quantity'];

    if ($buyerId <= 0) {
        $error = 'Choisissez l’acheteur.';
    } elseif ($quantity < 1) {
        $error = 'Entrez une quantité valide.';
    } else {
        $order = new Order($id, $buyerId, $quantity);
        $error = $orderC->addOrder($order);
        if ($error === '') {
            header('Location: ' . url('marketplace-product&id=' . $id . '&ok=1'));
            exit;
        }
    }
}

$others = $productC->getOtherProducts((int) $p['seller_id'], $id);
$stock  = (int) $p['stock'];
$out    = $stock <= 0;
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › <?= e($p['category']) ?></p>
    <h1><?= e($p['name']) ?></h1>
  </div>
</section>

<div class="wrap mp-wrap">
  <?php if (isset($_GET['ok'])): ?><div class="flash ok" role="status">Commande enregistrée avec succès.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>

  <div class="mp-detail">
    <div class="mp-visual"><span><?= Product::emoji((string) $p['name'], (string) $p['category']) ?></span><em><?= e($p['category']) ?></em></div>

    <div class="mp-info">
      <p class="mp-bigprice"><?= e(dt($p['price_dt'])) ?><small> / <?= e($p['unit']) ?></small></p>

      <ul class="mp-facts">
        <li><?= icon('users', 20) ?><span>Vendeur</span><b><?= e($p['seller_name']) ?></b></li>
        <li><?= icon('shop', 20) ?><span>Quantité disponible</span><b class="<?= $out ? 'bad' : '' ?>"><?= $out ? 'Rupture de stock' : e(qty($stock)) . ' ' . e($p['unit']) ?></b></li>
        <li><?= icon('drop', 20) ?><span>Prix unitaire</span><b><?= e(dt($p['price_dt'])) ?> le <?= e($p['unit']) ?></b></li>
        <?php if (!empty($p['seller_phone'])): ?><li><?= icon('mail', 20) ?><span>Téléphone du vendeur</span><b><?= e($p['seller_phone']) ?></b></li><?php endif; ?>
      </ul>

      <?php if (!empty($p['description'])): ?><p class="mp-desc"><?= nl2br(e($p['description'])) ?></p><?php endif; ?>

      <?php if ($out): ?>
        <p class="note">Ce produit est momentanément indisponible.</p>
      <?php else: ?>
        <form class="mp-order" method="post" action="">
          <?php if ($me): ?>
            <input type="hidden" name="buyer_id" value="<?= (int) $me['id'] ?>">
            <p class="mp-buyer">Acheteur : <b><?= e(trim($me['first_name'] . ' ' . $me['last_name'])) ?></b></p>
          <?php else: ?>
          <label>Acheteur
            <select name="buyer_id">
              <option value="">-- Choisir l’acheteur --</option>
              <?php foreach ($sellers as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) ($_POST['buyer_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php endif; ?>
          <label>Quantité (<?= e($p['unit']) ?>)
            <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="<?= $stock ?>" step="1">
          </label>
          <p class="mp-total">Total : <b id="totalOut"><?= e(dt($p['price_dt'])) ?></b></p>
          <button class="btn btn-green" type="submit">Commander</button>
        </form>
        <script>
          (function(){var q=document.getElementById('qtyInput'),t=document.getElementById('totalOut'),pr=<?= json_encode((float) $p['price_dt']) ?>,mx=<?= $stock ?>;
            function f(n){return n.toFixed(3).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,' ')+' DT';}
            q.addEventListener('input',function(){var v=parseInt(q.value,10)||0;if(v>mx){v=mx;q.value=mx;}t.textContent=f(Math.max(v,0)*pr);});})();
        </script>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($others): ?>
    <h2 class="mp-sub">Autres produits de <?= e($p['seller_name']) ?></h2>
    <div class="mp-grid">
      <?php foreach ($others as $item): $card = $item; require __DIR__ . '/../includes/product_card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</div>
