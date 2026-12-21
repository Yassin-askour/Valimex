(() => {
    const number = new Intl.NumberFormat('fr-FR');
    const previewUrls = new Map();
    const clearPreview = (input) => {
        const url = previewUrls.get(input);
        if (url) URL.revokeObjectURL(url);
        previewUrls.delete(input);
    };

    const updateTotal = (form) => {
        const inputs = [...form.querySelectorAll('[data-stock-quantity]:not(:disabled)')];
        const total = inputs.reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        form.querySelector('[data-stock-total]').value = number.format(total);
    };

    document.querySelectorAll('[data-stock-create], [data-stock-pickup]').forEach((form) => {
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
            preview.hidden = !file || !valid;
            preview.removeAttribute('src');
            if (!preview.hidden) {
                const url = URL.createObjectURL(file);
                previewUrls.set(input, url);
                preview.src = url;
            }
            if (!valid) input.reportValidity();
        });
        updateTotal(form);
    });

    const product = document.querySelector('[data-stock-create]');
    if (product) {
        const simple = product.querySelector('[data-stock-simple]');
        const variants = product.querySelector('[data-stock-variants]');
        const list = product.querySelector('[data-stock-variant-list]');
        const template = product.querySelector('[data-stock-variant-template]');
        const add = product.querySelector('[data-stock-add]');
        const limit = Number(product.dataset.variantLimit);
        let nextIndex = 0;

        const renumber = () => {
            [...list.children].forEach((row, index) => {
                row.querySelector('[data-stock-variant-title]').textContent = 'Variante ' + (index + 1);
            });
            add.disabled = list.children.length >= limit;
        };
        const addVariant = (focus) => {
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
            if (useVariants && !list.children.length) addVariant(false);
            simple.hidden = useVariants;
            variants.hidden = !useVariants;
            simple.querySelector('input').disabled = useVariants;
            list.querySelectorAll('input').forEach((input) => { input.disabled = !useVariants; });
            updateTotal(product);
        };
        product.elements.mode.forEach((radio) => radio.addEventListener('change', switchMode));
        add.addEventListener('click', () => addVariant(true));
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-stock-remove]');
            if (!remove) return;
            const row = remove.closest('.stock-variant');
            clearPreview(row.querySelector('input[type=file]'));
            row.remove();
            if (!list.children.length) addVariant(false);
            renumber();
            updateTotal(product);
            add.focus();
        });
        switchMode();
    }

    const pickup = document.querySelector('[data-stock-pickup]');
    if (pickup) {
        const search = pickup.querySelector('[data-stock-filter]');
        const rows = [...pickup.querySelectorAll('[data-stock-choice]')];
        const empty = pickup.querySelector('[data-stock-no-results]');
        search.parentElement.hidden = false;
        search.addEventListener('input', () => {
            const normalize = (value) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
            const term = normalize(search.value);
            rows.forEach((row) => {
                row.hidden = !normalize(row.querySelector('.stock-product-heading').textContent).includes(term)
                    && !(Number(row.querySelector('[data-stock-quantity]').value) > 0);
            });
            empty.hidden = rows.some((row) => !row.hidden);
        });
        pickup.addEventListener('formdata', (event) => {
            for (const [key, value] of [...event.formData.entries()]) {
                if (key.startsWith('quantity[') && (value === '0' || value === '')) event.formData.delete(key);
            }
        });
    }
})();
