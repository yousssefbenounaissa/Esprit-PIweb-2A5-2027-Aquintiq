# Module Irrigation (PHP + MySQL)
Entièrement relié à la base de données (plus de `localStorage`, plus de React) ; tout est en français.

## Entités et CRUD (2 entités complètes + 2 de soutien)
| Entité | Table | CRUD |
|---|---|---|
| Zone d'irrigation | `irrigation_zone` | Front : `irrigation-zones.php`, `irrigation-zone-form.php`, `irrigation-zone-delete.php` · Back : `irrigation-liste.php`, `irrigation-zone-form.php`, `delete-irrigation.php` |
| Programmation | `irrigation_schedule` | Front : `irrigation-planning.php`, `irrigation-schedule-form.php`, `-delete`, `-toggle`, `-run` · Back : `irrigation-schedule-form.php` |
| Opération (historique) | `irrigation_operation` | créée par « Arroser » / « Lancer maintenant », clôturée par « Arrêter » ou automatiquement ; consultation filtrée + suppression (Back) |
| Réservoir | `irrigation_tank` | une ligne par ferme : remplir, capacité, débit, niveau minimum |

Fichiers : `models/IrrigationZone.php`, `models/IrrigationSchedule.php`, `controllers/IrrigationZoneController.php`, `IrrigationScheduleController.php`, `IrrigationOperationController.php`, `includes/irrigation.php`, `includes/irrigation-ui.php`, `views/assets/css/irrigation.css`, `views/assets/js/irrigation.js`. SQL : `database/update-irrigation.sql` (les tables se créent aussi toutes seules au premier affichage).

## Lien avec Fermes & Parcelles
Chaque zone appartient à une ferme réelle (`farm`) et peut être liée à une parcelle réelle (`plot`) : la culture, la surface et l'humidité en sont reprises. Le bouton « Créer une zone pour chaque parcelle » (onglet Zones) génère les zones à partir des parcelles de la ferme.

## Accès
Agriculteur (ses fermes), Technicien (fermes qui lui sont affectées), Administrateur (toutes). Acheteur : 403. Toutes les actions : POST + jeton CSRF + redirection.

## Règles métier
- Zone : nom 2–60 unique par ferme ; surface > 0 ; seuils 0–100 avec min < cible < max ; durée max 1–240 min ; parcelle de la même ferme et pas déjà utilisée ; humidité 0–100.
- Programmation : durée ≤ durée max de la zone ; fin avant minuit ; « Hebdomadaire » = au moins un jour ; « Une fois » pas dans le passé ; pas de chevauchement dans la même ferme.
- Arrosage : durée ≤ max ; un seul arrosage à la fois par ferme (une seule pompe) ; réservoir pas vide ; un arrosage planifié exige le niveau minimum ; assez d'eau ; refusé si le sol est déjà trop humide.
- Fin d'arrosage : volume = durée × débit (limité à l'eau restante), le réservoir diminue, l'humidité de la zone augmente (estimation : 6 points par litre/m²).

## Limites (honnêtes)
- Pas de capteur ni de pompe réels : l'humidité est saisie à la main (« Mettre à jour l'humidité mesurée ») puis estimée ; le volume est calculé.
- Pas de tâche planifiée (cron) : une programmation se lance avec « Lancer maintenant » ; les arrosages en cours se terminent automatiquement à l'affichage d'une page.
- La météo n'est pas encore intégrée.
- Données de démonstration créées une fois (`storage/demo-irrigation.done`, non versionné) si aucune zone n'existe.

Tests : 82 vérifications de bout en bout (zones, programmations, arrosage, réservoir, historique, rôles, CSRF, Back Office).
