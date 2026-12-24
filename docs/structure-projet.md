# Architecture du projet (atelier « Template Integration » + atelier Sécurité + exemple du cours)

```
index.php              point d'entrée unique : index.php?page=<clé> → appelle le contrôleur désigné par app/routes.php
config.php             classe config : config::getConnexion()
app/
  helpers.php          fonctions utilitaires (url, asset, CSRF, flash, rôles…)
  routes.php           table des routes : clé de page => [Contrôleur, méthode, arguments]
  init.php             session durcie, en-têtes de sécurité, expiration
  modules.php          descriptions des modules
  Controllers/         Controller.php (base : db() et render()) + contrôleurs de pages (Home, About, Contact, Dashboard, Module, Auth, Account, Error)
                       + 1 contrôleur CRUD par entité (UserController, FarmController…) qui porte aussi les pages de son module
  Models/              Model.php (base) + 1 entité par table (attributs privés, getters/setters, fromArray)
  Views/
    assets/            css, fonts, images, js, lib, scss
    layout.php         mise en page Back Office  (partials : head, sidebar, header, footer, scripts)
    layout_front.php   mise en page Front Office (includes : head, spinner, navbar, footer, scripts)
    pages/             vues = HTML uniquement (aucun require, aucune requête) ; les données viennent du contrôleur
database/              schema.sql
uploads/               photos de profil
```
Fonctionnement : `index.php?page=admin-users` → `routes.php` → `UserController::index()` prépare les données
(`requireRole`, lecture en base, traitement du POST) → `$this->render('users-liste', get_defined_vars(), null, 'back')`
→ la vue `users-liste.php` est capturée dans `$content` → `layout.php` assemble head + sidebar + header + `$content` + footer + scripts.
Les fichiers PHP de `app/` ne sont jamais appelés directement (`app/.htaccess`).
