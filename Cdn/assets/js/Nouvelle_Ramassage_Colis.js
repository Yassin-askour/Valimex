(() => {
    const form = document.getElementById('pickup-form');
    if (!form) return;

    const search = document.getElementById('pickup-search');
    const choices = document.getElementById('pickup-choices');
    const selection = document.getElementById('pickup-selection');
    const selectVisible = document.getElementById('pickup-select-visible');
    const stockSearch = document.getElementById('pickup-stock-search');
    const stockChoices = document.getElementById('pickup-stock-choices');
    const stockSelection = document.getElementById('pickup-stock-selection');
    const submit = document.getElementById('pickup-submit');
    const feedback = document.getElementById('pickup-feedback');
    const city = document.getElementById('Select_Ville');
    const format = new Intl.NumberFormat('fr-FR');
    const key = value => String(value).normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
    let busy = false;

    function showFeedback(message, state, focus = true) {
        feedback.hidden = false;
        feedback.dataset.state = state;
        feedback.textContent = message;
        if (focus) feedback.focus();
    }

    if (window.jQuery?.fn.select2) {
        jQuery(city).select2({ width: '100%', matcher: window.valimexCityOption });
        const combobox = city.nextElementSibling?.querySelector('[role="combobox"]');
        if (combobox && city.labels.length) {
            city.labels[0].id = 'pickup-city-label';
            combobox.setAttribute('aria-labelledby', 'pickup-city-label');
            combobox.setAttribute('aria-required', 'true');
            city.labels[0].addEventListener('click', event => {
                event.preventDefault();
                jQuery(city).select2('open');
            });
            city.addEventListener('invalid', event => {
                event.preventDefault();
                combobox.focus();
                showFeedback('Sélectionnez la ville ou le quartier du ramassage.', 'error', false);
            });
        }
    }

    for (const element of [search, selection, selectVisible, stockSearch, stockSelection]) {
        if (element) element.hidden = false;
    }

    function updateChoices() {
        const parcels = choices?.querySelectorAll(':checked').length ?? 0;
        let units = 0;
        if (choices) {
            const term = key(search.value);
            const rows = [...choices.querySelectorAll('.pickup-choice')];
            const matches = rows.filter(row => key(row.textContent).includes(term));
            rows.forEach(row => { row.hidden = !row.querySelector('input').checked && !key(row.textContent).includes(term); });
            const allChecked = matches.length > 0 && matches.every(row => row.querySelector('input').checked);
            selection.textContent = parcels + (parcels === 1 ? ' colis sélectionné' : ' colis sélectionnés');
            document.getElementById('pickup-no-results').hidden = matches.length !== 0 || parcels !== 0;
            selectVisible.textContent = allChecked ? 'Désélectionner les résultats' : 'Sélectionner les résultats';
            selectVisible.disabled = busy || matches.length === 0;
        }
        if (stockChoices) {
            const term = key(stockSearch.value);
            const rows = [...stockChoices.querySelectorAll('.pickup-stock-row')];
            for (const row of rows) {
                const quantity = Number(row.querySelector('[data-pickup-stock]').value) || 0;
                units += quantity;
                row.hidden = quantity === 0 && !key(row.querySelector('.pickup-stock-name').textContent).includes(term);
            }
            stockSelection.textContent = format.format(units) + (units === 1 ? ' unité sélectionnée' : ' unités sélectionnées');
            document.getElementById('pickup-no-stock-results').hidden = rows.some(row => !row.hidden);
        }
        submit.disabled = busy || (parcels === 0 && units === 0);
    }

    function render(data) {
        document.getElementById('pickup-requests').innerHTML = data.requests;
        document.getElementById('pickup-pending-count').textContent = data.pending;
        if (choices) {
            choices.innerHTML = data.choices;
            document.getElementById('pickup-eligible-count').textContent = format.format(data.eligible) + ' éligible(s)';
            document.getElementById('pickup-selector').hidden = !data.eligible;
            document.getElementById('pickup-empty').hidden = Boolean(data.eligible);
        }
        if (stockChoices) {
            stockChoices.innerHTML = data.stockChoices;
            document.getElementById('pickup-stock-count').textContent = format.format(data.stockEligible) + ' unité(s)';
            document.getElementById('pickup-stock-selector').hidden = !data.stockEligible;
            document.getElementById('pickup-stock-empty').hidden = Boolean(data.stockEligible);
        }
        document.dispatchEvent(new CustomEvent('seller:pickup-count', { detail: data }));
    }

    for (const filter of [search, stockSearch]) {
        filter?.addEventListener('input', updateChoices);
        filter?.addEventListener('keydown', event => {
            if (event.key === 'Enter') event.preventDefault();
        });
    }
    choices?.addEventListener('change', () => {
        form.elements.pickup_section.value = 'parcel';
        updateChoices();
    });
    stockChoices?.addEventListener('input', () => {
        form.elements.pickup_section.value = 'stock';
        updateChoices();
    });
    selectVisible?.addEventListener('click', () => {
        const term = key(search.value);
        const matches = [...choices.querySelectorAll('.pickup-choice')]
            .filter(row => key(row.textContent).includes(term)).map(row => row.querySelector('input'));
        const checked = matches.some(input => !input.checked);
        matches.forEach(input => { input.checked = checked; });
        updateChoices();
    });
    updateChoices();

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        const body = new FormData(form);
        const codes = body.getAll('Colis_List[]').map(ColiId => ({ColiId}));
        body.delete('Colis_List[]');
        body.set('Colis_List', JSON.stringify(codes));
        for (const [field, value] of [...body.entries()]) {
            if (field.startsWith('quantity[') && (value === '' || value === '0')) body.delete(field);
        }
        busy = true;
        form.setAttribute('aria-busy', 'true');
        showFeedback('Enregistrement du ramassage…', 'pending', false);
        for (const field of form.querySelectorAll('input, select, textarea')) field.disabled = true;
        if (window.jQuery) jQuery(city).trigger('change.select2');
        updateChoices();

        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.redirected || response.status === 403) {
                showFeedback('Votre session a expiré ou vous ne disposez plus de cette autorisation.', 'error');
                return;
            }
            const data = await response.json();
            if (typeof data.choices !== 'string' || typeof data.stockChoices !== 'string') throw new Error('Unexpected pickup response');
            if (data.success) {
                if (search) search.value = '';
                if (stockSearch) stockSearch.value = '';
                form.elements.Commentaire.value = '';
                form.elements.pickup_key.value = data.key;
            }
            render(data);
            showFeedback(data.message, data.success ? 'success' : 'error');
        } catch {
            showFeedback('La réponse du serveur est indisponible. Réessayez depuis ce formulaire pour retrouver le résultat.', 'error');
        } finally {
            busy = false;
            for (const field of form.querySelectorAll('input, select, textarea')) field.disabled = false;
            if (window.jQuery) jQuery(city).trigger('change.select2');
            form.removeAttribute('aria-busy');
            updateChoices();
        }
    });
})();
