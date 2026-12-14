document.querySelectorAll('.seller-auth .seller-password-toggle').forEach((toggle) => {
    const password = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('i');

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const reveal = password.type === 'password';

        password.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-label', reveal ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        icon.classList.toggle('ti-eye', !reveal);
        icon.classList.toggle('ti-eye-off', reveal);
    });
});

const registrationForm = document.querySelector('[data-seller-registration]');

if (registrationForm) {
    const brand = registrationForm.elements.brand_name;
    brand.addEventListener('input', () => {
        brand.value = brand.value.replace(/\s+/g, '_');
    });

    const city = registrationForm.elements.ville;
    if (window.jQuery?.fn.selectpicker) {
        window.jQuery(city).selectpicker({
            liveSearchPlaceholder: 'Rechercher une ville',
            noneResultsText: 'Aucune ville trouvée',
        });

        const picker = city.closest('.bootstrap-select');
        const toggle = picker.querySelector('.dropdown-toggle');
        const selection = toggle.querySelector('.filter-option-inner-inner');
        selection.id = 'seller-city-selection';
        toggle.setAttribute('aria-labelledby', 'seller-city-label seller-city-selection');
        toggle.setAttribute('aria-required', 'true');
        picker.querySelector('.bs-searchbox input').setAttribute('aria-label', 'Rechercher une ville');
    }
}
