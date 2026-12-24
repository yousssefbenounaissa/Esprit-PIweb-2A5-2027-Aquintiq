# AQUINTIQ – Smart Agriculture Platform

## Overview
This project was developed as part of the **Projet Intégré Web (PIWeb) – 2A5 Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).
AQUINTIQ is a web platform linked to a solar-powered smart irrigation prototype (ESP32, soil-moisture sensor, pump, battery, solar panel). It helps small farmers manage plots, irrigation, crops, training and a marketplace with a more sustainable use of water and energy.

## Features
- Front Office: dashboard, plots and farms, irrigation, marketplace, training courses, equipment sharing
- Back Office: users and roles, farms and plots, IoT devices, crops, irrigation settings, statistics
- Partners: public partnership requests, secure request editing, Admin approval/rejection, and detailed partner profiles
- Role-based access (farmer, technician, administrator)

## Tech Stack
### Frontend
- HTML5, CSS3 (feuilles de style maison, couleurs tirées du logo), JavaScript, icônes et graphiques en SVG intégrés (aucune bibliothèque externe)
### Backend
- PHP 8 (modèles / contrôleurs / vues), MySQL (PDO)

## Architecture
Architecture de l'atelier « Template Integration » (MVC, `app/`, point d'entrée unique `index.php`) :

```
index.php              -> point d'entrée : index.php?page=<clé> (clés dans app/routes.php)
config.php             -> classe config : config::getConnexion() (PDO)
app/Models/            -> Model.php + 1 classe par entité : attributs privés, constructeur, getters, setters, fromArray (pas de SQL)
app/Controllers/       -> Controller.php + 1 contrôleur par entité : addX, getAllXs, getXById, updateX, deleteX en PDO préparé
app/Views/pages/       -> vues en HTML pur (Front : index, login, contact, account... / Back : dashboard, users-liste, user-form...) ; la logique est dans les contrôleurs
app/Views/includes/    -> composants communs du Front Office (head, spinner, navbar, footer, scripts)
app/Views/layout.php      -> mise en page Back Office
app/Views/partials/    -> composants communs du Back Office (head, sidebar, header, footer, scripts)
app/Views/assets/      -> css, fonts, images, js, lib, scss
app/helpers.php, app/routes.php, app/init.php, app/modules.php
database/schema.sql   -> base MySQL
```
Chaque page est un fichier PHP qui appelle directement ses contrôleurs, comme dans l'exemple (formulaire d'ajout et de modification dans la même page, `delete-xxx.php` pour la suppression).

## Contributors
- Ahmed Hech
- Ahmed Kbaier
- Youssef Ben Ounaissa
- Hedi Aoun
- Aziz Zayeni
- Mohamed Taher Aziz Barbar
- Haidar Fouchali

## Academic Context
Developed at **Esprit School of Engineering – Tunisia**
PIWeb 2A5 | 2026–2027

## Security
- Sessions: `session_regenerate_id(true)` at login, `use_strict_mode`, HttpOnly + SameSite cookies, 30-minute inactivity expiry, logout by POST + CSRF token (PHPSESSID cookie deleted)
- Access control: the whole Back Office requires a logged-in **Administrateur** (not logged in → redirect to login, wrong role → HTTP 403)
- CSRF token on every POST form, `htmlspecialchars` on every output, PDO prepared statements (`ATTR_EMULATE_PREPARES = false`), `password_hash` / `password_verify`
- HTTP headers: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Content-Security-Policy`
- Validation on all forms: JavaScript (`app/Views/assets/js/validate.js`, `login.js`) **and** PHP (server side, always authoritative)

## Getting Started
### With XAMPP (Windows)
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** from the control panel.
2. Clone the repository into `C:\xampp\htdocs\`:
```bash
git clone https://github.com/yousssefbenounaissa/Esprit-PIweb-2A5-2027-Aquintiq.git
cd Esprit-PIweb-2A5-2027-Aquintiq
```
3. Open `http://localhost/phpmyadmin`, go to **Import** and import `database/schema.sql` (creates the `aquintiq` database, the tables and the 3 roles).
4. Import `database/upgrade_partner_requests.sql` in the same database to activate the Front Office partner-request form and the Admin approval/rejection workflow.
5. Check `config.php` (defaults for XAMPP: host `localhost`, db `aquintiq`, user `root`, empty password).
5. Open the site:
   - Front Office: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/` (accueil)
   - Login / sign up: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/index.php?page=login`
   - Back Office (administrators only): `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/index.php?page=admin-dashboard`

### Administrator account
`database/schema.sql` creates a default administrator (Ahmed Hech, `hechahmed5@gmail.com`; the password is stored hashed). If the database already exists, run `database/seed_admin.sql` in phpMyAdmin.

Other administrators: new sign-ups are always **Agriculteur**. Sign up once, then in phpMyAdmin open table `user` and set that account's `role_id` to `3` (Administrateur). From then on, admins manage users and roles in **Back Office → Utilisateurs**.

### Without XAMPP (PHP built-in server)
```bash
php -S localhost:8000
# http://localhost:8000/
```
(MySQL must still be running with `database/schema.sql` imported.)

## Acknowledgments
Thanks to the Esprit School of Engineering teaching staff for their guidance.

## Mot de passe : changer, oublié

- **Changer** : page « Mon compte » (`index.php?page=account`) → ancien mot de passe + nouveau (8 caractères minimum) + confirmation.
- **Oublié** : lien « Mot de passe oublié ? » sur la page de connexion → `forgot` (saisie de l'e-mail) → e-mail avec un **lien à usage unique valable 1 heure** → `reset` (nouveau mot de passe). Le mot de passe actuel n'est jamais envoyé : il est haché (`password_hash`), donc introuvable ; on envoie un lien.
- Sécurité : jeton aléatoire de 64 caractères (seul son hachage SHA-256 est stocké, table `password_reset`), même réponse que l'e-mail existe ou non, un seul e-mail par minute et par compte, CSRF, ancien lien supprimé après usage.
- Base déjà importée : exécuter `database/update-mot-de-passe.sql` une fois.
- **Mode démonstration** : sur votre propre machine (XAMPP), si l'envoi d'e-mails n'est pas configuré, la page affiche directement le lien de réinitialisation (jamais pour un visiteur distant). Rien à configurer pour tester.
- **Envoi réel des e-mails (Gmail)** : le projet contient un envoi SMTP intégré, aucune configuration de XAMPP n'est nécessaire. Copiez `config.local.php.example` en `config.local.php` (ignoré par Git) et remplissez-le, ou décommentez les lignes `MAIL_SMTP_*` de `config.php` et mettez votre adresse Gmail et un **mot de passe d'application Google** (compte Google > Sécurité > activer la validation en 2 étapes > « Mots de passe des applications »). Décommentez aussi `APP_URL` (adresse de votre site) pour que le lien de l'e-mail soit correct.
- **Sans configuration** : le message n'est pas perdu, il est enregistré dans `app/storage/mails/*.txt` (dossier protégé par `.htaccess`) : ouvrez le fichier pour copier le lien (pratique pour une démonstration).


## Correctif du module Partenaires
Si le formulaire Front Office affiche une erreur d'envoi ou si le Back Office affiche une erreur de lecture,
importez `database/fix_partner_module.sql` dans phpMyAdmin, après avoir sélectionné la base `aquintiq`.
Cette migration crée `partner_request` si elle manque et ajoute `description` / `advantages` si nécessaire.
Le JavaScript des fiches partenaires est également chargé sur la page Front Office : le bouton
« Voir les coordonnées » ouvre maintenant la fiche détaillée.
