document.querySelectorAll('[data-account-password]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.firstElementChild.classList.toggle('ti-eye', !show);
        button.firstElementChild.classList.toggle('ti-eye-off', show);
    });
});

const invalid = document.querySelector('.account-content [aria-invalid="true"]');
if (invalid) invalid.focus();
