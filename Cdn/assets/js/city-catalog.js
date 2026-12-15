window.valimexCityKey = name => String(name ?? '').normalize('NFKD').toLowerCase()
    .replace(/\p{M}+/gu, '').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

window.valimexCityOption = (query, option) => {
    if (option.element?.disabled && option.element?.hidden) return null;
    const term = valimexCityKey(query.term);
    if (!term) return option;
    const names = option.element?.dataset.tokens ?? '';
    return valimexCityKey(`${option.text} ${names}`).includes(term) ? option : null;
};

window.valimexFilterCities = (city, zone) => {
    const chosen = zone.value;
    for (const option of city.options) {
        if (!option.value) continue;
        const zones = (option.dataset.zones || '').split(' ').filter(Boolean);
        const excluded = chosen === 'unassigned' ? zones.length !== 0 : Boolean(chosen && !zones.includes(chosen));
        if (excluded && option.selected) city.value = '';
        option.disabled = excluded;
        option.hidden = excluded;
    }
};

window.valimexCitySuggestions = (cities, query) => {
    const term = valimexCityKey(query);
    return [...new Set(cities.filter(city => [city.ville_name, ...city.aliases]
        .some(name => valimexCityKey(name).includes(term))).map(city => city.ville_name))];
};

window.valimexFindCity = (cities, name) => {
    const term = valimexCityKey(name);
    const matches = cities.filter(city => [city.ville_name, ...city.aliases].some(alias => valimexCityKey(alias) === term));
    return matches.length === 1 ? matches[0] : undefined;
};

window.valimexBulkRatePreview = (input, same, other) => {
    bootstrap.Tooltip.getInstance(input)?.dispose();
    const fee = value => value == null ? 'Indisponible' : `${value} DH`;
    input.value = same == null && other == null ? 'Tarif indisponible' : `${fee(same)} / ${fee(other)}`;
    input.title = `Même ville · ${fee(same)} / Autre ville · ${fee(other)}`;
    new bootstrap.Tooltip(input, {placement: 'top', customClass: 'custom-tooltip-purple', html: false});
};

document.addEventListener('DOMContentLoaded', () => {
    for (const zone of document.querySelectorAll('[data-filters-delivery-city]')) {
        const destination = document.getElementById(zone.dataset.filtersDeliveryCity);
        if (!destination) continue;
        zone.addEventListener('change', () => {
            window.valimexFilterCities(destination, zone);
            if (window.jQuery?.fn.selectpicker) window.jQuery(destination).selectpicker('refresh');
            destination.dispatchEvent(new Event('change', {bubbles: true}));
        });
    }
    const filter = document.getElementById('tariff-city-search');
    if (filter) {
        const rows = [...document.querySelectorAll('[data-tariff-city]')];
        filter.addEventListener('input', () => {
            const term = valimexCityKey(filter.value);
            let count = 0;
            for (const row of rows) {
                row.hidden = !row.dataset.tariffCity.includes(term);
                if (!row.hidden) count++;
            }
            document.getElementById('tariff-city-empty').hidden = count !== 0;
        });
    }

    const city = document.querySelector('[data-city-rate-preview]');
    if (city) {
        const seller = document.getElementById(city.dataset.quoteSeller ?? '');
        const zone = document.getElementById('Select_Delivery_Zone');
        const message = document.getElementById('delivery-rate-message');
        const money = new Intl.NumberFormat('fr-MA', {maximumFractionDigits: 2});
        let pending;
        const display = data => {
            const amount = value => value == null || value === '' ? '—' : money.format(value);
            const pair = (a, b) => {
                const first = amount(a), second = amount(b);
                return first === second ? (first === '—' ? first : first + ' DH') : `${first} / ${second} DH`;
            };
            document.getElementById('frais_livraison').textContent = pair(data.livraisonM, data.livraisonA);
            document.getElementById('frais_annulation').textContent = pair(data.annulationM, data.annulationA);
            document.getElementById('frais_refus').textContent = pair(data.refusM, data.refusA);
            document.getElementById('delai').textContent = data.delaiMin == null ? '—'
                : (data.delaiMin === data.delaiMax ? data.delaiMin : `${data.delaiMin}–${data.delaiMax}`) + ' h';
        };
        const show = async () => {
            pending?.abort();
            if (message) message.textContent = '';
            if (!city.value || !seller?.value) {
                display(city.selectedOptions[0]?.dataset ?? {});
                return;
            }
            display({});
            const controller = new AbortController();
            pending = controller;
            const url = new URL(window.location.href);
            url.searchParams.set('quote_city', city.value);
            url.searchParams.set('quote_seller', seller.value.split('|')[0]);
            if (zone?.value) url.searchParams.set('quote_zone', zone.value);
            try {
                const response = await fetch(url, {signal: controller.signal});
                const {rate, message: explanation} = await response.json();
                if (controller.signal.aborted) return;
                if (!response.ok || !rate) {
                    if (message) message.textContent = explanation || 'Le tarif de cette ville est indisponible.';
                    return;
                }
                display({livraisonM: rate.livraison, livraisonA: rate.livraison,
                    annulationM: rate.annulation, annulationA: rate.annulation,
                    refusM: rate.refus, refusA: rate.refus, delaiMin: rate.delai_min, delaiMax: rate.delai_max});
            } catch {
                // Keep fields empty until a server quote is available.
            }
        };
        city.addEventListener('change', show);
        seller?.addEventListener('change', show);
        show();
    }
});
