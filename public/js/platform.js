(() => {
    const toggle = document.querySelector('.nav-toggle');
    const links = document.querySelector('.nav-links');
    toggle?.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        links?.classList.toggle('open', open);
    });
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    document.querySelectorAll('[data-rate-select]').forEach((select) => {
        const price = document.querySelector('[data-rate-price]');
        const unit = document.querySelector('[data-rate-unit]');
        const update = () => {
            const option = select.selectedOptions[0];
            if (price) price.textContent = option.dataset.price || '';
            if (unit) unit.textContent = option.dataset.unit || '';
        };
        select.addEventListener('change', update);
        update();
    });
    const rateRows = document.querySelector('#rate-rows');
    document.querySelector('[data-add-rate]')?.addEventListener('click', () => {
        if (!rateRows || rateRows.children.length >= 4) return;
        const index = rateRows.children.length;
        const row = document.createElement('div');
        row.className = 'rate-input-row profile-grid';
        row.innerHTML = `<div class="field"><label>Période</label><select name="rates[${index}][period]" required><option value="daily">Journalière</option><option value="weekly">Hebdomadaire</option><option value="monthly" selected>Mensuelle</option><option value="yearly">Annuelle</option></select></div><div class="field"><label>Prix (FCFA)</label><input name="rates[${index}][price]" type="number" min="1" required></div>`;
        rateRows.append(row);
    });
})();
