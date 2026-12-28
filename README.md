# AQUINTIQ – Smart Agriculture Platform

> One web platform for smarter farming: farms, plots, irrigation, planting plans, marketplace, training, equipment sharing and partners.

Developed as part of the **Integrated Web Project (PIWeb) – 2A5** at **Esprit School of Engineering** (Academic Year 2026–2027).
Tutor: **Imen Hakim**.

## Overview
AQUINTIQ helps small farmers manage their land and water in a more sustainable way. A farmer registers farms and plots, schedules irrigation, plans plantings, sells produce, shares equipment, follows training courses and discovers partners — all in one application, with a Front Office for users and a Back Office for administrators.

Alongside the web platform, the team built an **IoT prototype** (solar-powered LoRa sensor node and a LoRa-GSM gateway). Connecting its readings to the irrigation dashboard is the next step and is not part of this delivery.

## Modules and contributors

| Module | Main features | Author |
|---|---|---|
| Users and authentication | Sign-up, login, roles, account page, password change, **forgot password by e-mail** (one-time link, 1 h) | Ahmed Hech |
| Farms and plots | Farms, plots with interactive map, characteristics, technician accounts per farm | Ahmed Hech |
| Marketplace | Catalogue, cart, delivery form, stock handling, **confirmation e-mail**, **PDF order receipt** (stamp and signature) | Ahmed Kbaier |
| Irrigation | Zones linked to real farms and plots, weekly/one-off schedules, water tank, live watering countdown that stops automatically, history, alerts | Youssef Ben Ounaissa |
| Planting plans | Plans per plot with a task list, progress tracking | Hedi Aoun |
| Training | Courses, enrolment, lessons, questions, reviews | Aziz Zayeni |
| Equipment sharing | List machines, booking requests, accept/refuse, bookings follow-up | Mohamed Taher Aziz Barbar |
| Partners | Public directory, partnership requests approved by the admin, **partners edit their own profile** | Haidar Fouchali |

Each module has its own documentation in [`docs/`](docs) (for example `docs/module-irrigation.md`).

## Tech stack
- **Frontend:** HTML5, CSS3 (custom style sheets based on the AQUINTIQ logo colours), JavaScript, inline SVG icons and charts (no external library)
- **Backend:** PHP 8 (models / controllers / views), MySQL/MariaDB with PDO
- **Tools:** XAMPP, Git/GitHub, built-in mail sender (Gmail SMTP configured in `config.local.php`)

## Architecture
```
config.php            -> class config: config::getConnexion() (PDO MySQL)
models/               -> one class per entity (private attributes, getters, setters, no SQL)
controllers/          -> one controller per entity (add / getAll / getById / update / delete, prepared statements, business rules)
views/FrontOffice/    -> user pages + includes/
views/BackOffice/     -> administration pages + partials/
views/assets/         -> css, js, img, lib
includes/             -> init.php (session, security headers), helpers.php, pages.php (route keys), pdf.php (PDF generator)
database/             -> schema.sql, update-*.sql, seed-*.sql
docs/                 -> documentation of each module
```
Every page is a PHP file that calls its controllers directly; add and edit share the same form page, and `delete-xxx.php` handles deletion.

## Getting started (XAMPP, Windows)
1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Clone the repository into `C:\xampp\htdocs\`:
   ```bash
   git clone https://github.com/yousssefbenounaissa/Esprit-PIweb-2A5-2027-Aquintiq.git
   cd Esprit-PIweb-2A5-2027-Aquintiq
   ```
3. Open `http://localhost/phpmyadmin` → **Import** → `database/schema.sql` (creates the `aquintiq` database, the tables, the roles and a default administrator).
4. Check `config.php` (XAMPP defaults: host `localhost`, database `aquintiq`, user `root`, empty password).
5. Open the site:
   - Front Office: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/`
   - Login / sign-up: `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/views/FrontOffice/login.php`
   - Back Office (administrators only): `http://localhost/Esprit-PIweb-2A5-2027-Aquintiq/views/BackOffice/dashboard.php`

### Demo data (optional)
Import these files in phpMyAdmin, in this order: `seed-marketplace.sql`, `seed-equipements.sql`, `seed-formations.sql`, `seed-plantation.sql`, `seed-partenaires.sql`.
The irrigation module creates its tables and demo zones automatically the first time it is opened.

### Accounts
- **Administrator:** created by `schema.sql` (Ahmed Hech, `hechahmed5@gmail.com`). The password is stored hashed and is given to the evaluators separately.
- New sign-ups are **Farmers** (Agriculteur). Roles: Agriculteur, Technicien, Administrateur, Acheteur (buyer). An admin can change roles in **Back Office → Users**.

### E-mails (password reset, order confirmation)
- **Demo mode:** on your own machine, if no mail is configured, the reset link is displayed directly and every message is also saved in `storage/mails/`.
- **Real sending (Gmail):** copy `config.local.php.example` to `config.local.php` (ignored by Git) and fill in your Gmail address, a Google **app password** and `APP_URL`. Never commit this file.

### Existing database
If the database was imported before a module was added, run the matching `database/update-*.sql` file once (for example `update-marketplace.sql`, `update-partenaires.sql`, `update-irrigation.sql`).

### Without XAMPP
```bash
php -S localhost:8000
```
MySQL must be running with `database/schema.sql` imported.

## Security
- Sessions: `session_regenerate_id(true)` at login, `use_strict_mode`, HttpOnly + SameSite cookies, 30-minute inactivity expiry, logout by POST with CSRF token
- Access control by role: Back Office reserved to administrators (not logged in → login page, wrong role → HTTP 403)
- CSRF token on every POST form, output escaping with `htmlspecialchars`, PDO prepared statements, `password_hash` / `password_verify`
- Password reset: random 64-character token (only its SHA-256 hash is stored), same answer whether the e-mail exists or not, one e-mail per minute and per account
- HTTP headers: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Content-Security-Policy`
- Validation on all forms in JavaScript **and** in PHP (the server side is authoritative)

## Teamwork
The work is split by module and branch, and integrated into `main`. The commit history shows each member's contribution.

## Contributors
- Ahmed Hech
- Ahmed Kbaier
- Youssef Ben Ounaissa
- Hedi Aoun
- Aziz Zayeni
- Mohamed Taher Aziz Barbar
- Haidar Fouchali

## Academic context
Developed at **Esprit School of Engineering – Tunisia** · PIWeb 2A5 · 2026–2027

## Acknowledgments
Thanks to our tutor Imen Hakim and to the Esprit School of Engineering teaching staff for their guidance and support.
