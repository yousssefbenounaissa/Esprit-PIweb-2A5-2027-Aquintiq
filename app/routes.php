<?php
// Atelier étape 11 : une page = une clé => [Contrôleur, méthode]
return [
  // ---------- Front Office ----------
  'home'    => ['HomeController', 'index'],
  'about'   => ['AboutController', 'index'],
  'contact' => ['ContactController', 'index'],
  '404'     => ['HomeController', 'notFound'],
  'farms' => ['ModuleController', 'front'],
  'irrigation' => ['ModuleController', 'front'],
  'marketplace' => ['MarketplaceController', 'index'],
  'marketplace-product' => ['MarketplaceController', 'product'],
  'marketplace-sell' => ['MarketplaceController', 'sell'],
  'marketplace-mine' => ['MarketplaceController', 'mine'],
  'planting' => ['ModuleController', 'front'],
  'training' => ['ModuleController', 'front'],
  'equipment' => ['ModuleController', 'front'],
  'login'   => ['AuthController', 'login'],
  'logout'  => ['AuthController', 'logout'],
  'account' => ['AccountController', 'index'],
  // ---------- Back Office ----------
  'dashboard'       => ['DashboardController', 'index'],   // atelier : index.php?page=dashboard
  'admin-dashboard' => ['DashboardController', 'index'],
  'admin-users' => ['ModuleController', 'back'],
  'admin-farms' => ['ModuleController', 'back'],
  'admin-irrigation' => ['ModuleController', 'back'],
  'admin-marketplace' => ['AdminMarketplaceController', 'index'],
  'admin-planting' => ['ModuleController', 'back'],
  'admin-training' => ['ModuleController', 'back'],
  'admin-equipment' => ['ModuleController', 'back'],
];
