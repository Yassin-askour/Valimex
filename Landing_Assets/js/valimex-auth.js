(() => {
    const root = document.querySelector('.public-auth');
    if (!root) return;

    const linkForm = root.querySelector('[data-email-link]');
    const openEmailLink = () => {
        if (!linkForm || !location.hash) return;
        const code = new URLSearchParams(location.hash.slice(1)).get(linkForm.dataset.emailLink);
        history.replaceState(null, '', location.pathname + location.search);
        if (code && /^[a-f0-9]{64}$/.test(code)) {
            linkForm.elements.recovery_code.value = code;
            // The hand-off form may be in a closed details element. Server validation is authoritative.
            linkForm.submit();
        }
    };
    window.addEventListener('hashchange', openEmailLink);
    openEmailLink();

    root.querySelectorAll('.auth-password-toggle').forEach((toggle) => {
        const password = document.getElementById(toggle.getAttribute('aria-controls'));
        const icon = toggle.querySelector('i');
        const label = password.id === 'confirm_password' ? 'la confirmation du mot de passe' : 'le mot de passe';

        toggle.setAttribute('aria-label', 'Afficher ' + label);
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const reveal = password.type === 'password';
            password.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-label', (reveal ? 'Masquer ' : 'Afficher ') + label);
            icon.classList.toggle('ti-eye', !reveal);
            icon.classList.toggle('ti-eye-off', reveal);
        });
    });

    const form = root.querySelector('.auth-form');
    if (!form) return;
    const acceptance = form.elements.seller_legal_acceptance;
    if (acceptance) {
        const error = document.getElementById('seller-legal-error');
        const showRequired = () => {
            error.textContent = acceptance.dataset.requiredMessage;
            error.hidden = false;
            acceptance.setAttribute('aria-invalid', 'true');
        };
        acceptance.addEventListener('invalid', showRequired);
        acceptance.addEventListener('change', () => {
            if (acceptance.checked) {
                error.hidden = true;
                acceptance.removeAttribute('aria-invalid');
            }
        });
        const requireAcceptance = (event) => {
            if (acceptance.checked) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            showRequired();
            acceptance.focus();
        };
        form.addEventListener('submit', requireAcceptance, true);
        form.querySelector('button[type="submit"]').addEventListener('click', requireAcceptance, true);
    }
    if (root.querySelector('#auth-feedback')) form.setAttribute('aria-describedby', 'auth-feedback');
    const brand = form.elements.brand_name;
    brand?.addEventListener('input', () => {
        brand.value = brand.value.replace(/\s+/g, '_');
    });

    const city = form.elements.ville;
    if (city && window.jQuery?.fn.selectpicker) {
        window.jQuery(city).selectpicker({
            liveSearchPlaceholder: 'Rechercher une ville',
            noneResultsText: 'Aucune ville trouvée',
        });
        const picker = city.closest('.bootstrap-select');
        const toggle = picker.querySelector('.dropdown-toggle');
        const selection = toggle.querySelector('.filter-option-inner-inner');
        selection.id = 'seller-city-selection';
        toggle.tabIndex = 0;
        toggle.setAttribute('aria-labelledby', 'seller-city-label seller-city-selection');
        toggle.setAttribute('aria-required', 'true');
        picker.querySelector('.bs-searchbox input').setAttribute('aria-label', 'Rechercher une ville');
        city.labels[0]?.addEventListener('click', (event) => {
            event.preventDefault();
            toggle.focus();
        });
    }
})();
