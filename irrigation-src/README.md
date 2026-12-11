# Module Irrigation – sources (React + TypeScript)

Le module compilé est déjà fourni : `../views/assets/irrigation/irrigation-app.js` + `irrigation.css`. **Aucune installation n'est nécessaire pour utiliser le site.**
Ce dossier ne sert que si vous voulez modifier le module.

```bash
cd irrigation-src
npm install
npm run build      # régénère ../views/assets/irrigation/irrigation-app.js
```

- `src/lib/irrigation/` : logique métier (moteur de simulation, sécurité, planification, recommandations, assistant). Sans React.
- `src/components/irrigation/` : interface (une « vue » par page).
- `src/shims/site.ts` : relie le module aux URL PHP (`index.php?page=irrigation-...`).
- Les données sont **simulées** et gardées dans le `localStorage` du navigateur (clé `aquintiq.irrigation.v1`) :
  aucun matériel réel (ESP32, pompe) n'est piloté. `src/lib/irrigation/transport.ts` est prêt pour brancher REST/MQTT plus tard.
