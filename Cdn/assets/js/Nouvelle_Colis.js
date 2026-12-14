(() => {
    const form = document.getElementById('parcel-entry');
    if (!form) return;

    const get = id => document.getElementById(id);
    const city = get('recipient-city');
    const zone = get('recipient-zone');
    window.valimexFilterCities(city, zone);
    const quote = get('parcel-rate-note');
    const rates = form.querySelectorAll('[data-rate]');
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

    const cityPicker = window.jQuery?.fn.select2 ? window.jQuery(city).select2({width: '100%', placeholder: 'Rechercher une ville', matcher: window.valimexCityOption, language: {
        noResults: () => 'Aucune ville trouvée'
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
        combo.setAttribute('aria-describedby', 'client_ville-error');
        combo.setAttribute('aria-required', 'true');
        cityLabel.addEventListener('click', event => {
            event.preventDefault();
            combo.focus();
            cityPicker.select2('open');
        });
        cityPicker.on('select2:open', () => {
            const input = document.querySelector('.select2-container--open .select2-search__field');
            if (input) {
                input.setAttribute('aria-label', 'Rechercher une ville');
                input.focus();
            }
        });
        cityPicker.on('change', () => {
            fieldError('client_ville', '');
            refreshRates();
        });
        city.addEventListener('invalid', event => {
            event.preventDefault();
            fieldError('client_ville', 'Sélectionnez une ville desservie.');
            combo.focus();
        });
    } else {
        city.addEventListener('change', refreshRates);
    }
    zone.addEventListener('change', () => {
        window.valimexFilterCities(city, zone);
        city.dispatchEvent(new Event('change', {bubbles: true}));
    });

    async function refreshRates() {
        priceRequest?.abort();
        const controller = new AbortController();
        priceRequest = controller;
        rates.forEach(element => { element.textContent = '—'; });
        quote.textContent = city.value ? 'Vérification du tarif…' : 'Sélectionnez une ville pour afficher ses tarifs.';
        if (!city.value) return;
        try {
            const query = new URLSearchParams({city: city.value, zone: zone.value});
            const response = await fetch(form.dataset.options + '?' + query,
                {signal: controller.signal, headers: {Accept: 'application/json'}});
            const {rate, message} = await response.json();
            if (controller.signal.aborted) return;
            if (!response.ok || !rate) {
                rates.forEach(element => { element.textContent = 'Indisponible'; });
                quote.textContent = message || 'Le tarif de cette ville est indisponible.';
                return;
            }
            const money = new Intl.NumberFormat('fr-MA', {maximumFractionDigits: 2});
            rates.forEach(element => {
                const name = element.dataset.rate;
                if (name === 'delai') {
                    element.textContent = rate.delai_min == null || rate.delai_max == null
                        ? 'Indisponible' : (rate.delai_min === rate.delai_max ? rate.delai_min : `${rate.delai_min}–${rate.delai_max}`) + ' h';
                } else {
                    element.textContent = rate[name] == null ? 'Indisponible' : money.format(rate[name]) + ' DH';
                }
            });
            quote.textContent = Number(rate.personnalise) ? 'Tarif de livraison personnalisé pour votre boutique.'
                : rate.zones_id == null ? 'Tarif de la ville. Zone opérationnelle non affectée.'
                : Number(rate.same_zone) ? 'Tarif pour un ramassage dans la même zone.'
                    : rate.origin_id ? 'Tarif pour un ramassage dans une autre zone.' : 'Tarif hors zone appliqué faute de ville de ramassage renseignée.';
        } catch (error) {
            if (error.name === 'AbortError') return;
            rates.forEach(element => { element.textContent = 'Indisponible'; });
            quote.textContent = 'Le tarif n’a pas pu être chargé.';
        }
    }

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
        const id = String(product.id);
        const current = selected.get(id);
        if (current) {
            const existing = Number(current.value) || 0;
            if (existing >= Number(product.available)) {
                announcement.textContent = 'Quantité disponible déjà sélectionnée pour ' + product.title + '.';
                return;
            }
            current.max = product.available;
            current.value = Math.min(existing + quantity, Number(product.available));
            fieldError('stock_' + id, '');
            announcement.textContent = product.title + ', ' + current.value + ' unités sélectionnées.';
            return;
        }
        if (selected.size >= 50) {
            fieldError('stock_qty', 'Vous pouvez sélectionner jusqu’à 50 produits.');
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
        amount.setAttribute('aria-label', 'Quantité pour ' + product.title);
        amount.setAttribute('aria-describedby', 'stock-' + id + '-error');
        const error = create('p', '', 'parcel-error');
        error.id = 'stock-' + id + '-error';
        error.dataset.error = 'stock_' + id;
        error.hidden = true;
        const remove = button('Retirer');
        remove.setAttribute('aria-label', 'Retirer ' + product.title);
        remove.addEventListener('click', () => {
            row.remove();
            selected.delete(id);
            get('parcel-selected-empty').hidden = selected.size > 0;
            search.focus();
            announcement.textContent = product.title + ' retiré.';
        });
        row.append(create('strong', product.title), amount, remove, error);
        chosen.appendChild(row);
        selected.set(id, amount);
        get('parcel-selected-empty').hidden = true;
        fieldError('stock_qty', '');
        announcement.textContent = product.title + ' ajouté.';
    }

    async function loadInventory(target) {
        inventoryRequest?.abort();
        const controller = new AbortController();
        inventoryRequest = controller;
        status.textContent = 'Chargement du stock…';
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
                const add = button('Ajouter');
                add.setAttribute('aria-label', 'Ajouter ' + product.title);
                add.addEventListener('click', () => addProduct(product));
                action.appendChild(add);
                row.append(cell, create('td', String(product.available)), action);
                list.appendChild(row);
            }
            inventory.hidden = items.length === 0;
            status.textContent = items.length ? '' : search.value.trim()
                ? 'Aucun produit ne correspond à cette recherche.' : 'Vous n’avez aucun produit disponible en stock.';
            get('parcel-stock-pagination').hidden = page === 0 && !nextCursor;
            get('parcel-stock-page').textContent = 'Page ' + (page + 1);
            prev.disabled = page === 0;
            next.disabled = !nextCursor;
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Impossible de charger le stock. Réessayez en relançant la recherche.';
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
        photoInput.value = '';
        fieldError('_file1', '');
        showPhoto();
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
        const field = event.target.name;
        if (!field) return;
        const key = /^stock_qty\[(\d+)\]$/.exec(field);
        const wasInvalid = event.target.getAttribute('aria-invalid') === 'true';
        fieldError(key ? 'stock_' + key[1] : field, '');
        if (wasInvalid && !form.querySelector('[data-error]:not([hidden])')) errorBanner.hidden = true;
    });

    form.addEventListener('invalid', event => {
        const control = event.target;
        if (!control.name || control === city) return;
        const key = /^stock_qty\[(\d+)\]$/.exec(control.name);
        const message = control.validity.valueMissing ? 'Renseignez ce champ.'
            : key ? 'Saisissez une quantité disponible supérieure à zéro.' : control.validationMessage;
        fieldError(key ? 'stock_' + key[1] : control.name, message);
    }, true);

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = form.querySelector('[type="submit"]');
        if (submit.disabled) return;
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(form.action, {method: 'POST', headers: {Accept: 'application/json'}, body: new FormData(form)});
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            const result = await response.json();
            if (response.ok && result.location) {
                window.location.assign(result.location);
                return;
            }
            form.querySelectorAll('[data-error]').forEach(node => fieldError(node.dataset.error, ''));
            const errors = result.errors || {form: 'Le colis n’a pas pu être enregistré. Réessayez.'};
            Object.entries(errors).forEach(([name, message]) => fieldError(name, message));
            errorBanner.textContent = errors.form || 'Vérifiez les champs indiqués pour enregistrer le colis.';
            errorBanner.hidden = false;
            errorBanner.focus();
        } catch {
            errorBanner.textContent = 'La connexion a été interrompue. Vos données sont conservées. Réessayez.';
            errorBanner.hidden = false;
            errorBanner.focus();
        } finally {
            submit.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });

    JSON.parse(get('parcel-stock-initial').textContent).forEach(item => addProduct(item, item.quantity));
    changeMode();
    refreshRates();
})();

