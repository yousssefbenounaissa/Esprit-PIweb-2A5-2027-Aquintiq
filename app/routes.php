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
  'marketplace' => ['ModuleController', 'front'],
  'planting' => ['ModuleController', 'front'],
  'training' => ['ModuleController', 'front'],
<<<<<<< HEAD
  'equipment' => ['EquipmentController', 'index'],        // module Partage d'équipements (vrai CRUD)
=======
  'equipment' => ['ModuleController', 'front'],
>>>>>>> origin/AZIZ-BARBAR
  'login'   => ['AuthController', 'login'],
  'logout'  => ['AuthController', 'logout'],
  'account' => ['AccountController', 'index'],
  // ---------- Back Office ----------
  'dashboard'       => ['DashboardController', 'index'],   // atelier : index.php?page=dashboard
  'admin-dashboard' => ['DashboardController', 'index'],
<<<<<<< HEAD
  'admin-users' => ['UserController', 'index'],
=======
  'admin-users' => ['ModuleController', 'back'],
>>>>>>> origin/AZIZ-BARBAR
  'admin-farms' => ['ModuleController', 'back'],
  'admin-irrigation' => ['ModuleController', 'back'],
  'admin-marketplace' => ['ModuleController', 'back'],
  'admin-planting' => ['ModuleController', 'back'],
  'admin-training' => ['ModuleController', 'back'],
<<<<<<< HEAD
  'admin-equipment' => ['AdminEquipmentController', 'index'],
=======
  'admin-equipment' => ['ModuleController', 'back'],
>>>>>>> origin/AZIZ-BARBAR
];
