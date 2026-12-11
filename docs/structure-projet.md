# Structure du projet (suit l'exemple du cours « mon-projet-activites »)

```
config.php         classe config : config::getConnexion()
models/            1 classe par entité (attributs privés, constructeur, getters, setters)
controllers/       1 contrôleur par entité : addX, getAllXs, getXById, updateX, deleteX (PDO préparé)
views/FrontOffice/ pages publiques
views/BackOffice/  pages d'administration (réservées aux administrateurs)
views/assets/      css, js, img, lib
includes/          init.php (session, sécurité), helpers.php, pages.php, modules.php
database/          schema.sql
```
Le module Utilisateurs est complet et sert de modèle : `users-liste.php`, `user-form.php`, `delete-user.php`,
`UserController.php`, `User.php`. Les autres modules ont leurs classes prêtes et une page de départ (squelette).

## Ajout : mot de passe oublié / changement de mot de passe
- `controllers/PasswordResetController.php` : jeton à usage unique (accès aux données) ; `AccountController::changePassword`.
- `views/FrontOffice/forgot.php`, `reset.php` (pages avec leur logique, comme chez le prof), `account-password.php` (action sans vue, comme `delete-user.php`).
- `includes/helpers.php` : `sendMail`, `smtpSend`, `absoluteUrl`. `storage/mails/` : e-mails gardés quand l'envoi n'est pas configuré (protégé par `.htaccess`).
- `config.local.php` (non versionné, voir `config.local.php.example`) : compte Gmail d'envoi et `APP_URL`.
