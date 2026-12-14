const userEditor = document.getElementById('directory-edit');
if (userEditor) {
    const restrict = userEditor.querySelector('#restrict-access');
    const grants = [...userEditor.querySelectorAll('[data-grant-label]')];
    const effective = userEditor.querySelector('#directory-effective');
    const required = {'parcels.create': 'parcels.read', 'parcels.edit': 'parcels.read', 'stock.create': 'stock.read'};

    function updatePermissions() {
        const managed = !restrict || restrict.checked;
        grants.forEach(grant => { grant.disabled = !managed; });
        const selected = grants.filter(grant => grant.checked).map(grant => grant.dataset.grantLabel);
        effective.textContent = managed ? ['Tableau de bord', 'Mon compte', ...selected].join(' · ') : 'Accès historiques du portail.';
    }
    userEditor.addEventListener('change', event => {
        if (event.target.matches('[data-grant-label]')) {
            const current = event.target;
            if (current.checked && required[current.value]) {
                grants.find(grant => grant.value === required[current.value]).checked = true;
            } else if (!current.checked) {
                grants.filter(grant => required[grant.value] === current.value).forEach(grant => { grant.checked = false; });
            }
        }
        updatePermissions();
    });
    updatePermissions();
    userEditor.querySelector('[aria-invalid="true"]')?.focus();
}
