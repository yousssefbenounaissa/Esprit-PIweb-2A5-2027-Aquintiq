/* Module Formations — validation côté client + confort d'utilisation.
   Formulaires marqués data-tvalidate. Attributs des champs :
     required, data-label, data-min / data-max (longueur du texte),
     data-int + data-num-min / data-num-max (entier dans un intervalle).
   Le serveur (TrainingController, PHP) refait TOUJOURS les mêmes contrôles : le JS n'est qu'un confort.
   La recherche des formations est faite en SQL (TrainingController), pas dans cette page. */
(function () {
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
      progress.addEventListener('input', function () {
        if (progress.value.trim() === '100' && status.value !== 'Annulé') status.value = 'Terminé';
      });
    }

    form.addEventListener('submit', function (e) {
      var first = null;
      fields.forEach(function (f) { var m = check(f); showError(f, m); if (m && !first) first = f; });
      if (isEnrollment && !first && status.value === 'Terminé' && progress.value.trim() !== '100') {
        showError(progress, 'Une formation « Terminé » doit être à 100 %.'); first = progress;
      }
      if (first) { e.preventDefault(); first.focus(); }
    });
  });

  /* Confirmation avant suppression / annulation */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  /* Ouvrir le détail complet depuis la carte ou le tableau « Mes formations ». */
  function openCourse(id) {
    var dialog = document.getElementById(id);
    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
  }
  function bindCourseDetails(root) {
    root.querySelectorAll('.tr-card-click').forEach(function (card) {
      card.addEventListener('click', function (event) {
        if (event.target.closest('a,button,form,input,select,textarea,label')) return;
        openCourse(card.getAttribute('data-detail'));
      });
      card.addEventListener('keydown', function (event) {
        if ((event.key === 'Enter' || event.key === ' ') && event.target === card) {
          event.preventDefault(); openCourse(card.getAttribute('data-detail'));
        }
      });
    });
    root.querySelectorAll('[data-open-course]').forEach(function (button) {
      button.addEventListener('click', function (event) {
        event.stopPropagation(); openCourse(button.getAttribute('data-open-course'));
      });
    });
    root.querySelectorAll('.tr-dialog').forEach(function (dialog) {
      var close = dialog.querySelector('.tr-dialog-close');
      if (close) close.addEventListener('click', function () { dialog.close(); });
      dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
    });
  }
  bindCourseDetails(document);
  var chatCourseId = parseInt(new URLSearchParams(window.location.search).get('chat_course') || '0', 10);
  if (chatCourseId > 0) openCourse('course-dialog-' + chatCourseId);

  /* Update the SQL-backed catalogue with fetch so the page itself stays in place. */
  var searchForm = document.getElementById('trSearchForm');
  var searchStatus = document.getElementById('trSearchStatus');
  function updateResetVisibility() {
    if (!searchForm) return;
    var hasValue = Array.from(searchForm.querySelectorAll('[name="q"],[name="level"],[name="max_h"],[name="open"]'))
      .some(function (field) { return field.type === 'checkbox' ? field.checked : field.value.trim() !== ''; });
    var reset = searchForm.querySelector('[data-reset-search]');
    if (reset) reset.hidden = !hasValue;
  }
  function runSearch(pushHistory) {
    if (!searchForm || !window.fetch || !window.history.pushState) return;
    var params = new URLSearchParams(new FormData(searchForm));
    Array.from(params.keys()).forEach(function (key) { if (!params.get(key)) params.delete(key); });
    var pageUrl = new URL(searchForm.action, window.location.href);
    pageUrl.search = params.toString();
    var fetchUrl = new URL(pageUrl.toString());
    fetchUrl.searchParams.set('ajax', 'catalogue');
    if (searchStatus) { searchStatus.hidden = false; searchStatus.textContent = 'Recherche en cours…'; }
    fetch(fetchUrl.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (response) { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
      .then(function (data) {
        var current = document.getElementById('training-fragment');
        if (!current || typeof data.html !== 'string') throw new Error('Réponse catalogue invalide');
        var holder = document.createElement('div'); holder.innerHTML = data.html;
        var next = holder.querySelector('#training-fragment');
        if (!next) throw new Error('Catalogue introuvable');
        current.replaceWith(next);
        bindCourseDetails(next);
        if (pushHistory) window.history.pushState({ trainingSearch: true }, '', pageUrl.toString());
        if (searchStatus) { searchStatus.hidden = true; searchStatus.textContent = ''; }
      })
      .catch(function () {
        if (searchStatus) { searchStatus.hidden = false; searchStatus.textContent = 'La recherche n’a pas abouti. Vérifiez la connexion et réessayez.'; }
      });
  }
  if (searchForm) {
    searchForm.addEventListener('submit', function (event) { event.preventDefault(); runSearch(true); });
    searchForm.addEventListener('input', updateResetVisibility);
    searchForm.addEventListener('change', updateResetVisibility);
    var resetButton = searchForm.querySelector('[data-reset-search]');
    if (resetButton) resetButton.addEventListener('click', function () {
      searchForm.querySelector('[name="q"]').value = '';
      searchForm.querySelector('[name="level"]').value = '';
      searchForm.querySelector('[name="max_h"]').value = '';
      searchForm.querySelector('[name="open"]').checked = false;
      updateResetVisibility(); runSearch(true);
    });
    window.addEventListener('popstate', function () {
      var query = new URLSearchParams(window.location.search);
      searchForm.querySelector('[name="q"]').value = query.get('q') || '';
      searchForm.querySelector('[name="level"]').value = query.get('level') || '';
      searchForm.querySelector('[name="max_h"]').value = query.get('max_h') || '';
      searchForm.querySelector('[name="open"]').checked = query.get('open') === '1';
      updateResetVisibility(); runSearch(false);
    });
    document.addEventListener('click', function (event) {
      var launch = event.target.closest('a.tr-run-search');
      if (!launch) return;
      event.preventDefault();
      var query = new URL(launch.href, window.location.href).searchParams;
      searchForm.querySelector('[name="q"]').value = query.get('q') || '';
      searchForm.querySelector('[name="level"]').value = query.get('level') || '';
      searchForm.querySelector('[name="max_h"]').value = query.get('max_h') || '';
      searchForm.querySelector('[name="open"]').checked = query.get('open') === '1';
      updateResetVisibility(); runSearch(true);
    });
  }

})();
