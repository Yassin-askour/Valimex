(() => {
    const number = new Intl.NumberFormat('fr-FR');
    const previewUrls = new Map();
    document.querySelectorAll('[data-stock-image] img[src]').forEach(preview => {
        preview.dataset.stockOriginal = preview.getAttribute('src');
    });
    const clearPreview = (input) => {
        const url = previewUrls.get(input);
        if (url) URL.revokeObjectURL(url);
        previewUrls.delete(input);
    };

    const updateTotal = (form) => {
        const output = form.querySelector('[data-stock-total]');
        if (!output) return;
        const inputs = [...form.querySelectorAll('[data-stock-quantity]:not(:disabled)')];
        const total = inputs.reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        output.value = number.format(total);
    };

    document.querySelectorAll('[data-stock-create]').forEach((form) => {
        form.addEventListener('input', () => updateTotal(form));
        form.addEventListener('change', (event) => {
            updateTotal(form);
            const input = event.target;
            if (input.type !== 'file') return;
            const preview = input.closest('[data-stock-image]')?.querySelector('img');
            if (!preview) return;
            clearPreview(input);
            const file = input.files[0];
            const valid = !file || (file.size <= 819200 && (!file.type || /^image\/(jpeg|png|webp|gif)$/.test(file.type)));
            input.setCustomValidity(valid ? '' : 'Choisissez une image JPG, PNG, WebP ou GIF de 800 Kio maximum.');
            preview.hidden = true;
            preview.removeAttribute('src');
            if (file && valid) {
                const url = URL.createObjectURL(file);
                previewUrls.set(input, url);
                preview.src = url;
                preview.hidden = false;
            } else if (preview.dataset.stockOriginal) {
                preview.src = preview.dataset.stockOriginal;
                preview.hidden = false;
            }
            if (!valid) input.reportValidity();
        });
        updateTotal(form);
    });

    const product = document.querySelector('[data-stock-create]');
    const category = document.querySelector('[data-stock-category]');
    if (category && window.jQuery?.fn.select2) {
        const normalize = value => value.normalize('NFD').replace(/[\p{M}\u0640]/gu, '').toLowerCase().trim();
        const choice = (entry) => {
            if (!entry.element?.dataset.ar) return entry.text;
            const text = document.createElement('span');
            text.append(entry.element.dataset.fr + ' | ');
            const ar = document.createElement('bdi');
            ar.dir = 'rtl';
            ar.lang = 'ar';
            ar.textContent = entry.element.dataset.ar;
            text.append(ar);
            return jQuery(text);
        };
        jQuery(category).select2({
            width: '100%',
            templateResult: choice,
            templateSelection: choice,
            matcher: (params, entry) => normalize(entry.text ?? '').includes(normalize(params.term ?? '')) ? entry : null,
            language: { noResults: () => 'Aucune catégorie trouvée.' },
        });
        const combobox = category.nextElementSibling?.querySelector('[role="combobox"]');
        if (combobox) {
            combobox.setAttribute('aria-labelledby', 'stock-category-label');
            combobox.setAttribute('aria-required', 'true');
            category.addEventListener('invalid', event => {
                event.preventDefault();
                combobox.focus();
                jQuery(category).select2('open');
            });
            category.labels[0]?.addEventListener('click', event => {
                event.preventDefault();
                jQuery(category).select2('open');
            });
        }
    }

    if (product?.querySelector('[data-stock-variants]')) {
        const simple = product.querySelector('[data-stock-simple]');
        const variants = product.querySelector('[data-stock-variants]');
        const list = product.querySelector('[data-stock-variant-list]');
        const template = product.querySelector('[data-stock-variant-template]');
        const add = product.querySelector('[data-stock-add]');
        const references = JSON.parse(product.dataset.stockPreviewRefs);
        const editing = product.dataset.stockEdit === '1';
        let nextIndex = list.children.length;

        const renumber = () => {
            let nextReference = 0;
            [...list.children].forEach((row, index) => {
                row.querySelector('[data-stock-variant-title]').textContent = 'Variante ' + (index + 1);
                const field = row.querySelector('[data-stock-variant-ref]');
                if (field) field.value = references[nextReference++];
            });
            add.disabled = nextReference >= references.length;
        };
        const addVariant = (focus) => {
            if (add.disabled) return;
            const row = template.content.firstElementChild.cloneNode(true);
            const index = nextIndex++;
            row.querySelectorAll('[data-field]').forEach((input) => {
                input.name = input.dataset.field === 'photo' ? 'variant_photo[' + index + ']'
                    : 'variant[' + index + '][' + input.dataset.field + ']';
            });
            list.append(row);
            renumber();
            if (focus) row.querySelector('input').focus();
        };
        const switchMode = () => {
            const useVariants = product.elements.mode.value === 'variants';
            if (useVariants && !editing && !list.children.length) addVariant(false);
            variants.hidden = !useVariants;
            if (simple) {
                simple.hidden = useVariants;
                simple.querySelector('input').disabled = useVariants;
            }
            list.querySelectorAll('input').forEach((input) => { input.disabled = !useVariants; });
            updateTotal(product);
        };
        if (!editing) product.elements.mode.forEach((radio) => radio.addEventListener('change', switchMode));
        add.hidden = references.length === 0;
        add.addEventListener('click', () => addVariant(true));
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-stock-remove]');
            if (!remove) return;
            const row = remove.closest('.stock-variant');
            clearPreview(row.querySelector('input[type=file]'));
            row.remove();
            renumber();
            if (!editing && !list.children.length) addVariant(false);
            updateTotal(product);
            add.focus();
        });
        switchMode();
    }

    const history = document.getElementById('stock-history-modal');
    if (history && window.bootstrap?.Modal) {
        document.body.append(history);
        const modal = window.bootstrap.Modal.getOrCreateInstance(history);
        const content = history.querySelector('[data-stock-history-content]');
        let trigger = null;
        let currentRequest = null;

        function message(text) {
            const status = document.createElement('p');
            status.setAttribute('role', 'status');
            status.textContent = text;
            content.replaceChildren(status);
        }
        document.addEventListener('click', async (event) => {
            const link = event.target.closest('a[data-stock-history-link]');
            if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (!history.contains(link)) {
                trigger = link;
                modal.show(link);
            } else {
                history.querySelector('.btn-close').focus();
            }
            currentRequest?.abort();
            const request = new AbortController();
            currentRequest = request;
            const url = new URL(link.href);
            url.searchParams.set('historique_fragment', '1');
            url.hash = '';
            content.setAttribute('aria-busy', 'true');
            message('Chargement de l’historique…');
            try {
                const response = await fetch(url, { signal: request.signal, headers: { Accept: 'text/html' } });
                if (response.redirected || !response.ok) {
                    if (response.status === 404) {
                        message('Cette référence est introuvable dans votre stock.');
                        return;
                    }
                    throw new Error('Stock history unavailable');
                }
                const markup = await response.text();
                if (request.signal.aborted) return;
                content.innerHTML = markup;
                content.scrollTop = 0;
            } catch {
                if (!request.signal.aborted) message('L’historique est indisponible. Fermez la fenêtre et réessayez.');
            } finally {
                if (currentRequest === request) content.removeAttribute('aria-busy');
            }
        });
        history.addEventListener('shown.bs.modal', () => history.querySelector('.btn-close').focus());
        history.addEventListener('hidden.bs.modal', () => {
            currentRequest?.abort();
            trigger?.focus();
            trigger = null;
        });
    }
})();
