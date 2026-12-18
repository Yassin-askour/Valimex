(() => {
    const form = document.getElementById('parcel-entry');
    if (!form) return;

    const get = id => document.getElementById(id);
    const city = get('recipient-city');
    const quote = get('parcel-rate-note');
    const retryRate = get('parcel-rate-retry');
    const rateCards = form.querySelectorAll('[data-rate-case]');
    const save = get('parcel-create');
    const more = get('parcel-continue');
    const panel = get('parcel-series');
    const pickup = get('series-pickup');
    const confirmed = get('parcel-confirmed');
    const check = get('parcel-check');
    const translations = JSON.parse(get('parcel-language').textContent);
    const t = message => translations[message] ?? message;
    const controls = form.elements;
    let uncertain = null;
    let closing = false;
    more.hidden = false;
    if (/Mac|iPhone|iPad/.test(navigator.platform)) more.querySelector('kbd').textContent = '⌘ ↵';
    const money = new Intl.NumberFormat('fr-MA', {maximumFractionDigits: 2});
    const stock = get('parcel-stock');
    const manual = get('parcel-manual');
    const inventory = get('parcel-stock-table');
    const list = get('parcel-stock-results');
    const chosen = get('parcel-selected-items');
    const search = get('parcel-stock-search');
    const selected = new Map();
    const cursors = [null];
    const status = get('parcel-stock-status');
    const announcement = get('parcel-stock-announcement');
    const next = get('parcel-stock-next');
    const prev = get('parcel-stock-prev');
    const errorBanner = get('parcel-feedback');
    let inventoryRequest, priceRequest, searchTimer, photoUrl;
    let page = 0;
    let nextCursor = null;
    let inventoryLoaded = false;
    let rateReady = false;
    let submitting = false;

    const cityPicker = window.jQuery?.fn.select2 ? window.jQuery(city).select2({width: '100%', dir: city.dir, placeholder: t('Rechercher une ville'), matcher: window.valimexCityOption, language: {
        noResults: () => t('Aucune ville trouvée')
    }}) : null;

    function fieldError(name, message) {
        const error = form.querySelector('[data-error="' + name + '"]');
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        const input = form.elements.namedItem(name) || (name.startsWith('stock_')
            ? form.elements.namedItem('stock_qty[' + name.slice(6) + ']') : null);
        input?.setAttribute?.('aria-invalid', String(Boolean(message)));
        if (name === 'client_ville') {
            city.nextElementSibling?.querySelector('[role="combobox"]')?.setAttribute('aria-invalid', String(Boolean(message)));
        }
    }

    if (cityPicker) {
        const cityLabel = get('recipient-city-label');
        const combo = city.nextElementSibling.querySelector('[role="combobox"]');
        combo.setAttribute('aria-labelledby', cityLabel.id);
        combo.setAttribute('aria-describedby', city.getAttribute('aria-describedby'));
        combo.setAttribute('aria-required', 'true');
        cityLabel.addEventListener('click', event => {
            event.preventDefault();
            combo.focus();
            cityPicker.select2('open');
        });
        cityPicker.on('select2:open', () => {
            const input = document.querySelector('.select2-container--open .select2-search__field');
            if (input) {
                input.setAttribute('aria-label', t('Rechercher une ville'));
                input.focus();
            }
        });
        cityPicker.on('change', () => {
            confirmed.hidden = true;
            fieldError('client_ville', '');
            refreshRates();
        });
        city.addEventListener('invalid', event => {
            event.preventDefault();
            fieldError('client_ville', t('Sélectionnez une ville desservie.'));
        });
    } else {
        city.addEventListener('change', () => {
            confirmed.hidden = true;
            fieldError('client_ville', '');
            refreshRates();
        });
    }

    function updateSave() {
        const blocked = submitting || closing || uncertain !== null;
        save.disabled = more.disabled = blocked || (Boolean(city.value) && !rateReady);
        check.disabled = submitting;
        form.querySelector('.parcel-layout').inert = submitting || uncertain !== null;
        get('parcel-progress').hidden = !submitting;
        form.setAttribute('aria-busy', String(submitting));
    }

    function displayRates(fees, applied, message, unavailable = false) {
        rateCards.forEach(card => {
            const active = card.dataset.rateCase === applied;
            const fee = fees?.[card.dataset.rateCase];
            card.classList.toggle('is-applied', active);
            card.querySelector('.parcel-rate-applied').hidden = !active;
            card.querySelector('[data-rate]').textContent = fee != null ? money.format(fee) + ' ' + t('DH')
                : unavailable ? t('Indisponible') : '—';
        });
        quote.textContent = message;
        quote.classList.toggle('is-unavailable', unavailable && !applied);
        rateReady = Boolean(applied);
        updateSave();
    }

    async function refreshRates() {
        priceRequest?.abort();
        const controller = new AbortController();
        priceRequest = controller;
        retryRate.hidden = true;
        displayRates(null, null, city.value ? t('Vérification des tarifs…') : t('Sélectionnez une ville pour afficher ses tarifs.'));
        if (!city.value) return;
        try {
            const query = new URLSearchParams({city: city.value});
            const response = await fetch(form.dataset.options + '?' + query,
                {signal: controller.signal, headers: {Accept: 'application/json'}});
            const {fees, applied, message, personnalise} = await response.json();
            if (controller.signal.aborted) return;
            if (!response.ok || !applied) {
                displayRates(fees, null, t(message || 'Le tarif de cette ville est indisponible.'), true);
                return;
            }
            displayRates(fees, applied, personnalise ? t('Tarif de livraison personnalisé pour votre boutique.') : '', true);
        } catch {
            if (controller.signal.aborted) return;
            displayRates(null, null, t('Les tarifs n’ont pas pu être chargés.'), true);
            retryRate.hidden = false;
        }
    }
    retryRate.addEventListener('click', refreshRates);

    function create(tag, value, className) {
        const element = document.createElement(tag);
        if (value) element.textContent = value;
        if (className) element.className = className;
        return element;
    }

    function button(label) {
        const control = create('button', label, 'btn btn-sm parcel-secondary');
        control.type = 'button';
        return control;
    }

    function addProduct(product, quantity = 1) {
        confirmed.hidden = true;
        const id = String(product.id);
        const current = selected.get(id);
        if (current) {
            const existing = Number(current.value) || 0;
            if (existing >= Number(product.available)) {
                announcement.textContent = t('Quantité disponible déjà sélectionnée pour') + ' ' + product.title + '.';
                return;
            }
            current.max = product.available;
            current.value = Math.min(existing + quantity, Number(product.available));
            fieldError('stock_' + id, '');
            announcement.textContent = product.title + ', ' + current.value + ' ' + t('unités sélectionnées.');
            return;
        }
        if (selected.size >= 50) {
            fieldError('stock_qty', t('Vous pouvez sélectionner jusqu’à 50 produits.'));
            return;
        }
        const row = create('li');
        const amount = create('input', '', 'form-control');
        amount.type = 'number';
        amount.min = '1';
        amount.max = product.available;
        amount.value = quantity;
        amount.required = true;
        amount.name = 'stock_qty[' + id + ']';
        amount.setAttribute('aria-label', t('Quantité pour') + ' ' + product.title);
        amount.setAttribute('aria-describedby', 'stock-' + id + '-error');
        const error = create('p', '', 'parcel-error');
        error.id = 'stock-' + id + '-error';
        error.dataset.error = 'stock_' + id;
        error.hidden = true;
        const remove = button(t('Retirer'));
        remove.setAttribute('aria-label', t('Retirer') + ' ' + product.title);
        remove.addEventListener('click', () => {
            confirmed.hidden = true;
            row.remove();
            selected.delete(id);
            get('parcel-selected-empty').hidden = selected.size > 0;
            search.focus();
            announcement.textContent = product.title + ' ' + t('retiré.');
        });
        row.append(create('strong', product.title), amount, remove, error);
        chosen.appendChild(row);
        selected.set(id, amount);
        get('parcel-selected-empty').hidden = true;
        fieldError('stock_qty', '');
        announcement.textContent = product.title + ' ' + t('ajouté.');
    }

    async function loadInventory(target) {
        inventoryRequest?.abort();
        const controller = new AbortController();
        inventoryRequest = controller;
        status.textContent = t('Chargement du stock…');
        inventory.hidden = true;
        get('parcel-stock-pagination').hidden = true;
        const params = new URLSearchParams({q: search.value.trim()});
        if (cursors[target]) params.set('cursor', cursors[target]);
        try {
            const response = await fetch(form.dataset.options + '?' + params, {signal: controller.signal, headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('Stock indisponible');
            const {items, next: cursor} = await response.json();
            if (controller.signal.aborted) return;
            inventoryLoaded = true;
            page = target;
            nextCursor = cursor;
            list.replaceChildren();
            for (const product of items) {
                const row = create('tr');
                const cell = create('td');
                const info = create('div', '', 'parcel-stock-product');
                if (product.photo) {
                    const image = create('img');
                    image.src = product.photo;
                    image.alt = '';
                    image.loading = 'lazy';
                    image.addEventListener('error', () => image.remove());
                    info.appendChild(image);
                }
                const label = create('span');
                label.append(create('strong', product.title), create('small', product.reference));
                info.appendChild(label);
                cell.appendChild(info);
                const action = create('td');
                const add = button(t('Ajouter'));
                add.setAttribute('aria-label', t('Ajouter') + ' ' + product.title);
                add.addEventListener('click', () => addProduct(product));
                action.appendChild(add);
                row.append(cell, create('td', String(product.available)), action);
                list.appendChild(row);
            }
            inventory.hidden = items.length === 0;
            status.textContent = items.length ? '' : search.value.trim()
                ? t('Aucun produit ne correspond à cette recherche.') : t('Vous n’avez aucun produit disponible en stock.');
            get('parcel-stock-pagination').hidden = page === 0 && !nextCursor;
            get('parcel-stock-page').textContent = t('Page') + ' ' + (page + 1);
            prev.disabled = page === 0;
            next.disabled = !nextCursor;
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = t('Impossible de charger le stock. Réessayez en relançant la recherche.');
        }
    }

    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        inventoryRequest?.abort();
        cursors.length = 1;
        searchTimer = setTimeout(() => loadInventory(0), 180);
    });
    next.addEventListener('click', () => {
        if (!nextCursor) return;
        cursors[page + 1] = nextCursor;
        loadInventory(page + 1);
    });
    prev.addEventListener('click', () => loadInventory(page - 1));

    function changeMode() {
        const stockMode = form.elements.product_mode.value === 'stock';
        manual.hidden = manual.disabled = stockMode;
        stock.hidden = stock.disabled = !stockMode;
        if (stockMode && !inventoryLoaded) loadInventory(0);
    }
    form.querySelectorAll('[name="product_mode"]').forEach(radio => radio.addEventListener('change', changeMode));

    const photoInput = get('parcel-photo');
    const preview = get('parcel-photo-preview');
    const removePhoto = get('parcel-remove-photo');

    function showPhoto() {
        if (photoUrl) URL.revokeObjectURL(photoUrl);
        const file = photoInput.files[0];
        get('parcel-photo-name').textContent = file?.name || '';
        photoUrl = file && /image\/(jpeg|png|gif)/.test(file.type) ? URL.createObjectURL(file) : null;
        if (photoUrl) preview.src = photoUrl;
        else preview.removeAttribute('src');
        preview.hidden = !photoUrl;
        get('parcel-photo-placeholder').hidden = Boolean(photoUrl);
        removePhoto.hidden = !file;
    }
    photoInput.addEventListener('change', showPhoto);
    removePhoto.addEventListener('click', () => {
        clearPhoto();
        photoInput.focus();
    });

    const comment = get('parcel-comment');
    function updateComment() {
        comment.required = !form.elements.ouvrir.checked || !form.elements.essayage.checked;
        get('parcel-comment-required').hidden = !comment.required;
        if (!comment.required) fieldError('commentaire', '');
    }
    form.elements.ouvrir.addEventListener('change', updateComment);
    form.elements.essayage.addEventListener('change', updateComment);

    form.addEventListener('input', event => {
        confirmed.hidden = true;
        const field = event.target.name;
        if (!field) return;
        const key = /^stock_qty\[(\d+)\]$/.exec(field);
        const wasInvalid = event.target.getAttribute('aria-invalid') === 'true';
        fieldError(key ? 'stock_' + key[1] : field, '');
        if (wasInvalid && !form.querySelector('[data-error]:not([hidden])')) errorBanner.hidden = true;
    });

    form.noValidate = true;
    form.addEventListener('invalid', event => {
        event.preventDefault();
        const control = event.target;
        if (!control.name || (control === city && cityPicker)) return;
        const key = /^stock_qty\[(\d+)\]$/.exec(control.name);
        const message = control.validity.valueMissing ? t('Renseignez ce champ.')
            : key ? t('Saisissez une quantité disponible supérieure à zéro.') : t('Saisissez une quantité entière supérieure à zéro.');
        fieldError(key ? 'stock_' + key[1] : control.name, message);
    }, true);

    function clearErrors() {
        form.querySelectorAll('[data-error]').forEach(node => fieldError(node.dataset.error, ''));
        errorBanner.hidden = true;
        check.hidden = true;
    }

    function focusError() {
        const first = form.querySelector('[data-error]:not([hidden])')?.dataset.error;
        const input = first === 'client_ville' && cityPicker
            ? city.nextElementSibling.querySelector('[role="combobox"]')
            : first === 'stock_qty' ? search : first?.startsWith('stock_')
                ? selected.get(first.slice(6)) : controls.namedItem(first);
        (input || errorBanner).focus();
    }

    function showErrors(errors) {
        clearErrors();
        Object.entries(errors).forEach(([field, message]) => fieldError(field, message));
        errorBanner.querySelector('span').textContent = errors.form || t('Vérifiez les champs indiqués pour enregistrer le colis.');
        errorBanner.hidden = false;
        check.hidden = uncertain === null;
        if (errors.client_ville && city.value) refreshRates();
        focusError();
    }

    function clearPhoto() {
        photoInput.value = '';
        showPhoto();
        fieldError('_file1', '');
    }

    function restartInventory() {
        clearTimeout(searchTimer);
        inventoryRequest?.abort();
        inventoryLoaded = false;
        cursors.length = 1;
        if (!stock.disabled) loadInventory(0);
    }

    get('parcel-clear-products').addEventListener('click', () => {
        controls.title.value = '';
        controls.quantites.value = '1';
        controls.prix.value = '';
        search.value = '';
        selected.clear();
        chosen.replaceChildren();
        get('parcel-selected-empty').hidden = false;
        for (const name of ['title', 'quantites', 'prix', 'stock_qty']) fieldError(name, '');
        clearPhoto();
        if (!form.querySelector('[data-error]:not([hidden])')) errorBanner.hidden = true;
        restartInventory();
        (stock.disabled ? controls.title : search).focus();
    });

    function renderSeries(series) {
        // The same escaped PHP fragment is used on initial load and after a commit.
        panel.innerHTML = series.html;
        panel.dataset.version = series.version;
        controls.parcel_series.value = series.number;
        if (pickup) {
            pickup.hidden = !series.count;
            pickup.querySelector('span').textContent = series.count;
        }
    }

    function nextRecipient(result) {
        clearErrors();
        renderSeries(result.series);
        controls.parcel_request.value = result.next;
        controls.parcel_signature.value = result.signature;
        for (const input of form.querySelectorAll('input[name^="client_"], [name="commentaire"]')) {
            input.value = input.defaultValue = '';
        }
        for (const option of city.selectedOptions) option.defaultSelected = false;
        city.value = '';
        if (cityPicker) cityPicker.val('').trigger('change');
        else refreshRates();
        clearPhoto();
        updateComment();
        for (const [id, input] of selected) {
            const remaining = result.remaining[id];
            if (remaining == null) continue;
            input.max = remaining;
            if (Number(input.value) > remaining) fieldError('stock_' + id, t('Stock restant') + ' · ' + remaining);
        }
        if (selected.size) restartInventory();

        get('confirmed-code').textContent = result.code;
        get('confirmed-city').textContent = result.city;
        const link = get('confirmed-link');
        link.hidden = !result.location;
        if (result.location) link.href = result.location;
        confirmed.hidden = false;
        const recipient = get('recipient-name');
        recipient.focus({preventScroll: true});
        // Keep both the confirmation and the next field above a mobile onscreen keyboard.
        function positionRecipient() {
            if (confirmed.hidden || document.activeElement !== recipient) return;
            const available = window.visualViewport?.height || innerHeight;
            const below = recipient.getBoundingClientRect().bottom + scrollY + 16;
            window.scrollTo({top: Math.max(0, below - available), behavior: 'instant'});
        }
        positionRecipient();
        window.visualViewport?.addEventListener('resize', positionRecipient, {once: true});
        recipient.addEventListener('blur', () => window.visualViewport?.removeEventListener('resize', positionRecipient), {once: true});
    }

    function actionBody(action, mode) {
        const body = new FormData();
        for (const name of ['parcel_csrf', 'parcel_request', 'parcel_signature', 'lang']) {
            body.set(name, controls.namedItem(name).value);
        }
        body.set('parcel_action', action);
        body.set('save', mode);
        return body;
    }

    async function send(body) {
        const abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 30000);
        try {
            const response = await fetch(form.action, {
                method: 'POST', headers: {Accept: 'application/json'}, body, signal: abort.signal
            });
            if (response.redirected || response.status === 403) {
                return {errors: {form: t('La session a expiré. Reconnectez-vous avant de réessayer.')}};
            }
            const result = await response.json();
            if (!response.ok && !result.errors) throw new Error('HTTP ' + response.status);
            return result;
        } finally {
            clearTimeout(timeout);
        }
    }

    async function createParcel(mode, verifyOnly = false) {
        if (submitting || closing) return;
        submitting = true;
        clearErrors();
        confirmed.hidden = true;
        updateSave();
        let result;
        try {
            if (!verifyOnly) {
                const body = new FormData(form);
                body.set('save', mode);
                result = await send(body).catch(() => null);
            }
            // A lost response is not a failed order. Check first, never repeat the write automatically.
            if (!result?.errors && !result?.code && !result?.location) {
                uncertain = mode;
                result = await send(actionBody('check', mode));
            }
            if (result.found === false) {
                uncertain = null;
                result = {errors: {form: t('Aucune création confirmée. Vos champs sont conservés. Réessayez.')}};
            } else if (mode === 'continue' ? result.code && result.series && result.next && result.signature : result.location) {
                uncertain = null;
            } else if (!result.errors) {
                throw new Error('Missing confirmation');
            }
        } catch {
            uncertain = mode;
            result = {errors: {form: t('Résultat incertain. Vérifiez la création avant de réessayer.')}};
        } finally {
            submitting = false;
            updateSave();
        }
        if (result.errors) {
            if (result.series) renderSeries(result.series);
            showErrors(result.errors);
        } else if (mode === 'continue') {
            nextRecipient(result);
        } else {
            submitting = true;
            updateSave();
            // Returning from the detail page must not restore a consumed key or the previous recipient.
            window.addEventListener('pageshow', event => {
                if (event.persisted) window.location.reload();
            }, {once: true});
            window.location.assign(result.location);
        }
    }

    check.addEventListener('click', () => {
        if (uncertain) createParcel(uncertain, true);
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (submitting || closing || uncertain || (city.value && !rateReady)) return;
        clearErrors();
        const valid = form.checkValidity();
        if (!stock.disabled && !selected.size) fieldError('stock_qty', t('Ajoutez de 1 à 50 produits du stock.'));
        if (!valid || !rateReady || (!stock.disabled && !selected.size)) {
            focusError();
            return;
        }
        createParcel(event.submitter === more ? 'continue' : '1');
    });
    form.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || !(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey ||
            event.repeat || event.isComposing || event.defaultPrevented || event.target.closest('button, a, select, [role="combobox"], .select2-container') ||
            document.querySelector('.select2-container--open') || more.disabled) return;
        event.preventDefault();
        form.requestSubmit(more);
    });

    const dialog = get('series-dialog');
    const closeButton = get('series-close');
    const closeError = get('series-error');
    dialog.addEventListener('shown.bs.modal', () => {
        closeError.hidden = true;
        dialog.querySelector('.modal-footer [data-bs-dismiss]').focus();
    });
    dialog.addEventListener('hide.bs.modal', event => {
        if (closing) event.preventDefault();
    });
    dialog.addEventListener('hidden.bs.modal', () => {
        (get('series-finish') || get('recipient-name')).focus();
    });
    closeButton.addEventListener('click', async () => {
        if (submitting || closing || uncertain) return;
        const body = actionBody('finish', '');
        body.set('version', panel.dataset.version);
        closing = closeButton.disabled = true;
        closeError.hidden = true;
        updateSave();
        try {
            const result = await send(body);
            if (result.series) renderSeries(result.series);
            if (result.errors || !result.series) {
                closeError.textContent = result.errors?.form || t('Impossible de terminer la série. Réessayez.');
                closeError.hidden = false;
                return;
            }
            confirmed.hidden = true;
            closing = false;
            bootstrap.Modal.getInstance(dialog).hide();
        } catch {
            closeError.textContent = t('Connexion interrompue. Vérifiez la série avant de réessayer.');
            closeError.hidden = false;
        } finally {
            closing = false;
            closeButton.disabled = !closeError.hidden && body.get('version') !== panel.dataset.version;
            updateSave();
        }
    });
    dialog.addEventListener('show.bs.modal', () => { closeButton.disabled = false; });

    JSON.parse(get('parcel-stock-initial').textContent).forEach(item => addProduct(item, item.quantity));
    changeMode();
    refreshRates();
    if (!errorBanner.hidden) focusError();
})();
