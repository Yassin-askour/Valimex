(() => {
    const form = document.getElementById('pickup-form');
    if (!form) return;

    const search = document.getElementById('pickup-search');
    const choices = document.getElementById('pickup-choices');
    const submit = document.getElementById('pickup-submit');
    const feedback = document.getElementById('pickup-feedback');
    const city = document.getElementById('Select_Ville');
    const selection = document.getElementById('pickup-selection');
    const selectVisible = document.getElementById('pickup-select-visible');
    let busy = false;

    if (window.jQuery?.fn.select2) {
        jQuery(city).select2({ width: '100%', matcher: window.valimexCityOption });
        const combobox = city.nextElementSibling.querySelector('[role="combobox"]');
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
            showFeedback('Sélectionnez la ville ou le quartier du ramassage.', false, false);
        });
    }

    search.hidden = false;
    selection.hidden = false;
    selectVisible.hidden = false;
    const key = value => String(value).normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();

    function updateChoices() {
        const term = key(search.value);
        for (const row of choices.querySelectorAll('.pickup-choice')) {
            row.hidden = !key(row.textContent).includes(term);
        }
        const visible = [...choices.querySelectorAll('.pickup-choice:not([hidden]) input')];
        const allChecked = visible.length > 0 && visible.every(input => input.checked);
        const count = choices.querySelectorAll(':checked').length;
        selection.textContent = count + (count === 1 ? ' colis sélectionné' : ' colis sélectionnés');
        document.getElementById('pickup-no-results').hidden = visible.length !== 0;
        selectVisible.textContent = allChecked ? 'Désélectionner les résultats' : 'Sélectionner les résultats';
        selectVisible.disabled = busy || visible.length === 0;
        submit.disabled = busy || count === 0;
    }

    function showFeedback(message, success, focus = true) {
        feedback.hidden = false;
        feedback.dataset.state = success ? 'success' : 'error';
        feedback.textContent = message;
        if (focus) feedback.focus();
    }

    function render(data) {
        choices.innerHTML = data.choices;
        document.getElementById('pickup-requests').innerHTML = data.requests;
        document.getElementById('pickup-eligible-count').textContent = data.eligible + ' éligibles';
        document.getElementById('pickup-pending-count').textContent = data.pending;
        document.getElementById('pickup-selector').hidden = !data.eligible;
        document.getElementById('pickup-empty').hidden = Boolean(data.eligible);
        document.dispatchEvent(new CustomEvent('seller:pickup-count', { detail: data.eligible }));
    }

    search.addEventListener('input', updateChoices);
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
    choices.addEventListener('change', updateChoices);
    selectVisible.addEventListener('click', () => {
        const visible = [...choices.querySelectorAll('.pickup-choice:not([hidden]) input')];
        const checked = visible.some(input => !input.checked);
        visible.forEach(input => { input.checked = checked; });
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
        busy = true;
        form.setAttribute('aria-busy', 'true');
        feedback.hidden = false;
        feedback.dataset.state = 'pending';
        feedback.textContent = 'Enregistrement de la demande…';
        for (const field of form.querySelectorAll('input, select, textarea')) field.disabled = true;
        if (window.jQuery) jQuery(city).trigger('change.select2');
        updateChoices();

        try {
            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (response.redirected || response.status === 403) {
                showFeedback('Votre session a expiré. Reconnectez-vous avant de réessayer.', false);
                return;
            }
            const data = await response.json();
            if (typeof data.choices !== 'string') throw new Error('Unexpected pickup response');
            if (data.success) {
                search.value = '';
                form.elements.Commentaire.value = '';
            }
            render(data);
            showFeedback(data.message + (data.reference ? ' ' + data.reference : ''), data.success);
        } catch {
            showFeedback('La réponse du serveur est indisponible. Vérifiez la liste des demandes avant de réessayer.', false);
        } finally {
            busy = false;
            for (const field of form.querySelectorAll('input, select, textarea')) field.disabled = false;
            if (window.jQuery) jQuery(city).trigger('change.select2');
            form.removeAttribute('aria-busy');
            updateChoices();
        }
    });
})();
