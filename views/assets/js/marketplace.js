// Marketplace : total de la commande recalculé quand la quantité change (formulaire .mp-order : data-price et data-max).
(function () {
  var form = document.querySelector('.mp-order'), q = document.getElementById('qtyInput'), t = document.getElementById('totalOut');
  if (!form || !q || !t) return;
  var price = parseFloat(form.dataset.price) || 0, max = parseInt(form.dataset.max, 10) || 0;
  function fmt(n) { return n.toFixed(3).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' DT'; }
  q.addEventListener('input', function () {
    var v = parseInt(q.value, 10) || 0;
    if (v > max) { v = max; q.value = max; }
    t.textContent = fmt(Math.max(v, 0) * price);
  });
})();

// Photo automatique : pour chaque produit sans photo téléversée, on cherche une photo sur Wikipédia (API REST « résumé de page »,
// la miniature de l'article du produit). Résultat gardé en sessionStorage ; si rien n'est trouvé, l'emoji reste affiché.
(function () {
  var nodes = document.querySelectorAll('.mp-auto-photo[data-photo-name]');
  if (!nodes.length || !window.fetch) return;
  // mot du nom du produit => titre de l'article Wikipédia (fr)
  var TITLES = {
    'pomme de terre': 'Pomme de terre', 'patate': 'Pomme de terre', 'tomate': 'Tomate', 'banane': 'Banane', 'pomme': 'Pomme',
    'orange': 'Orange (fruit)', 'citron': 'Citron', 'fraise': 'Fraise', 'raisin': 'Raisin', 'pasteque': 'Pastèque', 'melon': 'Melon',
    'peche': 'Pêche (fruit)', 'poire': 'Poire', 'carotte': 'Carotte', 'oignon': 'Oignon', 'ail': 'Ail', 'poivron': 'Poivron',
    'piment': 'Piment', 'harissa': 'Harissa', 'concombre': 'Concombre', 'courgette': 'Courgette', 'aubergine': 'Aubergine',
    'salade': 'Laitue', 'laitue': 'Laitue', 'mais': 'Maïs', 'huile': "Huile d'olive", 'olive': 'Olive', 'datte': 'Datte',
    'amande': 'Amande', 'ble': 'Blé', 'orge': 'Orge', 'miel': 'Miel', 'menthe': 'Menthe', 'persil': 'Persil', 'coriandre': 'Coriandre',
    'figue': 'Figue', 'grenade': 'Grenade (fruit)', 'abricot': 'Abricot', 'artichaut': 'Artichaut', 'chou': 'Chou', 'haricot': 'Haricot',
    'lait': 'Lait', 'oeuf': 'Œuf', 'couscous': 'Couscous', 'semoule': 'Semoule', 'noix': 'Noix', 'cerise': 'Cerise', 'mandarine': 'Mandarine',
    'clementine': 'Clémentine', 'kiwi': 'Kiwi', 'ananas': 'Ananas', 'mangue': 'Mangue', 'avocat': 'Avocat (fruit)', 'epinard': 'Épinard',
    'radis': 'Radis', 'navet': 'Navet', 'betterave': 'Betterave', 'celeri': 'Céleri', 'fenouil': 'Fenouil', 'thym': 'Thym', 'romarin': 'Romarin'
  };
  function plain(s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function candidates(name) {
    var n = plain(name), out = [];
    Object.keys(TITLES).sort(function (a, b) { return b.length - a.length; }).forEach(function (k) {
      if ((' ' + n + ' ').indexOf(' ' + k) !== -1 && out.indexOf(TITLES[k]) === -1) out.push(TITLES[k]);
    });
    var t = name.trim(); if (t) out.push(t.charAt(0).toUpperCase() + t.slice(1));
    return out.slice(0, 3);
  }
  function lookup(title) {
    var key = 'mpph:' + title, hit = null;
    try { hit = sessionStorage.getItem(key); } catch (e) {}
    if (hit !== null) return Promise.resolve(hit || null);
    return fetch('https://fr.wikipedia.org/api/rest_v1/page/summary/' + encodeURIComponent(title.replace(/ /g, '_')), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        var src = j && j.type !== 'disambiguation' && j.thumbnail && j.thumbnail.source ? j.thumbnail.source : '';
        try { sessionStorage.setItem(key, src); } catch (e) {}
        return src || null;
      })
      .catch(function () { return null; });
  }
  function find(list) {
    if (!list.length) return Promise.resolve(null);
    return lookup(list[0]).then(function (src) { return src || find(list.slice(1)); });
  }
  nodes.forEach(function (el) {
    find(candidates(el.getAttribute('data-photo-name'))).then(function (src) {
      if (!src) return;
      var img = new Image();
      img.className = 'mp-photo-img'; img.alt = el.getAttribute('data-photo-name'); img.loading = 'lazy';
      img.onload = function () { el.style.display = 'none'; el.parentNode.insertBefore(img, el); };
      img.src = src;   // si l'image ne charge pas, on garde l'emoji
    });
  });
})();
