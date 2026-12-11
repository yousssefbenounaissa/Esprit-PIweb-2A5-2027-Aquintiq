// Carte de la Tunisie pour les fermes (Leaflet + OpenStreetMap). Deux modes :
//  - formulaire : clic = choisir le point ; remplit #farm-lat / #farm-lng ;
//  - lecture (data-readonly) : affiche seulement le marqueur de la ferme.
(function () {
  var el = document.getElementById('farm-map');
  if (!el) return;
  var hint = document.getElementById('farm-map-hint');
  var latIn = document.getElementById('farm-lat'), lngIn = document.getElementById('farm-lng');
  if (typeof L === 'undefined') {   // Leaflet n'a pas pu se charger (pas d'internet) : on garde les champs à remplir à la main
    el.style.display = 'none';
    if (hint) hint.textContent = 'La carte n’a pas pu se charger (connexion internet requise) : saisissez la latitude et la longitude à la main.';
    return;
  }
  var B = { latMin: +el.dataset.latMin || 30, latMax: +el.dataset.latMax || 37.6, lngMin: +el.dataset.lngMin || 7.3, lngMax: +el.dataset.lngMax || 11.8 };
  var bounds = L.latLngBounds([B.latMin, B.lngMin], [B.latMax, B.lngMax]);
  var readonly = el.hasAttribute('data-readonly');
  var lat = parseFloat(el.dataset.lat), lng = parseFloat(el.dataset.lng);
  var has = !isNaN(lat) && !isNaN(lng);
  var map = L.map(el, { maxBounds: bounds.pad(0.3), minZoom: 5, scrollWheelZoom: readonly ? false : true });
  if (has) map.setView([lat, lng], 12); else map.fitBounds(bounds);   // sans point : toute la Tunisie remplit la carte
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '© OpenStreetMap' }).addTo(map);
  var marker = null;
  function put(a, o, fly) {
    if (!bounds.contains([a, o])) { if (hint) hint.textContent = 'Ce point est en dehors de la Tunisie : choisissez un point dans le pays.'; return; }
    if (marker) marker.setLatLng([a, o]); else marker = L.marker([a, o]).addTo(map);
    if (latIn) { latIn.value = a.toFixed(6); lngIn.value = o.toFixed(6); }
    if (fly) map.setView([a, o], Math.max(map.getZoom(), 12));
    if (hint) hint.textContent = 'Point choisi : ' + a.toFixed(5) + ', ' + o.toFixed(5);
  }
  if (has) { marker = L.marker([lat, lng]).addTo(map); }
  if (readonly) return;
  map.on('click', function (ev) { put(ev.latlng.lat, ev.latlng.lng, false); });
  function fromInputs() {
    var a = parseFloat((latIn.value || '').replace(',', '.')), o = parseFloat((lngIn.value || '').replace(',', '.'));
    if (!isNaN(a) && !isNaN(o)) put(a, o, true);
  }
  latIn.addEventListener('change', fromInputs); lngIn.addEventListener('change', fromInputs);
  document.getElementById('farm-clear').addEventListener('click', function () {
    if (marker) { map.removeLayer(marker); marker = null; }
    latIn.value = ''; lngIn.value = ''; if (hint) hint.textContent = 'Point effacé. Cliquez sur la carte pour en placer un.';
  });
  document.getElementById('farm-locate').addEventListener('click', function () {
    if (!navigator.geolocation) { if (hint) hint.textContent = 'La géolocalisation n’est pas disponible sur ce navigateur.'; return; }
    navigator.geolocation.getCurrentPosition(function (p) { put(p.coords.latitude, p.coords.longitude, true); },
      function () { if (hint) hint.textContent = 'Position refusée ou indisponible : cliquez sur la carte.'; });
  });
})();
