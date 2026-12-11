<?php
// Validation de la commande : coordonnées de livraison (GET = formulaire, POST = enregistre une commande par produit puis envoie l'e-mail de confirmation). Il faut être connecté.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

$me = requireAuth();
$cartC = new CartController(); $orderC = new OrderController();
$errors = []; $d = [];
try {
    $items = $cartC->items();
    if (!$items) { flash('err', 'Votre panier est vide.'); redirect('cart'); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('cart-checkout'); }
        $d = $orderC->cleanDelivery($_POST);
        $errors = $orderC->validateDelivery($d);
        if (!$errors) {
            $lines = []; $problems = [];
            foreach ($items as $it) {
                $oid = 0;
                $msg = $orderC->placeOrder((int) $it['id'], (int) $me['id'], (int) $it['cart_qty'], $d, $oid);
                if ($msg === '') {
                    $cartC->remove((int) $it['id']);
                    $lines[] = ['id' => $oid, 'name' => $it['name'], 'quantity' => (int) $it['cart_qty'], 'unit' => $it['unit'], 'unit_price_dt' => $it['price_dt']];
                } else $problems[] = $it['name'] . ' : ' . $msg;   // la ligne reste dans le panier
            }
            $mailNote = '';
            if ($lines) {
                $sent = false;
                try { $sent = $orderC->sendConfirmation($me['name'], $d, $lines); } catch (Throwable $ex) { $sent = false; }
                $mailNote = $sent ? ' Un e-mail de confirmation a été envoyé à ' . $d['email'] . '.'
                                  : ' L’e-mail de confirmation n’a pas pu partir (envoi des e-mails non configuré sur ce serveur) ; il est gardé dans storage/mails.';
            }
            if ($problems) { flash('err', ($lines ? count($lines) . ' commande(s) enregistrée(s).' . $mailNote . ' ' : '') . 'Non commandé : ' . implode(' · ', $problems)); redirect('cart'); }
            flash('ok', count($lines) . ' commande' . (count($lines) > 1 ? 's' : '') . ' enregistrée' . (count($lines) > 1 ? 's' : '') . '. Merci !' . $mailNote);
            redirect('marketplace-mine');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $items = $items ?? [];
    $errors['form'] = 'Commande impossible (base de données).';
}
$total = array_sum(array_column($items, 'line_total'));
$f   = fn(string $k) => $d[$k] ?? ($k === 'name' ? $me['name'] : ($k === 'email' ? ($me['email'] ?? '') : ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Valider la commande | Marketplace'; $currentPage = 'cart';
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/marketplace.js') . '"></script>';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head mp-head slim">
  <div class="wrap">
    <p class="kicker"><a href="<?= e(url('marketplace')) ?>">Marketplace</a> › <a href="<?= e(url('cart')) ?>">Panier</a> › Validation</p>
    <h1>Valider ma commande</h1>
    <p class="lead">Indiquez où livrer vos produits : un e-mail de confirmation vous sera envoyé.</p>
  </div>
</section>

<div class="wrap mp-wrap mp-checkout-page">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <div class="mp-co-grid">
    <form class="form mp-form" method="post" action="<?= e(url('cart-checkout')) ?>" data-validate novalidate>
      <?= csrfField() ?>
      <h2>Coordonnées de livraison</h2>
      <div class="row2">
        <label>Nom complet<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" autocomplete="name" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
        <label>E-mail de confirmation<input type="email" name="email" value="<?= e((string) $f('email')) ?>" required data-label="L’e-mail" data-type="email" data-max="120" autocomplete="email" class="<?= $cls('email') ?>"><?= $err('email') ?></label>
      </div>
      <div class="row2">
        <label>Téléphone<input name="phone" value="<?= e((string) $f('phone')) ?>" inputmode="tel" placeholder="22 123 456" required data-label="Le téléphone" data-type="phone" autocomplete="tel" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
        <label>Gouvernorat<select name="region" required data-label="Le gouvernorat" class="<?= $cls('region') ?>"><option value="">— Choisir —</option>
          <?php foreach (OrderController::REGIONS as $r): ?><option <?= $f('region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select><?= $err('region') ?></label>
      </div>
      <label>Adresse<input name="address" value="<?= e((string) $f('address')) ?>" placeholder="N°, rue, quartier" required data-label="L’adresse" data-min="5" data-max="160" autocomplete="street-address" class="<?= $cls('address') ?>"><?= $err('address') ?></label>
      <div class="row2">
        <label>Ville<input name="city" value="<?= e((string) $f('city')) ?>" required data-label="La ville" data-min="2" data-max="60" autocomplete="address-level2" class="<?= $cls('city') ?>"><?= $err('city') ?></label>
        <label>Code postal<input name="postal" value="<?= e((string) $f('postal')) ?>" inputmode="numeric" maxlength="4" required data-label="Le code postal" data-type="number" data-int data-min="4" data-max="4" autocomplete="postal-code" class="<?= $cls('postal') ?>"><?= $err('postal') ?></label>
      </div>
      <label>Note pour le vendeur (facultatif)<textarea name="note" rows="2" maxlength="255" data-label="La note" data-max="255" class="<?= $cls('note') ?>"><?= e((string) $f('note')) ?></textarea><?= $err('note') ?></label>
      <button class="btn btn-green" type="submit">Confirmer la commande</button>
      <a class="btn-link" href="<?= e(url('cart')) ?>">Retour au panier</a>
    </form>

    <aside class="mp-co-sum">
      <h2>Récapitulatif</h2>
      <ul>
        <?php foreach ($items as $it): ?>
          <li><span><?= e($it['name']) ?> <small>× <?= e(qty($it['cart_qty'])) ?> <?= e($it['unit']) ?></small></span><b><?= e(dt($it['line_total'])) ?></b></li>
        <?php endforeach; ?>
      </ul>
      <p class="mp-co-total">Total <b class="mp-grand"><?= e(dt($total)) ?></b></p>
      <p class="mp-hint">Paiement à la livraison. Le vendeur confirmera votre commande.</p>
    </aside>
  </div>
</div>
<?php
require __DIR__ . '/includes/bottom.php';
