# Module Fermes & Parcelles (Ahmed Hech)

**Auteur :** Ahmed Hech
**Branche :** Ahmed-Hech

## Fichiers du module
- `models/Farm.php`, `models/Plot.php` : entités (attributs privés, constructeur, getters/setters).
- `controllers/FarmController.php`, `controllers/PlotController.php` : SQL (add / getAll / getById / update / delete) + jointures + `validate()` + règles métier.
- `views/BackOffice/farms-liste.php`, `farm-form.php`, `delete-farm.php` : CRUD des fermes.
- `views/BackOffice/plots-liste.php`, `plot-form.php`, `delete-plot.php` : CRUD des parcelles (filtre par ferme).
- `views/FrontOffice/farms.php` : chacun voit ses fermes et leurs parcelles (lecture).
- `includes/pages.php` : clés `admin-farms`, `admin-farm-form`, `admin-farm-delete`, `admin-plots`, `admin-plot-form`, `admin-plot-delete`.
- `views/assets/js/validate.js` : ajout de `data-type="number"` (bornes `data-minval` / `data-maxval`, `data-int`).
- `database/schema.sql` : cultures d'exemple (table `crop`).

## Comment ça marche
- Même schéma que l'exemple du cours : la page de liste appelle `getFarmsWithDetails()`, le formulaire sert à l'ajout **et** à la modification (`?id=`), la suppression passe par `delete-farm.php` (POST + jeton CSRF).
- Validation **JavaScript** (`data-validate` + `validate.js`) puis **PHP** (`FarmController::validate()` / `PlotController::validate()`), toujours refaite côté serveur.
- Après un POST réussi : redirection + message flash (POST → Redirect → GET).

## Règles métier
- Le propriétaire d'une ferme doit être un **Agriculteur** ; le technicien (facultatif) doit avoir le rôle **Technicien**.
- Un propriétaire ne peut pas avoir deux fermes du même nom (sans tenir compte des majuscules).
- La **somme des surfaces des parcelles** ne peut pas dépasser la **superficie de la ferme** ; on ne peut pas non plus réduire la superficie d'une ferme sous la somme de ses parcelles.
- Deux parcelles d'une même ferme ne peuvent pas porter le même nom.
- Humidité du sol : entier de 0 à 100 ; sous 30 %, le Back Office signale « Sol sec ».
- On ne peut pas supprimer une ferme qui contient encore des parcelles.
- Front Office : un agriculteur voit ses fermes, un technicien voit celles qui lui sont affectées, un administrateur voit tout. Les visiteurs sont redirigés vers la connexion.

## Questions probables à la validation
- Pourquoi la suppression d'une ferme est-elle refusée si elle a des parcelles ?
- Où est le SQL ? Pourquoi dans les contrôleurs et pas dans les pages ?
- Pourquoi valider en JavaScript **et** en PHP ?
- Comment évite-t-on l'injection SQL ? (requêtes préparées, paramètres nommés)

## Ma part de travail et l'usage de l'IA
_À compléter : ce que j'ai fait, ce que l'IA a proposé, ce que j'ai relu, corrigé ou adapté._

## Espace de l'agriculteur (Front Office) — ajouté

Un **agriculteur** gère lui-même ses fermes et leurs parcelles, sans passer par l'administrateur.

| Page (`index.php?page=`) | Contrôleur::méthode | Rôle |
|---|---|---|
| `farms` | `FarmController::front` | Mes fermes (cartes avec jauge de surface répartie) ; Technicien : fermes affectées ; Admin : toutes |
| `farm&id=3` | `FarmController::show` | Détail : caractéristiques, surface libre, tableau des parcelles |
| `farm-form` / `farm-form&id=3` | `FarmController::frontForm` | Ajouter / modifier SA ferme |
| `farm-delete` (POST) | `FarmController::frontDelete` | Supprimer sa ferme (refusé s'il reste des parcelles) |
| `plot-form&farm=3` / `plot-form&id=7` | `PlotController::frontForm` | Ajouter / modifier une parcelle de SA ferme |
| `plot-delete` (POST) | `PlotController::frontDelete` | Supprimer une parcelle de sa ferme |

### Caractéristiques ajoutées
- **Ferme** : `water_source` (Puits, Forage, Réseau SONEDE, Barrage / oued, Eau de pluie), `description` (≤ 255).
- **Parcelle** : `soil_type` (Argileux, Sableux, Limoneux, Calcaire, Mixte), `irrigation_type` (Goutte-à-goutte, Aspersion, Gravitaire, Manuel), `ph` (0 à 14), `planting_date` (date valide), `notes` (≤ 255), en plus de la culture, de la surface et de l'humidité du sol.
- Base déjà importée ? Exécuter une fois `database/update-fermes-parcelles.sql`.

### Règles de sécurité et de gestion
- Le propriétaire d'une ferme créée côté Front est **toujours l'agriculteur connecté** (champ ignoré dans le POST) ; le technicien est affecté par l'administrateur et conservé à la modification.
- `canView` / `canManage` : un agriculteur ne voit et ne modifie que ses fermes (sinon page 403) ; le technicien affecté est en **lecture seule** ; l'administrateur passe par le Back Office.
- Suppressions en POST + jeton CSRF ; formulaires validés en JavaScript puis en PHP (mêmes règles) ; requêtes préparées.
- Somme des parcelles ≤ superficie de la ferme ; nom de ferme unique par propriétaire ; nom de parcelle unique par ferme.

### Techniciens de la ferme (ajoutés par l'agriculteur)
Sur la page d'une ferme, l'agriculteur saisit l'**e-mail** du technicien, son nom (facultatif) et **le mot de passe qu'il choisit** : le compte est créé avec le rôle Technicien (mot de passe haché avec `password_hash`) et lié à la ferme (table `farm_technician`). Le technicien se connecte ensuite avec cet e-mail et ce mot de passe et voit la ferme en lecture seule.
- E-mail déjà connu d'un technicien : il est simplement ajouté à la ferme. E-mail d'un autre type de compte : refusé.
- « Retirer » supprime le lien, pas le compte. Seul le propriétaire (agriculteur) peut ajouter ou retirer. Routes : `farm-tech-add`, `farm-tech-remove` (POST + CSRF).
- Base déjà importée : exécuter la dernière partie de `database/update-fermes-parcelles.sql` (création de `farm_technician`).
