(() => {
    const workspace = document.getElementById('pickup-workspace');
    const filters = document.getElementById('pickup-filters');
    const token = filters.elements.auth_csrf.value;
    const panel = document.getElementById('pickup-assignment');
    const heading = document.getElementById('pickup-assignment-title');
    const clear = document.getElementById('pickup-clear');
    const jump = document.getElementById('pickup-jump');
    const selectAll = document.getElementById('pickup-all');
    const search = document.getElementById('pickup-courier-search');
    const picker = document.getElementById('pickup-courier');
    const assign = document.getElementById('pickup-assign');
    const availability = document.getElementById('pickup-availability');
    const issues = document.getElementById('pickup-conflicts');
    const feedback = document.getElementById('pickup-feedback');
    const selected = new Set();
    const limit = 100;
    let individual = null;
    let preview = null;
    let previewRequest;
    let saving = false;

    function notice(message, tone = 'error') {
        feedback.textContent = message;
        feedback.className = `pickup-notice pickup-${tone}`;
        feedback.hidden = !message;
    }

    async function post(route, data, signal) {
        data.set('auth_csrf', token);
        const response = await fetch(workspace.dataset.api + route, {
            method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' }, signal
        });
        if (response.redirected) throw new Error('Votre session a expiré. Rechargez la page et reconnectez-vous.');
        const result = await response.json().catch(() => null);
        if (!response.ok || !result) {
            const error = new Error(result?.message || 'La demande a échoué. Réessayez ou rechargez la page.');
            error.issues = result?.issues;
            throw error;
        }
        return result;
    }

    function assignmentData(ids) {
        const data = new FormData();
        ids.forEach(id => data.append('ids[]', id));
        if (individual?.courier_id) data.set('expected_courier_id', individual.courier_id);
        return data;
    }

    function activeIds() {
        return individual ? [individual.id] : [...selected];
    }

    function showIssues(items) {
        issues.replaceChildren(...items.map(item => {
            const li = document.createElement('li');
            const ref = document.createElement('strong');
            ref.textContent = item.reference;
            li.append(ref, ` — ${item.reason}`);
            return li;
        }));
        issues.hidden = !items.length;
    }

    function renderAvailability() {
        if (!preview) return;
        const courier = preview.couriers.find(item => String(item.id) === picker.value);
        const common = preview.couriers.some(item => item.issues.length === 0);
        const blocked = preview.pickups.filter(item => item.reason);
        if (courier) {
            const location = [courier.city, courier.zone].filter(Boolean).join(' / ');
            availability.textContent = courier.issues.length
                ? `${courier.name} (${location}) ne peut pas prendre en charge tous les bons sélectionnés.`
                : `${courier.name} (${location}) est disponible pour toute la sélection.`;
            showIssues(courier.issues);
        } else if (blocked.length) {
            availability.textContent = 'Certains bons ne peuvent pas être affectés. Consultez les motifs ci-dessous.';
            showIssues(blocked);
        } else if (!common) {
            availability.textContent = 'Aucun livreur commun à cette sélection. Affectez les bons par zone.';
            showIssues(preview.pickups.map(item => ({ ...item, reason: [item.city, item.zone].filter(Boolean).join(' · ') })));
        } else {
            availability.textContent = 'Choisissez un livreur disponible pour toute la sélection.';
            showIssues([]);
        }
        assign.disabled = saving || !courier || courier.issues.length > 0;
    }

    const searchable = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('fr');

    function renderCouriers() {
        const value = picker.value;
        const query = searchable(search.value.trim());
        const candidates = (preview?.couriers || []).filter(courier => searchable(
            `${courier.name} ${courier.city} ${courier.zone} ${courier.role}`
        ).includes(query)).sort((a, b) => a.issues.length - b.issues.length);
        const placeholder = candidates.length ? 'Choisir un livreur'
            : query ? 'Aucun livreur ne correspond' : 'Aucun livreur admissible';
        picker.replaceChildren(new Option(placeholder, ''), ...candidates.map(courier => {
            const locations = [courier.city, courier.zone].filter(Boolean).join(' / ');
            const eligible = preview.pickups.length - courier.issues.length;
            const status = courier.issues.length ? `Disponible pour ${eligible}/${preview.pickups.length}` : 'Actif · Disponible';
            return new Option(`${courier.name} — ${locations} — ${status}`, String(courier.id));
        }));
        picker.value = candidates.some(courier => String(courier.id) === value) ? value : '';
        picker.disabled = saving || !candidates.length;
        renderAvailability();
        if (query && !candidates.length && preview?.couriers.length) {
            availability.textContent = 'Aucun livreur ne correspond à cette recherche.';
            showIssues([]);
        }
    }

    async function refreshAssignment() {
        previewRequest?.abort();
        preview = null;
        const ids = activeIds();
        panel.hidden = ids.length === 0;
        jump.hidden = panel.hidden;
        if (!ids.length) return;
        jump.querySelector('span').textContent = `Voir la sélection (${ids.length})`;
        heading.textContent = individual ? `${individual.courier_id ? 'Changer le livreur' : 'Affecter le ramassage'} · ${individual.reference}`
            : `${ids.length} ${ids.length === 1 ? 'ramassage sélectionné' : 'ramassages sélectionnés'}`;
        clear.textContent = individual ? 'Revenir à la liste' : 'Effacer la sélection';
        search.value = '';
        search.disabled = true;
        picker.replaceChildren(new Option('Choisir un livreur', ''));
        picker.disabled = assign.disabled = true;
        showIssues([]);
        availability.textContent = 'Vérification des livreurs disponibles…';
        const controller = new AbortController();
        previewRequest = controller;
        try {
            const result = await post('Get/get_livreurs.php', assignmentData(ids), controller.signal);
            if (controller.signal.aborted) return;
            preview = result;
            search.disabled = !result.couriers.length;
            renderCouriers();
        } catch (error) {
            if (error.name !== 'AbortError') availability.textContent = error.message;
        }
    }

    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[char]));
    const statusTone = state => ({
        'En Attente Ramassage': 'amber', 'Ramassage En Cour': 'indigo', 'Ramassé': 'green',
        'Reporté': 'amber', 'Ramassage Reporté': 'amber', 'Annulé': 'red', 'Ramassage Annulé': 'red'
    }[state] || 'purple');
    const icon = name => `<i class="ti ${name}" aria-hidden="true"></i>`;
    const $table = window.jQuery('#table-ramassage');
    const statusModal = document.getElementById('pickup-status-modal');
    const statusForm = document.getElementById('pickup-status-form');
    const editor = bootstrap.Modal.getOrCreateInstance(statusModal);
    const statusError = document.getElementById('pickup-status-error');
    let statusTrigger;

    function showMetrics(metrics) {
        workspace.querySelectorAll('[data-pickup-metric]').forEach(node => {
            node.textContent = new Intl.NumberFormat('fr').format(metrics[node.dataset.pickupMetric]);
        });
    }

    const table = $table.DataTable({
        serverSide: true, processing: true, searching: false, lengthChange: false, autoWidth: false,
        pageLength: 20, order: [[5, 'desc']],
        dom: 'rt<"pickup-pagination"ip>',
        ajax: async (query, callback) => {
            const data = new FormData(filters);
            for (const key of ['draw', 'start', 'length']) data.set(key, query[key]);
            const sort = query.order[0];
            data.set('order[0][name]', query.columns[sort.column].name);
            data.set('order[0][dir]', sort.dir);
            try {
                const response = await post('Get/get_bons_ramassage.php', data);
                showMetrics(response.metrics);
                callback(response);
            } catch (error) {
                notice(error.message);
                callback({ draw: query.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
            }
        },
        columns: [
            { data: null, orderable: false, className: 'pickup-check', render: (_, type, row) => row.open && !row.courier_id
                ? `<input type="checkbox" class="form-check-input pickup-mark" aria-label="Sélectionner ${escape(row.reference)}"${selected.has(row.id) ? ' checked' : ''}>` : '' },
            { data: 'reference', name: 'reference', className: 'pickup-reference', render: value => `<strong>${escape(value)}</strong>` },
            { data: 'seller', name: 'seller', render: value => escape(value || '—') },
            { data: 'city', name: 'location', render: (value, type, row) => `${escape(value || 'Ville manquante')}<small>${escape(row.zone || 'Zone non résolue')}</small>` },
            { data: 'quantity', name: 'quantity', render: (value, type, row) => `${value} ${row.type === 'Stock' ? 'unités' : 'colis'}` },
            { data: 'date', name: 'date', render: escape },
            { data: 'status', name: 'status', render: (value, type, row) => `<span class="pickup-state pickup-${statusTone(value)}">${escape(value)}</span>` +
                (row.open ? `<button type="button" class="pickup-status-action btn pickup-secondary" aria-label="Modifier le statut de ${escape(row.reference)}" title="Modifier le statut">${icon('ti-pencil')}</button>` : '') },
            { data: 'courier', name: 'courier', render: (value, type, row) => escape(row.courier_id ? value || `Livreur #${row.courier_id}` : 'Non affecté') },
            { data: null, orderable: false, className: 'pickup-row-actions', render: (_, type, row) =>
                `<a class="btn pickup-secondary" href="${escape(workspace.dataset.details)}?id=${row.id}">${icon('ti-eye')} Détails</a>` +
                (row.open ? `<button type="button" class="btn pickup-row-assign">${icon('ti-user-plus')} ${row.courier_id ? 'Changer' : 'Affecter'}</button>` : '') }
        ],
        createdRow: row => ['Sélection', 'Référence', 'Vendeur', 'Ville / zone', 'Quantité', 'Date', 'Statut', 'Livreur', 'Actions']
            .forEach((label, index) => { row.cells[index].dataset.label = label; }),
        language: { processing: 'Chargement…', emptyTable: 'Aucun bon à afficher.', zeroRecords: 'Aucun bon ne correspond aux filtres.',
            info: '_START_ à _END_ sur _TOTAL_ bons', infoEmpty: '0 bon', infoFiltered: '',
            paginate: { first: 'Premier', last: 'Dernier', next: 'Suivant', previous: 'Précédent' } },
        drawCallback() {
            syncChecks(this.api());
            const page = this.api().page.info();
            if (page.pages && page.page >= page.pages) this.api().page('last').draw('page');
        }
    });

    function visibleAvailable(api = table) {
        return api.rows({ page: 'current' }).data().toArray().filter(row => row.open && !row.courier_id);
    }

    function syncChecks(api = table) {
        const available = visibleAvailable(api);
        const count = available.filter(row => selected.has(row.id)).length;
        selectAll.checked = available.length > 0 && count === available.length;
        selectAll.indeterminate = count > 0 && count < available.length;
        selectAll.disabled = saving || !available.length;
        api.rows({ page: 'current' }).every(function () {
            const checkbox = this.node()?.querySelector('.pickup-mark');
            if (checkbox) {
                checkbox.checked = selected.has(this.data().id);
                checkbox.disabled = saving;
            }
        });
    }

    function setSelected(id, checked) {
        if (!checked) selected.delete(id);
        else if (selected.size < limit) selected.add(id);
        else notice(`Sélection limitée à ${limit} bons par opération.`, 'amber');
    }

    selectAll.addEventListener('change', () => {
        visibleAvailable().forEach(row => setSelected(row.id, selectAll.checked));
        individual = null;
        syncChecks();
        refreshAssignment();
    });
    $table.on('change', '.pickup-mark', function () {
        setSelected(table.row(this.closest('tr')).data().id, this.checked);
        individual = null;
        syncChecks();
        refreshAssignment();
    });
    $table.on('click', '.pickup-row-assign', function () {
        if (saving) return;
        individual = table.row(this.closest('tr')).data();
        refreshAssignment();
        heading.focus();
    });
    clear.addEventListener('click', () => {
        if (individual) individual = null;
        else selected.clear();
        syncChecks();
        refreshAssignment();
        if (panel.hidden) document.getElementById('pickup-view').focus();
    });
    jump.addEventListener('click', () => heading.focus());
    filters.addEventListener('submit', event => {
        event.preventDefault();
        if (filters.elements.courier.value.trim() && filters.elements.view.value === 'pending') filters.elements.view.value = '';
        notice('');
        table.ajax.reload();
    });
    filters.elements.status.addEventListener('change', () => {
        if (filters.elements.status.value) filters.elements.view.value = '';
    });
    filters.addEventListener('reset', () => setTimeout(() => {
        filters.elements.query.value = '';
        filters.elements.view.value = 'pending';
        notice('');
        table.ajax.reload();
    }, 0));
    document.getElementById('pickup-sort').addEventListener('change', event => {
        const [column, direction] = event.target.value.split(':');
        table.order([Number(column), direction]).draw();
    });
    search.addEventListener('input', renderCouriers);
    search.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); if (!picker.disabled) picker.focus(); } });
    picker.addEventListener('change', renderAvailability);

    document.getElementById('pickup-assignment-form').addEventListener('submit', async event => {
        event.preventDefault();
        if (assign.disabled || saving) return;
        const data = assignmentData(activeIds());
        data.set('livreur_id', picker.value);
        const caption = assign.querySelector('span');
        saving = true;
        assign.disabled = picker.disabled = clear.disabled = search.disabled = true;
        caption.textContent = 'Affectation en cours…';
        syncChecks();
        try {
            const result = await post('Edit/Change_Ramasseur.php', data);
            result.ids.forEach(id => selected.delete(id));
            individual = null;
            notice(result.message, 'green');
            refreshAssignment();
            table.ajax.reload(null, false);
            document.getElementById('pickup-view').focus();
        } catch (error) {
            preview = null;
            notice(error.message);
            availability.textContent = 'Vérifiez la sélection avant de réessayer.';
            showIssues(error.issues || []);
            if (!error.issues) refreshAssignment();
        } finally {
            saving = clear.disabled = false;
            caption.textContent = 'Affecter les ramassages';
            syncChecks();
        }
    });

    function statusFields() {
        const value = statusForm.elements.statut.value;
        const report = value === 'Reporté';
        document.getElementById('pickup-report-date').hidden = !report;
        statusForm.elements.Reporte_Date.required = report;
        statusForm.elements.Reporte_Date.disabled = !report;
        statusForm.elements._file1.required = ['Reporté', 'En Attente Ramassage', 'Ramassage En Cour'].includes(value);
    }
    $table.on('click', '.pickup-status-action', function () {
        const row = table.row(this.closest('tr')).data();
        statusTrigger = this;
        statusForm.reset();
        statusForm.elements.id.value = row.id;
        statusForm.elements.statut.value = ({ 'Annulé': 'Ramassage Annulé', 'Ramassage Reporté': 'Reporté' }[row.status] || row.status);
        statusError.hidden = true;
        statusFields();
        editor.show(this);
    });
    statusForm.elements.statut.addEventListener('change', statusFields);
    statusModal.addEventListener('hidden.bs.modal', () => {
        if (statusTrigger?.isConnected) statusTrigger.focus();
        else document.getElementById('pickup-view').focus();
    });
    statusForm.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = statusForm.querySelector('button[type="submit"]');
        submit.disabled = true;
        statusError.hidden = true;
        try {
            const result = await post('Edit/Ramassage_Statut.php', new FormData(statusForm));
            editor.hide();
            notice(result.message, 'green');
            table.ajax.reload(() => refreshAssignment(), false);
        } catch (error) {
            statusError.textContent = error.message;
            statusError.hidden = false;
        } finally {
            submit.disabled = false;
        }
    });
})();
