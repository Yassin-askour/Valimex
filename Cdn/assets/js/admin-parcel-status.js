(() => {
    const modal = document.getElementById('change__statu');
    const form = modal?.querySelector('#statusForm');
    if (!form || !modal.classList.contains('parcel-picker')) return;

    const query = selector => form.querySelector(selector);
    const list = query('#parcelPickerList');
    const optionsGroup = query('[data-picker-options]');
    const current = query('[data-picker-current]');
    const tracking = query('[data-parcel-tracking]');
    const feedback = query('[data-picker-feedback]');
    const empty = query('[data-picker-empty]');
    const search = query('#parcelPickerSearch');
    const details = query('[data-picker-details]');
    const help = query('[data-option-help]');
    const fileStatus = query('[data-picker-file]');
    const file = form.elements._file1;
    const submit = query('button[type="submit"]');
    const phases = {
        preparation: 'Préparation', pickup: 'Ramassage', hub: 'Dépôt',
        delivery: 'Livraison', complete: 'Résultat de la livraison',
        return: 'Retours', legacy: 'Historique',
    };
    let request;
    let data;
    let selected;
    let saved = false;
    let saving = false;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function badge(node, state) {
        node.textContent = state.label;
        node.dataset.parcelStatus = state.code;
        node.style.cssText = state.style;
    }

    function showFeedback(text, tone, focus = false) {
        feedback.hidden = !text;
        feedback.dataset.tone = tone || '';
        feedback.textContent = text || '';
        if (focus && text) feedback.focus();
    }

    function validateFile() {
        const proof = file.files[0];
        const valid = !proof || (/\.(jpe?g|png)$/i.test(proof.name)
            && ['', 'image/jpeg', 'image/png'].includes(proof.type)
            && proof.size > 0 && proof.size <= data.proofLimit);
        file.setCustomValidity(valid ? '' : 'Choisissez une image JPG ou PNG de 1 Mo maximum.');
        fileStatus.textContent = !proof ? '' : valid ? 'Fichier sélectionné · ' + proof.name : file.validationMessage;
        fileStatus.dataset.tone = valid ? '' : 'error';
        return valid;
    }

    function select(option) {
        selected = option;
        details.hidden = !option;
        help.hidden = !option?.help;
        help.textContent = option?.help || '';
        details.querySelectorAll('[data-picker-field]').forEach(field => {
            const active = Boolean(option?.fields.includes(field.dataset.pickerField));
            field.hidden = !active;
            field.querySelectorAll('input, select, textarea').forEach(input => {
                input.disabled = !active;
                input.required = active && (field.dataset.pickerField !== 'proof' || option.proofRequired);
            });
        });
        query('[data-picker-proof-scope]').textContent = option?.proofRequired ? '(obligatoire)' : '(facultative)';
        if (file.disabled) {
            file.value = '';
            file.setCustomValidity('');
            fileStatus.textContent = '';
        }
        submit.disabled = !option || saved || saving || (!file.disabled && !validateFile());
    }

    function normalized(value) {
        return value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('fr');
    }

    function renderOptions() {
        const searchTerm = normalized(search.value.trim());
        const rows = Object.values(data.options).filter(option => normalized(option.label).includes(searchTerm));
        if (selected && !rows.includes(selected)) select(null);
        const groups = new Map();

        rows.forEach(option => {
            if (!groups.has(option.phase)) {
                const section = element('div', 'parcel-picker-group');
                section.append(element('p', 'parcel-picker-phase', phases[option.phase] || option.phase));
                groups.set(option.phase, section);
            }
            const row = element(option.mode === 'save' ? 'label' : 'div', 'parcel-picker-row');
            row.dataset.mode = option.mode;
            if (option.mode === 'save') {
                const radio = element('input', 'form-check-input');
                radio.type = 'radio';
                radio.name = 'statut';
                radio.value = option.code;
                radio.checked = selected === option;
                radio.addEventListener('change', () => {
                    select(option);
                    showFeedback('');
                });
                row.append(radio);
            }
            const text = element('span', 'parcel-picker-row-text');
            const label = element('span', 'badge');
            badge(label, option);
            text.append(label);
            if (option.mode !== 'save') text.append(element('span', 'parcel-picker-row-help', option.help));
            row.append(text);
            if (option.mode === 'workflow') {
                const action = element('a', 'parcel-picker-workflow', option.action);
                action.href = option.url;
                action.setAttribute('aria-label', option.action + ' · ' + option.label);
                row.append(action);
            } else if (option.mode === 'blocked') {
                row.append(element('span', 'parcel-picker-unavailable', 'Indisponible'));
            }
            groups.get(option.phase).append(row);
        });
        list.replaceChildren(...groups.values());
        empty.hidden = rows.length > 0;
        empty.textContent = searchTerm ? 'Aucun statut correspondant.' : 'Aucune transition active pour ce colis.';
    }

    function loadCurrent(state) {
        badge(query('[data-current-badge]'), state);
        query('[data-current-definition]').textContent = state.definition || '';
        current.hidden = false;
    }

    search.addEventListener('input', renderOptions);
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
    file.addEventListener('change', () => { submit.disabled = saving || saved || !validateFile(); });

    modal.addEventListener('show.bs.modal', async event => {
        const id = event.relatedTarget?.dataset.parcelId;
        request?.abort();
        request = new AbortController();
        const signal = request.signal;
        form.reset();
        form.elements.id.value = id || '';
        form.elements.status_version.value = '';
        saved = false;
        select(null);
        current.hidden = tracking.hidden = optionsGroup.hidden = true;
        showFeedback('Chargement des transitions…');
        if (!id) {
            showFeedback('Ce colis est indisponible.', 'error');
            return;
        }
        try {
            const response = await fetch(modal.dataset.optionsUrl + '?id=' + encodeURIComponent(id), { signal });
            if (!response.ok) throw new Error();
            data = await response.json();
            if (signal.aborted) return;
            tracking.textContent = data.tracking;
            tracking.hidden = false;
            loadCurrent(data.current);
            form.elements.status_version.value = data.version;
            form.elements.pickup_city.value = data.pickup?.city || '';
            form.elements.pickup_address.value = data.pickup?.address || '';
            form.elements.incident_reason.replaceChildren(new Option('Choisir un motif', ''),
                ...data.reasons.map(reason => new Option(reason.label, reason.value)));
            form.elements.pickup_courier.replaceChildren(new Option('Choisir un livreur', ''),
                ...data.couriers.map(courier => new Option(courier.nom_complet, courier.id)));
            search.value = '';
            query('[data-picker-search]').hidden = Object.keys(data.options).length < 6;
            optionsGroup.hidden = false;
            renderOptions();
            showFeedback('');
        } catch (error) {
            if (error.name !== 'AbortError') showFeedback('Impossible de charger les transitions de ce colis.', 'error');
        }
    });

    modal.addEventListener('hide.bs.modal', event => {
        if (saving) event.preventDefault();
    });
    modal.addEventListener('hidden.bs.modal', () => {
        request?.abort();
        if (!saved) return;
        const table = document.getElementById('ListArticles');
        if (modal.dataset.pickerRole === 'admin' && table && window.jQuery?.fn.dataTable?.isDataTable(table)) {
            window.jQuery(table).DataTable().ajax.reload(null, false);
        } else {
            window.location.reload();
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || saved || !selected || (!file.disabled && !validateFile())) {
            if (!file.disabled) file.reportValidity();
            return;
        }
        const payload = new FormData(form);
        saving = true;
        submit.disabled = true;
        showFeedback('Enregistrement du statut…');
        try {
            const response = await fetch(form.action, { method: 'POST', body: payload, headers: { Accept: 'application/json' } });
            const result = response.headers.get('Content-Type')?.includes('application/json') ? await response.json() : null;
            if (!response.ok || !result?.current) {
                showFeedback(result?.message || 'La modification n’a pas été enregistrée. Rouvrez la fenêtre et réessayez.', 'error', true);
                return;
            }
            loadCurrent(result.current);
            saved = true;
            select(null);
            optionsGroup.hidden = true;
            query('.parcel-picker-cancel').textContent = 'Fermer';
            showFeedback(result.message, 'success', true);
        } catch {
            showFeedback('Impossible de joindre le serveur. Réessayez.', 'error', true);
        } finally {
            saving = false;
            submit.disabled = !selected || saved;
        }
    });
})();
