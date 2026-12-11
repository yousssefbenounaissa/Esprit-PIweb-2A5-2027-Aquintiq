/* Module Partage d'équipements – validation côté client (formulaires marqués data-eq-validate),
   total estimé d'une réservation, confirmation avant suppression.
   Attributs : required, data-label, data-min, data-max (longueur), data-type="name|money|date",
               data-num-max, data-not-past="AAAA-MM-JJ", data-after="start_date", data-max-days, data-not-owner.
   Le serveur (PHP : app/Models/Equipment.php et Booking.php) refait TOUJOURS les mêmes contrôles. */
(function () {
  'use strict';
  var NAME = /^[\p{L}\p{N} .,'’()\/+-]+$/u, MONEY = /^\d{1,4}([.,]\d{1,3})?$/, DATE = /^\d{4}-\d{2}-\d{2}$/;

  function parseDate(s) {
    if (!DATE.test(s)) return null;
    var p = s.split('-'), d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2]));
    return (d.getUTCMonth() === +p[1] - 1 && d.getUTCDate() === +p[2]) ? d : null;
  }
  function days(a, b) { return Math.round((b - a) / 86400000) + 1; }
  function fmt(n) { return n.toFixed(3).replace('.', ',') + ' DT'; }

  function check(f, form) {
    var v = f.value.trim(), label = f.getAttribute('data-label') || f.name, t = f.getAttribute('data-type');
    var min = +(f.getAttribute('data-min') || 0), max = +(f.getAttribute('data-max') || 0);
    if (f.hasAttribute('required') && v === '') return label + ' est obligatoire.';
    if (v === '') return '';
    if (min && v.length < min) return label + ' : au moins ' + min + ' caractères.';
    if (max && v.length > max) return label + ' : ' + max + ' caractères maximum.';
    if (t === 'name' && !NAME.test(v)) return label + ' : caractères non autorisés.';
    if (t === 'money') {
      if (!MONEY.test(v)) return 'Prix : un nombre positif (ex. 45 ou 12.5).';
      var n = parseFloat(v.replace(',', '.')), nmax = +(f.getAttribute('data-num-max') || 0);
      if (n <= 0 || (nmax && n > nmax)) return 'Prix : entre 0,001 et ' + nmax + ' DT par jour.';
    }
    if (t === 'date') {
      var d = parseDate(v);
      if (!d) return label + ' : date invalide.';
      var today = f.getAttribute('data-not-past');
      if (today && v < today) return 'La date de début ne peut pas être dans le passé.';
      var after = f.getAttribute('data-after');
      if (after) {
        var other = form.querySelector('[name="' + after + '"]'), od = other ? parseDate(other.value.trim()) : null;
        if (od) {
          if (d < od) return 'La date de fin doit être après la date de début.';
          var md = +(f.getAttribute('data-max-days') || 0);
          if (md && days(od, d) > md) return 'Durée maximale : ' + md + ' jours.';
        }
      }
    }
    if (f.hasAttribute('data-not-owner')) {
      var src = form.querySelector('[data-rate-source]'), opt = src ? src.options[src.selectedIndex] : null;
      if (opt && opt.getAttribute('data-owner') === v) return 'Le propriétaire ne peut pas réserver son propre équipement.';
    }
    return '';
  }

  function show(f, msg) {
    var n = f.parentNode.querySelector('.field-error');
    if (!msg) { if (n) n.remove(); f.classList.remove('invalid'); return; }
    if (!n) { n = document.createElement('span'); n.className = 'field-error'; n.setAttribute('role', 'alert'); f.parentNode.appendChild(n); }
    n.textContent = msg; f.classList.add('invalid');
  }

  function rate(form) {
    var src = form.querySelector('[data-rate-source]');
    if (src) { var o = src.options[src.selectedIndex]; return o ? parseFloat(o.getAttribute('data-rate') || '0') : 0; }
    return parseFloat(form.getAttribute('data-rate') || '0');
  }
  function updateTotal(form) {
    var out = form.querySelector('[data-total]');
    if (!out) return;
    var s = form.querySelector('[name="start_date"]'), e = form.querySelector('[name="end_date"]');
    var a = s ? parseDate(s.value) : null, b = e ? parseDate(e.value) : null, r = rate(form);
    if (!a || !b || b < a || !r) { out.textContent = ''; return; }
    var n = days(a, b);
    out.textContent = 'Total estimé : ' + n + ' jour(s) × ' + fmt(r) + ' = ' + fmt(n * r);
  }

  document.querySelectorAll('form[data-eq-validate]').forEach(function (form) {
    var fields = form.querySelectorAll('input[data-label],select[data-label]');
    fields.forEach(function (f) {
      var recheck = function () {
        show(f, check(f, form));
        // si la date de début / l'équipement change, on revérifie les champs qui en dépendent
        form.querySelectorAll('[data-after="' + f.name + '"],[data-not-owner]').forEach(function (dep) {
          if (dep !== f && dep.value) show(dep, check(dep, form));
        });
      };
      f.addEventListener('blur', recheck);
      f.addEventListener('change', recheck);
    });
    form.addEventListener('submit', function (e) {
      var first = null;
      fields.forEach(function (f) { var m = check(f, form); show(f, m); if (m && !first) first = f; });
      if (first) { e.preventDefault(); first.focus(); }
    });
    if (form.hasAttribute('data-booking')) {
      form.addEventListener('input', function () { updateTotal(form); });
      form.addEventListener('change', function () { updateTotal(form); });
      updateTotal(form);
    }
  });

  /* Catalogue : lit les attributs data-status et data-total-booking de chaque carte.
     - affiche « N réservation(s) » (totalBooking)
     - le bouton « Louer » n'existe que si le statut vaut « Disponible » (sinon on le retire) */
  document.querySelectorAll('.eq-card[data-status]').forEach(function (card) {
    var total = parseInt(card.getAttribute('data-total-booking'), 10) || 0;
    var label = card.querySelector('.eq-total-booking');
    if (label) label.textContent = total === 0 ? 'Jamais réservé' : total + (total > 1 ? ' réservations' : ' réservation');
    var btn = card.querySelector('.btn-louer');
    if (btn && card.getAttribute('data-status') !== 'Disponible') btn.remove();
  });

  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
})();
