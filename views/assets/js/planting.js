/* Back Office – Plans de plantation : contrôles JS en plus de validate.js (qui gère obligatoire / longueur).
   Ici : fin > début (plan) et échéance dans la période du plan (tâche) + confirmation avant suppression.
   Le serveur (PHP) refait TOUJOURS les mêmes contrôles : le JS n'est qu'un confort.
   Ce fichier doit être chargé APRÈS validate.js. */
(function () {
  function show(f, msg) {
    var n = f.parentNode.querySelector('.field-error');
    if (!msg) { if (n) n.remove(); f.classList.remove('invalid'); return; }
    if (!n) { n = document.createElement('span'); n.className = 'field-error'; n.setAttribute('role', 'alert'); f.parentNode.appendChild(n); }
    n.textContent = msg; f.classList.add('invalid');
  }

  /* ---- Formulaire plan : date de fin après date de début ---- */
  var planForm = document.querySelector('form[data-plan-form]');
  if (planForm) {
    var start = planForm.elements['start_date'], end = planForm.elements['end_date'];
    var checkPlan = function () {
      if (!start.value || !end.value) return true;          // « obligatoire » est géré par validate.js
      if (end.value <= start.value) { show(end, 'La date de fin doit être après la date de début.'); return false; }
      show(end, ''); return true;
    };
    start.addEventListener('change', checkPlan);
    end.addEventListener('change', checkPlan);
    planForm.addEventListener('submit', function (e) { if (!checkPlan()) { e.preventDefault(); end.focus(); } });
  }

  /* ---- Formulaire tâche : échéance dans la période du plan choisi ---- */
  var taskForm = document.querySelector('form[data-task-form]');
  if (taskForm) {
    var plan = taskForm.elements['plan_id'], due = taskForm.elements['due_date'];
    var checkTask = function () {
      var opt = plan.options[plan.selectedIndex];
      if (!opt || !opt.value || !due.value) return true;
      var s = opt.getAttribute('data-start'), en = opt.getAttribute('data-end');
      if (s && en && (due.value < s || due.value > en)) {
        show(due, 'L’échéance doit être entre le ' + s + ' et le ' + en + '.'); return false;
      }
      show(due, ''); return true;
    };
    plan.addEventListener('change', checkTask);
    due.addEventListener('change', checkTask);
    taskForm.addEventListener('submit', function (e) { if (!checkTask()) { e.preventDefault(); due.focus(); } });
  }

  /* ---- Front : la liste des parcelles suit la ferme choisie, la culture s'affiche ---- */
  var pf = document.querySelector('form[data-plot-form]');
  if (pf) {
    var farm = pf.elements['farm_id'], plot = pf.elements['plot_id'], info = pf.querySelector('[data-plot-crop]');
    var sync = function () {
      Array.prototype.forEach.call(plot.options, function (o) {
        if (!o.value) return;
        var ok = o.getAttribute('data-farm') === farm.value;
        o.hidden = !ok; o.disabled = !ok;
        if (!ok && o.selected) plot.value = '';
      });
      var sel = plot.options[plot.selectedIndex];
      info.textContent = sel && sel.value ? (sel.getAttribute('data-crop') ? 'Culture : ' + sel.getAttribute('data-crop') : 'Cette parcelle n’a pas de culture.') : '';
    };
    farm.addEventListener('change', sync); plot.addEventListener('change', sync); sync();
  }

  /* ---- Confirmation avant suppression ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
})();
