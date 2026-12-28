/* Module Irrigation : confort en plus de validate.js. Le serveur (PHP) refait TOUJOURS les mêmes contrôles.
   - formulaire zone : la liste des parcelles suit la ferme ; choisir une parcelle propose culture, surface et nom ; seuils min < cible < max
   - formulaire programmation : durée <= durée max de la zone ; jours visibles seulement en récurrence hebdomadaire
   - confirmation avant suppression. Ce fichier doit être chargé APRÈS validate.js. */
(function () {
  function show(f, msg) {
    var n = f.parentNode.querySelector('.field-error');
    if (!msg) { if (n) n.remove(); f.classList.remove('invalid'); return; }
    if (!n) { n = document.createElement('span'); n.className = 'field-error'; n.setAttribute('role', 'alert'); f.parentNode.appendChild(n); }
    n.textContent = msg; f.classList.add('invalid');
  }

  /* ---- Zone ---- */
  var zf = document.querySelector('form[data-zone-form]');
  if (zf) {
    var farm = zf.elements['farm_id'], plot = zf.elements['plot_id'], crop = zf.elements['crop_id'], area = zf.elements['area_m2'], name = zf.elements['name'];
    var syncPlots = function () {
      Array.prototype.forEach.call(plot.options, function (o) {
        if (!o.value) return;
        var ok = !farm.value || o.getAttribute('data-farm') === farm.value;
        o.hidden = !ok; o.disabled = !ok;
        if (!ok && o.selected) plot.value = '';
      });
    };
    farm.addEventListener('change', syncPlots); syncPlots();
    plot.addEventListener('change', function () {
      var o = plot.options[plot.selectedIndex]; if (!o || !o.value) return;
      if (o.getAttribute('data-crop') && o.getAttribute('data-crop') !== '0') crop.value = o.getAttribute('data-crop');
      if (!area.value && o.getAttribute('data-area')) area.value = o.getAttribute('data-area');
      if (!name.value) name.value = 'Zone ' + o.getAttribute('data-label');
    });
    var mn = zf.elements['min_moisture'], tg = zf.elements['target_moisture'], mx = zf.elements['max_moisture'];
    var checkThr = function () {
      var a = Number(mn.value), b = Number(tg.value), c = Number(mx.value), ok = true;
      if (mn.value !== '' && tg.value !== '' && a >= b) { show(tg, 'La cible doit dépasser le minimum.'); ok = false; } else show(tg, '');
      if (ok && tg.value !== '' && mx.value !== '' && b >= c) { show(mx, 'Le maximum doit dépasser la cible.'); ok = false; } else if (ok) show(mx, '');
      return ok;
    };
    [mn, tg, mx].forEach(function (f) { f.addEventListener('change', checkThr); });
    zf.addEventListener('submit', function (e) { if (!checkThr()) e.preventDefault(); });
  }

  /* ---- Programmation ---- */
  var sf = document.querySelector('form[data-schedule-form]');
  if (sf) {
    var zone = sf.elements['zone_id'], dur = sf.elements['duration_min'], time = sf.elements['start_time'], rec = sf.elements['recurrence'], days = sf.querySelector('[data-days]');
    var checkDur = function () {
      var o = zone.options[zone.selectedIndex], max = o && o.getAttribute('data-max') ? Number(o.getAttribute('data-max')) : 0, d = Number(dur.value), ok = true;
      if (max && dur.value !== '' && d > max) { show(dur, 'Dépasse la durée maximale de la zone (' + max + ' min).'); ok = false; }
      else if (time.value && dur.value !== '' && Number(time.value.slice(0, 2)) * 60 + Number(time.value.slice(3, 5)) + d > 1440) { show(dur, 'L’arrosage doit se terminer avant minuit.'); ok = false; }
      else show(dur, '');
      return ok;
    };
    var syncDays = function () { days.classList.toggle('dim', rec.value !== 'Hebdomadaire'); };
    [zone, dur, time].forEach(function (f) { f.addEventListener('change', checkDur); });
    rec.addEventListener('change', syncDays); syncDays();
    sf.addEventListener('submit', function (e) {
      if (!checkDur()) { e.preventDefault(); dur.focus(); return; }
      if (rec.value === 'Hebdomadaire' && !days.querySelector('input:checked')) { e.preventDefault(); alert('Choisissez au moins un jour.'); }
    });
  }

  /* ---- Minuteur d'arrosage : compte à rebours en direct ; à 00:00 le serveur termine l'arrosage (arrêt automatique) puis la page se recharge ---- */
  document.querySelectorAll('[data-countdown]').forEach(function (box) {
    var start = Number(box.getAttribute('data-start')), end = Number(box.getAttribute('data-end'));
    var offset = Number(box.getAttribute('data-now')) - Math.floor(Date.now() / 1000);   // décalage horloge serveur / navigateur
    var clock = box.querySelector('.ir-clock'), fill = box.querySelector('.ir-bar span'), finishing = false;
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function settle() {
      var body = new URLSearchParams(); body.set('csrf', box.getAttribute('data-csrf')); body.set('farm', box.getAttribute('data-farm'));
      fetch(box.getAttribute('data-settle'), { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { if (j.running === 0) window.location.reload(); else setTimeout(settle, 2000); })
        .catch(function () { setTimeout(settle, 3000); });
    }
    function tick() {
      var now = Math.floor(Date.now() / 1000) + offset, left = Math.max(0, end - now);
      clock.textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
      fill.style.width = Math.min(100, Math.max(0, (now - start) / Math.max(1, end - start) * 100)) + '%';
      if (left === 0 && !finishing) { finishing = true; clock.textContent = '00:00 – arrêt…'; settle(); }
    }
    tick(); setInterval(tick, 1000);
  });

  /* ---- Confirmation avant suppression ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
})();
