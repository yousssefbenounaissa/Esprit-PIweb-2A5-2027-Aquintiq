# AQUINTIQ – Smart Agriculture Platform

## Overview
This project was developed as part of the **Projet Intégré Web (PIWeb) – 2A5 Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).
AQUINTIQ is a web platform linked to a solar-powered smart irrigation prototype (ESP32, soil-moisture sensor, pump, battery, solar panel). It helps small farmers manage plots, irrigation, crops, training and a marketplace with a more sustainable use of water and energy.

## Features
- Front Office: dashboard, plots and farms, irrigation, marketplace, training courses, equipment sharing
- Back Office: users and roles, farms and plots, IoT devices, crops, irrigation settings, statistics
- Role-based access (farmer, technician, administrator)

## Tech Stack
### Frontend
- HTML5, CSS3 (feuilles de style maison, couleurs tirées du logo), JavaScript, icônes et graphiques en SVG intégrés (aucune bibliothèque externe)
### Backend
- PHP 8 (modèles / contrôleurs / vues), MySQL (PDO)

## Architecture
Structure inspirée de l'exemple du cours (`config.php` + `models/` + `controllers/` + `views/`) :
```
config.php            -> classe config : config::getConnexion() (PDO MySQL)
models/               -> Model.php (base) + 1 classe par entité : attributs privés, constructeur, getters, setters (pas de SQL)
controllers/          -> Controller.php (base) + 1 contrôleur par entité : addX, getAllXs, getXById, updateX, deleteX en PDO préparé
views/FrontOffice/    -> pages publiques (index.php, login.php, contact.php, account.php...) + includes/
views/BackOffice/     -> pages d'administration (dashboard.php, users-liste.php, user-form.php, delete-user.php...) + partials/
views/assets/         -> css, js, img, lib
includes/             -> init.php (session, en-têtes de sécurité), helpers.php, pages.php (clé de page => fichier), modules.php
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
- Validation on all forms: JavaScript (`views/assets/js/validate.js`, `login.js`) **and** PHP (server side, always authoritative)

## Getting Started
### With XAMPP (Windows)
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** from the control panel.
2. Clone the repository into `C:\xampp\htdocs\`:
```bash
git clone https://github.com/yousssefbenounaissa/Esprit-PIweb-2A5-2027-Aquintiq.git
cd Esprit-PIweb-2A5-2027-Aquintiq
```
3. Open `http://localhost/phpmyadmin`, go to **Import** and import `database/schema.sql` (creates the `aquintiq` database, the tables and the 3 roles).
4. Check `config.php` (defaults for XAMPP: host `localhost`, db `aquintiq`, user `root`, empty password).
5. Open the site:
   - Front Office: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/` (redirige vers `views/FrontOffice/index.php`)
   - Login / sign up: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/views/FrontOffice/login.php`
   - Back Office (administrators only): `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/views/BackOffice/dashboard.php`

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

- **Changer** : « Mon compte » (`views/FrontOffice/account.php`) → ancien mot de passe + nouveau (8 caractères minimum) + confirmation ; le traitement est dans `account-password.php`.
- **Oublié** : lien « Mot de passe oublié ? » sur la page de connexion → `forgot.php` (saisie de l'e-mail) → e-mail avec un **lien à usage unique valable 1 heure** → `reset.php` (nouveau mot de passe). Le mot de passe actuel n'est jamais envoyé : il est haché (`password_hash`), donc introuvable ; on envoie un lien.
- Sécurité : jeton aléatoire de 64 caractères (seul son hachage SHA-256 est stocké, table `password_reset`), même réponse que l'e-mail existe ou non, un seul e-mail par minute et par compte, CSRF, lien supprimé après usage.
- Base déjà importée : exécuter `database/update-mot-de-passe.sql` une fois.
- Module Fermes & Parcelles (caractéristiques, techniciens) sur une base déjà importée : exécuter `database/update-fermes-parcelles.sql` une fois.
- Module Marketplace sur une base déjà importée : exécuter `database/update-marketplace.sql` une fois.
- Module Partenaires sur une base déjà importée : exécuter `database/update-partenaires.sql` une fois (données de démonstration : `database/seed-partenaires.sql`).
- Module Partage d'équipements : tables déjà dans `schema.sql` (sinon `database/update-equipements.sql`) ; données de démonstration : `database/seed-equipements.sql` (après `seed-marketplace.sql`). Documentation : `docs/module-equipements.md`.
- Module Formations : tables dans `schema.sql` (sinon `database/update-formations.sql`) ; démo : `database/seed-formations.sql`. Documentation : `docs/module-formations.md`.
- Modules Plans de plantation et Irrigation : démo `database/seed-plantation.sql` ; docs `docs/module-plantation.md`, `docs/module-irrigation.md`.
- **Mode démonstration** : sur votre propre machine (XAMPP), si l'envoi d'e-mails n'est pas configuré, la page affiche directement le lien de réinitialisation (jamais pour un visiteur distant). Rien à configurer pour tester.
- **Envoi réel (Gmail)** : copiez `config.local.php.example` en `config.local.php` (ignoré par Git) et remplissez-le : adresse Gmail + **mot de passe d'application Google** (compte Google > Sécurité > validation en 2 étapes > Mots de passe des applications) et `APP_URL` (adresse du dossier du projet).
- Sans configuration, le message est aussi enregistré dans `storage/mails/*.txt` (dossier protégé par `.htaccess`).
