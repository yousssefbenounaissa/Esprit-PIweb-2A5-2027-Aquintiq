<?php
// Reçu PDF d'une commande : accessible à l'acheteur, au vendeur du produit et à l'administrateur. ?dl=1 force le téléchargement.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

$me = requireAuth();
try { $o = (new OrderController())->getReceiptData((int) ($_GET['id'] ?? 0)); }
catch (PDOException $e) { flash('err', 'Base de données indisponible.'); redirect('marketplace-mine'); }
if (!$o) notFound();
$isAdmin = ($me['role'] ?? '') === 'Administrateur';
if (!$isAdmin && (int) $o['buyer_id'] !== (int) $me['id'] && (int) $o['seller_id'] !== (int) $me['id']) forbidden();
$pdf = (new OrderController())->buildReceiptPdf($o);
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['dl']) ? 'attachment' : 'inline') . '; filename="recu-commande-' . (int) $o['id'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('X-Content-Type-Options: nosniff');
echo $pdf;
