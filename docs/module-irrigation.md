# Module Irrigation
Module interactif (React/TypeScript compilé) : `views/assets/irrigation/irrigation-app.js` + `irrigation.css`, sources dans `irrigation-src/` (`npm install && npm run build` pour régénérer).
**Front** (connexion requise) : `irrigation.php` (vue d'ensemble) + `irrigation-control|planning|zones|water|history|alerts|recommendations|settings.php`. **Back** : `irrigation-liste.php?view=…` (Administrateur).
Les capteurs, la pompe, le réservoir et la météo sont **simulés** ; les données restent dans le `localStorage` du navigateur (pas encore de MySQL). La météo/température réelle d'Aziz viendra s'y brancher (`irrigation-src/src/lib/irrigation/weatherService.ts`, `transport.ts` prévu pour REST/MQTT).
Tests : `e2e_irrig_c.py` (26).
