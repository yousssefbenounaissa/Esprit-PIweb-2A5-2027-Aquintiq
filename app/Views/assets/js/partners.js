document.addEventListener('DOMContentLoaded', () => {
  // Contrôle de saisie : messages en rouge sous chaque champ (mêmes règles que le PHP).
  const between = (v, min, max, msg) => (v.length < min || v.length > max ? msg : '');
  const rules = {
    partner_id: v => (v ? '' : 'Choisissez un partenaire.'),
    name: v => between(v, 2, 100, 'Le nom doit contenir entre 2 et 100 caractères.'),
    title: v => between(v, 2, 120, 'Le titre doit contenir entre 2 et 120 caractères.'),
    type: v => (v ? '' : 'Type obligatoire.'),
    email: v => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Adresse e-mail invalide.'),
    phone: v => (!v || /^(\+216)?[0-9]{8}$/.test(v.replace(/ /g, '')) ? '' : 'Le numéro doit contenir 8 chiffres (+216 facultatif).'),
    address: v => (v.length > 255 ? 'Adresse trop longue (255 caractères maximum).' : ''),
    url: v => (!v || /^https?:\/\/\S+\.\S+/i.test(v) ? '' : 'URL invalide (http:// ou https:// obligatoire).'),
    start_date: v => (v ? '' : 'Date de début obligatoire.'),
    end_date: (v, form) => {
      if (!v) return 'Date de fin obligatoire.';
      return v < form.querySelector('[name="start_date"]').value ? 'La date de fin ne peut pas précéder la date de début.' : '';
    },
    budget_dt: v => (/^[0-9]{1,8}(\.[0-9]{1,3})?$/.test(v) ? '' : 'Budget obligatoire : un nombre positif (ex. : 1500.500).'),
    request_id: v => (/^[1-9][0-9]*$/.test(v) ? '' : 'Numéro de demande invalide.'),
    edit_code: v => (/^[A-Za-z0-9]{10}$/.test(v) ? '' : 'Le code doit contenir 10 caractères.')
  };

  // Caractères interdits : ils sont retirés dès la saisie, avec un message en rouge.
  const filters = {
    phone: { forbidden: /[^0-9+ ]/g, message: v => (v.includes('-') ? 'Le numéro de téléphone ne peut pas contenir « - ».' : 'Chiffres seulement.') },
    budget_dt: { forbidden: /[^0-9.]/g, message: v => (v.includes('-') ? 'Le budget ne peut pas être négatif.' : 'Chiffres seulement.') }
  };

  const show = (field, message) => {
    let output = field.parentElement.querySelector('.field-error');
    if (!output) {
      output = document.createElement('small');
      output.className = 'field-error';
      field.parentElement.appendChild(output);
    }
    output.textContent = message;
    if (message) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
  };

  document.querySelectorAll('form[data-validate]').forEach(form => {
    const fields = Array.from(form.querySelectorAll('[name]')).filter(f => rules[f.name]);
    const check = field => rules[field.name](field.value.trim(), form);

    fields.forEach(field => {
      field.addEventListener('input', () => {
        const filter = filters[field.name];
        if (!filter) { show(field, ''); return; }
        const typed = field.name === 'budget_dt' ? field.value.replace(/,/g, '.') : field.value;
        const clean = typed.replace(filter.forbidden, '');
        field.value = clean;
        show(field, clean !== typed ? filter.message(typed) : '');
      });
    });

    form.addEventListener('submit', event => {
      let first = null;
      fields.forEach(field => {
        const message = check(field);
        show(field, message);
        if (message && !first) first = field;
      });
      if (first) { event.preventDefault(); first.focus(); }
    });
  });


  // Fiche partenaire : gestion robuste au clic, y compris après rechargement/cache.
  const dialog = document.getElementById('partnerDetailsDialog');
  const cards = document.querySelectorAll('.partner-card');
  if (dialog && cards.length) {
    const byId = id => document.getElementById(id);
    const put = (id, value, fallback='Non renseigné') => {
      const el = byId(id);
      if (el) el.textContent = value && String(value).trim() ? value : fallback;
    };
    cards.forEach(card => {
      card.addEventListener('click', event => {
        event.preventDefault();
        const d = card.dataset;
        put('partnerDetailName', d.name);
        put('partnerDetailType', d.type);
        put('partnerDetailDescription', d.description, 'Description non renseignée.');
        put('partnerDetailAddress', d.address);
        const logoWrap = byId('partnerDetailLogoWrap');
        const logo = byId('partnerDetailLogo');
        if (logo && logoWrap) {
          if (d.logo) { logo.src = d.logo; logo.alt = 'Logo ' + (d.name || 'partenaire'); logoWrap.hidden = false; }
          else { logo.removeAttribute('src'); logoWrap.hidden = true; }
        }
        const email = byId('partnerDetailEmail');
        if (email) { put('partnerDetailEmail', d.email); email.href = d.email ? 'mailto:' + d.email : '#'; }
        const phone = byId('partnerDetailPhone');
        if (phone) { put('partnerDetailPhone', d.phone); phone.href = d.phone ? 'tel:' + d.phone.replace(/[^+0-9]/g, '') : '#'; }
        const list = byId('partnerDetailAdvantages');
        if (list) {
          list.replaceChildren();
          const items = (d.advantages || '').split(/[\r\n;]+/).map(x => x.trim()).filter(Boolean);
          (items.length ? items : ['Collaboration et échange d’expertise', 'Opportunités de développement']).forEach(item => {
            const li = document.createElement('li'); li.textContent = item; list.appendChild(li);
          });
        }
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', 'open');
      });
    });
    dialog.querySelectorAll('[data-partner-back], .partner-details-close').forEach(btn => btn.addEventListener('click', () => {
      if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open');
    }));
    dialog.addEventListener('click', event => {
      if (event.target === dialog) { if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open'); }
    });
  }

  // Fenêtre de détails d'une demande côté administration.
  const requestDialog = document.getElementById('partnerRequestDetailsDialog');
  if (requestDialog) {
    const setText = (id, value, fallback='Non renseigné') => {
      const el = document.getElementById(id);
      if (el) el.textContent = value && String(value).trim() ? value : fallback;
    };
    const setLink = (id, value, kind) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.textContent = value && String(value).trim() ? value : 'Non renseigné';
      if (kind === 'email' && value) el.href = 'mailto:' + value;
      else if (kind === 'phone' && value) el.href = 'tel:' + value.replace(/[^+0-9]/g, '');
      else if (kind === 'url' && value && /^https?:\/\//i.test(value)) el.href = value;
      else el.removeAttribute('href');
    };
    document.querySelectorAll('[data-request-details]').forEach(button => {
      button.addEventListener('click', () => {
        const d = button.dataset;
        setText('requestDetailName', d.name);
        setText('requestDetailType', d.type);
        setLink('requestDetailEmail', d.email, 'email');
        setLink('requestDetailPhone', d.phone, 'phone');
        setText('requestDetailAddress', d.address);
        setLink('requestDetailUrl', d.url, 'url');
        setText('requestDetailDate', d.date);
        setText('requestDetailStatus', d.status);
        setText('requestDetailMessage', d.message, 'Aucune proposition fournie.');
        if (typeof requestDialog.showModal === 'function') requestDialog.showModal();
        else requestDialog.setAttribute('open', 'open');
      });
    });
    requestDialog.querySelectorAll('[data-request-close]').forEach(button => button.addEventListener('click', () => {
      if (typeof requestDialog.close === 'function') requestDialog.close();
      else requestDialog.removeAttribute('open');
    }));
    requestDialog.addEventListener('click', event => {
      if (event.target === requestDialog) {
        if (typeof requestDialog.close === 'function') requestDialog.close();
        else requestDialog.removeAttribute('open');
      }
    });
  }
});
