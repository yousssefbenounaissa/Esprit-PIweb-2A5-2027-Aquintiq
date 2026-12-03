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
        show('url', value('url') && !/^https?:\/\//i.test(value('url')) ? 'URL invalide : utilisez http:// ou https://.' : '');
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
});
