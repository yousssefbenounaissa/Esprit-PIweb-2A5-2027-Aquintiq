<?php
// Clé de page => [Contrôleur, méthode, arguments]. index.php appelle la méthode du contrôleur, qui prépare les données et affiche la vue. url('clé') s'en sert pour fabriquer tous les liens (menus, redirections, formulaires).
// Quand un membre remplace la page d'un module par son CRUD, il change seulement la ligne de son module.
return [
  // ---------- Front Office ----------
  '404' => ['ErrorController', 'notFound'],
  '403' => ['ErrorController', 'forbidden'],
  'home' => ['HomeController', 'index'],
  'about' => ['AboutController', 'index'],
  'contact' => ['ContactController', 'index'],
  'login' => ['AuthController', 'login'],
  'logout' => ['AuthController', 'logout'],
  'account' => ['AccountController', 'index'],
  'account-password' => ['AccountController', 'password'],
  'forgot' => ['PasswordResetController', 'forgot'],
  'reset' => ['PasswordResetController', 'reset'],
  'farms' => ['ModuleController', 'show', ['farms']],
  'irrigation' => ['ModuleController', 'show', ['irrigation']],
  'marketplace' => ['ModuleController', 'show', ['marketplace']],
  'planting' => ['ModuleController', 'show', ['planting']],
  'training' => ['ModuleController', 'show', ['training']],
  'equipment' => ['ModuleController', 'show', ['equipment']],
  'partners' => ['ModuleController', 'show', ['partners']],
  // ---------- Back Office (administrateurs) ----------
  'admin-dashboard' => ['DashboardController', 'index'],
  'admin-users' => ['UserController', 'index'],
  'admin-user-form' => ['UserController', 'form'],
  'admin-user-delete' => ['UserController', 'delete'],
  'admin-farms' => ['ModuleController', 'admin', ['farms']],
  'admin-irrigation' => ['ModuleController', 'admin', ['irrigation']],
  'admin-marketplace' => ['ModuleController', 'admin', ['marketplace']],
  'admin-planting' => ['ModuleController', 'admin', ['planting']],
  'admin-training' => ['ModuleController', 'admin', ['training']],
  'admin-equipment' => ['ModuleController', 'admin', ['equipment']],
  'admin-partners' => ['ModuleController', 'admin', ['partners']],
];
