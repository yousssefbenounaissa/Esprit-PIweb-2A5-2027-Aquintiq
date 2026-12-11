/* Module Formations — validation côté client (formulaires marqués data-tvalidate) et confirmation avant suppression.
   Attributs des champs : required, data-label, data-min / data-max (longueur du texte),
                          data-int + data-num-min / data-num-max (entier dans un intervalle).
   Le serveur (PHP : controllers/*Controller.php) refait TOUJOURS les mêmes contrôles : le JavaScript n'est qu'un confort. */
(function () {
  'use strict';
  function showError(f, msg) {
    var n = f.parentNode.querySelector('.field-error');
    if (!msg) { if (n) n.remove(); f.classList.remove('invalid'); return; }
    if (!n) { n = document.createElement('span'); n.className = 'field-error'; n.setAttribute('role', 'alert'); f.parentNode.appendChild(n); }
    n.textContent = msg; f.classList.add('invalid');
  }
  function check(f) {
    var v = f.value.trim(), label = f.getAttribute('data-label') || f.name;
    if (f.hasAttribute('required') && v === '') return label + ' est obligatoire.';
    if (v === '') return '';
    var min = parseInt(f.getAttribute('data-min') || '0', 10), max = parseInt(f.getAttribute('data-max') || '0', 10);
    if (min && v.length < min) return label + ' : au moins ' + min + ' caractères.';
    if (max && v.length > max) return label + ' : ' + max + ' caractères maximum.';
    if (f.hasAttribute('data-int')) {
      if (!/^\d+$/.test(v)) return label + ' doit être un nombre entier.';
      var n = parseInt(v, 10), lo = f.getAttribute('data-num-min'), hi = f.getAttribute('data-num-max');
      if (lo !== null && n < +lo) return label + ' : minimum ' + lo + '.';
      if (hi !== null && n > +hi) return label + ' : maximum ' + hi + '.';
    }
    return '';
  }
  document.querySelectorAll('form[data-tvalidate]').forEach(function (form) {
    form.setAttribute('novalidate', '');
    var fields = form.querySelectorAll('input[data-label],textarea[data-label],select[data-label]');
    var status = form.querySelector('[name=status]'), progress = form.querySelector('[name=progress]');
    var isEnrollment = !!(status && progress);
    fields.forEach(function (f) { f.addEventListener('blur', function () { showError(f, check(f)); }); });
    if (isEnrollment) {   // règle I4 : 100 % => « Terminé » (sauf Annulé)
      progress.addEventListener('input', function () { if (progress.value.trim() === '100' && status.value !== 'Annulé') status.value = 'Terminé'; });
    }
    form.addEventListener('submit', function (e) {
      var first = null;
      fields.forEach(function (f) { var m = check(f); showError(f, m); if (m && !first) first = f; });
      if (isEnrollment && !first && status.value === 'Terminé' && progress.value.trim() !== '100') { showError(progress, 'Une formation « Terminé » doit être à 100 %.'); first = progress; }
      if (first) { e.preventDefault(); first.focus(); }
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
})();
