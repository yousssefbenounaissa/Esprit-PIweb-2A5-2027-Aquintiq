# Intégration – correspondance avec l'exemple du prof (mon-projet-activites)

| Exemple du prof | Dans AQUINTIQ |
|---|---|
| `config.php` : classe `config`, `getConnexion()` | `config.php` (même classe, même méthode) |
| `models/Activity.php` : attributs privés, constructeur, getters/setters | `models/*.php` : 1 classe par entité (18 entités), même écriture |
| `controllers/ActivityController.php` : `addActivity`, `getAllActivities`, `getActivityById`, `updateActivity`, `deleteActivity` | `controllers/*Controller.php` : `addFarm`, `getAllFarms`, `getFarmById`, `updateFarm`, `deleteFarm`… |
| `views/FrontOffice/*.php`, `views/BackOffice/*.php` | `views/FrontOffice/`, `views/BackOffice/` (chaque page appelle directement ses contrôleurs) |
| `activites-liste.php` / `activite-form.php` / `delete-activite.php` | Modèle à copier : `users-liste.php` / `user-form.php` / `delete-user.php` |
| `views/assets/` | `views/assets/{css,js,img,lib}` |

Ajouts par rapport à l'exemple (atelier Sessions et Sécurité) : `includes/init.php` (session durcie, en-têtes de sécurité, expiration 30 min),
`includes/helpers.php` (CSRF, messages flash, `requireAuth()`, `requireRole()`), suppression en POST + jeton CSRF, validation PHP et JS.

## Pour chaque membre : transformer son module
1. Ouvrez `views/BackOffice/<module>.php` : c'est un squelette (tableaux d'exemple). Les classes de votre module existent déjà : `models/X.php` et `controllers/XController.php`.
2. Créez vos pages sur le modèle du module Utilisateurs : `xxxs-liste.php` (liste), `xxx-form.php` (ajout et modification dans la même page), `delete-xxx.php` (suppression en POST + CSRF).
3. Chaque page commence par `require_once __DIR__ . '/../../includes/init.php';` puis `requireRole('Administrateur')`, et se termine par `partials/bottom.php`.
4. Déclarez vos nouvelles pages dans `includes/pages.php` (clé => fichier), puis utilisez `url('ma-cle')` dans vos liens.
5. Validation sur tous vos formulaires : JavaScript (`data-validate` + `views/assets/js/validate.js`) **et** PHP (méthode `validate()` de votre contrôleur).
6. Importez `database/schema.sql` dans phpMyAdmin.
