<?php
namespace App\Controllers;

/** Page Marketplace du Back Office : liste des produits et des commandes. Route : index.php?page=admin-marketplace */
class AdminMarketplaceController extends Controller
{
    protected string $area  = 'back';
    protected string $page  = 'admin-marketplace';
    protected string $title = 'Admin – Marketplace | AQUINTIQ';

    public function index(): void { $this->render('marketplace'); }
}
