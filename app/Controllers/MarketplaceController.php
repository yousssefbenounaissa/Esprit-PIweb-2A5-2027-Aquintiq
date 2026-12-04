<?php
namespace App\Controllers;

/** Pages du Marketplace (Front Office). La logique est dans les vues + ProductController / SellerController / OrderController. */
class MarketplaceController extends Controller
{
    protected string $area  = 'front';
    protected string $page  = 'marketplace';      // garde « Marketplace » actif dans le menu pour toutes les sous-pages
    protected string $title = 'Marketplace | AQUINTIQ';

    public function index(): void   { $this->render('marketplace'); }
    public function product(): void { $this->title = 'Produit | Marketplace'; $this->render('marketplace_product'); }
    public function mine(): void    { $this->title = 'Mes produits | Marketplace'; $this->render('marketplace_mine'); }
    public function sell(): void    { $this->title = 'Vendre un produit | Marketplace'; $this->render('marketplace_sell'); }
}
