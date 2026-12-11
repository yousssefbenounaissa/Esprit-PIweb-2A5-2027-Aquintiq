/* Module Partenaires : fiche détaillée d'un partenaire (Front), recherche/filtre des partenariats (Front), détails d'une demande (Back).
   La validation des formulaires est dans validate.js (attributs data-*). */
document.addEventListener('DOMContentLoaded', function () {
  var open = function (dlg) { if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', 'open'); };
  var close = function (dlg) { if (typeof dlg.close === 'function') dlg.close(); else dlg.removeAttribute('open'); };
  var byId = function (id) { return document.getElementById(id); };
  var put = function (id, value, fallback) { var el = byId(id); if (el) el.textContent = value && String(value).trim() ? value : (fallback || 'Non renseigné'); };
  var link = function (id, value, kind) {
    var el = byId(id); if (!el) return;
    el.textContent = value && String(value).trim() ? value : 'Non renseigné';
    if (kind === 'email' && value) el.href = 'mailto:' + value;
    else if (kind === 'phone' && value) el.href = 'tel:' + value.replace(/[^+0-9]/g, '');
    else if (kind === 'url' && value && /^https?:\/\//i.test(value)) el.href = value;
    else el.removeAttribute('href');
  };
  var wireClose = function (dlg, sel) {
    dlg.querySelectorAll(sel).forEach(function (b) { b.addEventListener('click', function () { close(dlg); }); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) close(dlg); });
  };

  // ----- Fiche d'un partenaire (Front Office) -----
  var dialog = byId('partnerDetailsDialog');
  if (dialog) {
    document.querySelectorAll('.partner-card').forEach(function (card) {
      card.addEventListener('click', function () {
        var d = card.dataset;
        put('partnerDetailName', d.name); put('partnerDetailType', d.type);
        put('partnerDetailDescription', d.description, 'Description non renseignée.'); put('partnerDetailAddress', d.address);
        link('partnerDetailEmail', d.email, 'email'); link('partnerDetailPhone', d.phone, 'phone'); link('partnerDetailUrl', d.url, 'url');
        var urlRow = byId('partnerDetailUrlRow'); if (urlRow) urlRow.hidden = !d.url;
        var wrap = byId('partnerDetailLogoWrap'), logo = byId('partnerDetailLogo');
        if (logo && wrap) { if (d.logo) { logo.src = d.logo; logo.alt = 'Logo ' + (d.name || ''); wrap.hidden = false; } else { logo.removeAttribute('src'); wrap.hidden = true; } }
        var list = byId('partnerDetailAdvantages');
        if (list) {
          list.replaceChildren();
          var items = (d.advantages || '').split(/[\r\n;]+/).map(function (x) { return x.trim(); }).filter(Boolean);
          (items.length ? items : ['Collaboration et échange d’expertise', 'Opportunités de développement']).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; list.appendChild(li); });
        }
        open(dialog);
      });
    });
    wireClose(dialog, '[data-partner-back], .partner-details-close');
  }

  // ----- Recherche + filtre des partenariats (Front Office) -----
  var cards = Array.prototype.slice.call(document.querySelectorAll('.pship-card'));
  var search = byId('pshipSearch'), filter = byId('pshipFilter');
  if (cards.length && search && filter) {
    var boxes = Array.prototype.slice.call(filter.querySelectorAll('input[type=checkbox]')), value = byId('pshipFilterValue'), empty = byId('pshipEmpty');
    var apply = function () {
      var q = search.value.trim().toLowerCase(), checked = boxes.filter(function (b) { return b.checked; }).map(function (b) { return b.value; }), visible = 0;
      cards.forEach(function (c) { var ok = checked.indexOf(c.dataset.status) !== -1 && (!q || c.dataset.search.indexOf(q) !== -1); c.hidden = !ok; if (ok) visible++; });
      if (empty) empty.hidden = visible > 0;
      if (value) value.textContent = checked.length === boxes.length ? 'Tous' : (checked.length ? checked.join(', ') : 'Aucun');
    };
    search.addEventListener('input', apply);
    boxes.forEach(function (b) { b.addEventListener('change', apply); });
    document.addEventListener('click', function (e) { if (!filter.contains(e.target)) filter.open = false; });
    apply();
  }

  // ----- Détails d'une demande (Back Office) -----
  var rd = byId('partnerRequestDetailsDialog');
  if (rd) {
    document.querySelectorAll('[data-request-details]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var d = btn.dataset;
        put('requestDetailName', d.name); put('requestDetailType', d.type); link('requestDetailEmail', d.email, 'email'); link('requestDetailPhone', d.phone, 'phone');
        put('requestDetailAddress', d.address); link('requestDetailUrl', d.url, 'url'); put('requestDetailDate', d.date); put('requestDetailStatus', d.status);
        put('requestDetailMessage', d.message, 'Aucune proposition fournie.');
        open(rd);
      });
    });
    wireClose(rd, '[data-request-close]');
  }
});
