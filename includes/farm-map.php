<?php
// Champ « Localisation » d'une ferme : carte de la Tunisie (Leaflet + OpenStreetMap). Variables attendues : $f (valeur), $err (message d'erreur).
// Clic sur la carte = point choisi ; les champs latitude / longitude se remplissent (et restent modifiables à la main si la carte ne charge pas).
?>
<div class="map-field full">
  <span class="map-label">Localisation de la ferme en Tunisie (facultatif)</span>
  <div id="farm-map" class="farm-map" style="height:380px;max-width:860px" data-lat="<?= e((string) $f('latitude')) ?>" data-lng="<?= e((string) $f('longitude')) ?>" data-lat-min="<?= Farm::LAT_MIN ?>" data-lat-max="<?= Farm::LAT_MAX ?>" data-lng-min="<?= Farm::LNG_MIN ?>" data-lng-max="<?= Farm::LNG_MAX ?>"></div>
  <p class="map-hint" id="farm-map-hint">Cliquez sur la carte pour placer la ferme, ou utilisez votre position.</p>
  <div class="map-inputs">
    <label>Latitude<input name="latitude" id="farm-lat" inputmode="decimal" value="<?= e((string) $f('latitude')) ?>" placeholder="ex. 35.6781"></label>
    <label>Longitude<input name="longitude" id="farm-lng" inputmode="decimal" value="<?= e((string) $f('longitude')) ?>" placeholder="ex. 10.0963"></label>
  </div>
  <div class="map-actions"><button type="button" class="btn-mini" id="farm-locate">Ma position</button> <button type="button" class="btn-mini danger" id="farm-clear">Effacer le point</button></div>
  <?= $err('latitude') ?>
</div>
