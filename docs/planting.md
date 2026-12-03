# Module Plans de plantation — Hedi Aoun

## Ce que fait le module
Un **plan de plantation** dit : sur telle **ferme**, on plante telle **culture**, pendant telle **saison**, de telle date à telle date.
Chaque plan a des **tâches** (préparer le sol, semer, installer le goutte-à-goutte…) avec une échéance et un état (terminée ou non).

- Back Office (`index.php?page=admin-planting`) : CRUD complet des plans et des tâches, réservé à l'administrateur.
- Front Office (`index.php?page=planting`) : liste en lecture des plans de ses propres fermes (l'administrateur voit tout), avec l'avancement.

## Fichiers
| Fichier | Rôle |
|---|---|
| `app/Controllers/AdminPlantingController.php` | CRUD Back Office, validation PHP, règles métier, CSRF |
| `app/Controllers/PlantingController.php` | page Front Office (lecture, connexion obligatoire) |
| `app/Models/PlantingPlan.php` | table `planting_plan` + liste avec jointures + test de chevauchement |
| `app/Models/PlanTask.php` | table `plan_task` + liste avec jointures + test de titre unique |
| `BackOffice/pages/planting.php` | formulaires et tableaux Back Office |
| `FrontOffice/pages/planting.php` | page Front Office |
| `assets/js/planting.js` | validation JavaScript (dates) + confirmation de suppression |
| `app/routes.php` | 2 lignes modifiées : `planting` et `admin-planting` |
| `database/planting_test_data.sql` | données de test (cultures, fermes) |

## Validation
- **JavaScript** : `validate.js` (champs obligatoires, longueur) + `planting.js` (date de fin après le début ; échéance dans la période du plan).
- **PHP** : les mêmes contrôles côté serveur (toujours prioritaires), plus l'existence de la ferme, de la culture et du plan, et la saison dans la liste.

## Règles métier
1. La date de fin d'un plan doit être après la date de début.
2. Pas deux plans qui se chevauchent pour la même ferme et la même culture.
3. En modifiant les dates d'un plan, aucune tâche existante ne doit sortir de la période.
4. L'échéance d'une tâche doit être dans la période de son plan.
5. Le titre d'une tâche est unique dans un même plan.
6. L'avancement d'un plan (tâches terminées / total) est calculé automatiquement.
7. Supprimer un plan supprime ses tâches (`ON DELETE CASCADE`).

## Sécurité
- Back Office réservé à l'administrateur : `requireRole('Administrateur')` (403 sinon).
- Jeton CSRF sur tous les formulaires POST (`csrfField()` / `csrfValid()`).
- Requêtes préparées PDO, `e()` sur toutes les sorties.
- POST → Redirect → GET, messages `flash`.

## Usage de l'IA
J'ai utilisé Claude (Anthropic) pour analyser la structure du projet et générer une première version du code du module en suivant le modèle du CRUD utilisateurs (`UserController`).
J'ai ensuite relu le code, testé les formulaires (cas valides et invalides, avec et sans compte administrateur) et adapté ce qui devait l'être.


