document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', event => {
      let valid = true;
      const value = name => (form.querySelector(`[name="${name}"]`)?.value || '').trim();
      const show = (name, message) => {
        const field = form.querySelector(`[name="${name}"]`);
        const output = field?.parentElement.querySelector('.field-error');
        if (output) output.textContent = message;
        if (message) { valid = false; field?.setAttribute('aria-invalid','true'); }
        else field?.removeAttribute('aria-invalid');
      };
      if (form.dataset.validate === 'partner') {
        show('name', value('name').length < 2 || value('name').length > 100 ? 'Nom : 2 à 100 caractères.' : '');
        show('type', !value('type') ? 'Type obligatoire.' : '');
        show('email', !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value('email')) ? 'Adresse e-mail invalide.' : '');
        show('phone', value('phone') && !/^[0-9+() .-]{6,20}$/.test(value('phone')) ? 'Téléphone invalide.' : '');
        show('address', value('address').length > 255 ? 'Adresse trop longue.' : '');
      } else {
        show('partenaire_id', !value('partenaire_id') ? 'Choisissez un partenaire.' : '');
        show('title', value('title').length < 2 || value('title').length > 120 ? 'Titre : 2 à 120 caractères.' : '');
        show('start_date', !value('start_date') ? 'Date début obligatoire.' : '');
        show('end_date', !value('end_date') || (value('start_date') && value('end_date') < value('start_date')) ? 'Date fin invalide ou antérieure au début.' : '');
        const budget = Number(value('budget_dt'));
        show('budget_dt', !Number.isFinite(budget) || budget < 0 ? 'Budget positif obligatoire.' : '');
      }
      if (!valid) event.preventDefault();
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
