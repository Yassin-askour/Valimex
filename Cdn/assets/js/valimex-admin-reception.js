(() => {
    const list = document.getElementById('receipt-list');
    if (list) {
        const filters = document.getElementById('receipt-filters');
        const loadError = document.getElementById('receipt-list-error');
        const table = jQuery(list).DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: list.dataset.source,
                type: 'POST',
                data(data) {
                    Object.assign(data, Object.fromEntries(new FormData(filters)));
                },
                error() {
                    loadError.textContent = 'La liste des bons n’a pas pu être chargée. Relancez la recherche.';
                    loadError.hidden = false;
                    const api = jQuery(list).DataTable();
                    if (api.processing) api.processing(false);
                    else list.closest('.dataTables_wrapper')?.querySelector('.dataTables_processing')?.setAttribute('hidden', '');
                },
            },
            columns: Array.from(list.tHead.rows[0].cells, (_, index) => ({data: index, orderable: index !== 8})),
            order: [[6, 'desc']],
            dom: '<"receipt-table-bar"lf><"table-responsive"t><"receipt-table-bar receipt-table-footer"ip>r',
            language: {
                emptyTable: 'Aucun bon trouvé.',
                zeroRecords: 'Aucun bon ne correspond à ces filtres.',
                search: 'Rechercher',
                lengthMenu: 'Afficher _MENU_ bons',
                info: '_START_ à _END_ sur _TOTAL_ bons',
                infoEmpty: 'Aucun bon à afficher',
                infoFiltered: '(sur _MAX_)',
                processing: 'Chargement des bons…',
                paginate: {previous: 'Précédent', next: 'Suivant'},
            },
        });
        jQuery(list).on('preXhr.dt', () => { loadError.hidden = true; });
        filters.addEventListener('submit', event => {
            event.preventDefault();
            table.ajax.reload();
        });
        filters.addEventListener('reset', () => setTimeout(() => table.search('').draw(), 0));

        const dialog = document.getElementById('receipt-create');
        const zone = document.getElementById('receipt-create-zone');
        const hubs = document.getElementById('receipt-create-hub');
        if (zone && hubs) {
            const form = zone.form;
            const submit = form.querySelector('[type="submit"]');
            const progress = document.getElementById('receipt-create-progress');
            const hubHint = document.getElementById('receipt-create-hub-hint');
            const [placeholder, ...hubOptions] = Array.from(hubs.options);
            let pending = false;

            function syncHubs(selected = '') {
                const available = hubOptions.filter(option => option.dataset.zone === zone.value);
                hubs.replaceChildren(placeholder, ...available);
                hubs.value = available.some(option => option.value === selected) ? selected : '';
                hubs.disabled = available.length === 0;
                hubHint.textContent = zone.value
                    ? (available.length ? 'Seuls les hubs actifs de cette zone sont affichés.' : 'Aucun hub de réception actif dans cette zone.')
                    : 'Sélectionnez une zone pour voir ses hubs de réception.';
                jQuery(hubs).trigger('change.select2');
            }

            syncHubs(hubs.value);
            const controls = new Map([zone, hubs].map(select => {
                if (jQuery.fn.select2) {
                    jQuery(select).select2({
                        width: '100%', dropdownParent: jQuery(dialog),
                        placeholder: select.dataset.placeholder, minimumResultsForSearch: Infinity,
                    });
                }
                const selection = select.nextElementSibling?.querySelector('.select2-selection');
                if (selection) {
                    const rendered = selection.querySelector('.select2-selection__rendered');
                    selection.setAttribute('aria-labelledby', `${select.id}-label ${rendered.id}`);
                    selection.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
                    selection.setAttribute('aria-required', 'true');
                    if (select.hasAttribute('aria-invalid')) selection.setAttribute('aria-invalid', 'true');
                    document.getElementById(`${select.id}-label`).addEventListener('click', event => {
                        event.preventDefault();
                        if (!select.disabled) selection.focus();
                    });
                }
                return [select, selection ?? select];
            }));

            function setError(select, message = '') {
                const error = document.getElementById(`${select.id}-error`);
                error.textContent = message;
                error.hidden = !message;
                [select, controls.get(select)].forEach(control => {
                    if (message) control.setAttribute('aria-invalid', 'true');
                    else control.removeAttribute('aria-invalid');
                });
            }

            jQuery(zone).on('change', () => {
                syncHubs();
                setError(zone);
                setError(hubs);
            });
            jQuery(hubs).on('change', () => setError(hubs));
            dialog.addEventListener('shown.bs.modal', () => {
                controls.get(!hubs.disabled && hubs.hasAttribute('aria-invalid') ? hubs : zone).focus();
            });

            const resetPending = () => {
                pending = submit.disabled = false;
                submit.textContent = 'Créer et scanner';
                progress.textContent = '';
            };
            form.noValidate = true;
            form.addEventListener('submit', event => {
                if (pending) {
                    event.preventDefault();
                    return;
                }
                setError(zone, !zone.value ? 'Sélectionnez une zone de réception.' : '');
                setError(hubs, zone.value && !hubs.value ? 'Sélectionnez un hub de réception dans cette zone.' : '');
                if (!zone.value || !hubs.value) {
                    event.preventDefault();
                    controls.get(!zone.value || hubs.disabled ? zone : hubs).focus();
                    return;
                }
                pending = submit.disabled = true;
                submit.textContent = 'Création en cours…';
                progress.textContent = submit.textContent;
            });
            window.addEventListener('pageshow', resetPending);
        }
        if (dialog.hasAttribute('data-receipt-auto')) bootstrap.Modal.getOrCreateInstance(dialog).show();
    }

    const scanForm = document.getElementById('form-scan');
    if (!scanForm) return;

    const input = document.getElementById('code_suivi');
    const scanButton = document.getElementById('btn-scan');
    const feedback = document.getElementById('receipt-feedback');
    const resultDialog = document.getElementById('receipt-scan-result');
    const resultBody = resultDialog.querySelector('.receipt-scan-result-body');
    const resultTitle = document.getElementById('receipt-scan-result-title');
    const resultMessage = document.getElementById('receipt-scan-result-message');
    const resultTracking = document.getElementById('receipt-scan-result-tracking');
    const resultClose = document.getElementById('receipt-scan-result-close');
    const soundToggle = document.getElementById('receipt-scan-sound');
    const removeForm = document.getElementById('receipt-remove-form');
    const tableBody = document.querySelector('#receipt-parcels tbody');
    const checkAll = document.getElementById('receipt-check-all');
    const removeSelected = document.getElementById('receipt-remove-selected');
    const removeModal = document.getElementById('receipt-remove-confirmation');
    const removeCount = document.getElementById('receipt-remove-count');
    const removeError = document.getElementById('receipt-remove-error');
    const removeConfirm = document.getElementById('receipt-remove-confirm');
    const removeCancel = removeModal.querySelector('[data-bs-dismiss="modal"]');
    const history = document.getElementById('receipt-history-content');
    const camera = document.getElementById('cameraModal');
    const cameraStatus = document.getElementById('receipt-camera-status');
    const scanOutcomes = {
        success: {
            title: 'Colis ajouté avec succès', wave: 'sine',
            notes: [[659, 0, .21, .34], [880, .105, .22, .30], [1319, .21, .24, .22]],
        },
        warning: {
            title: 'Colis à vérifier', wave: 'triangle',
            notes: [[587, 0, .15, .37], [587, .19, .19, .37]],
        },
        danger: {
            title: 'Colis non ajouté', wave: 'triangle',
            notes: [[330, 0, .17, .39], [220, .19, .25, .43]],
        },
    };
    const warningOutcomes = new Set(['duplicate', 'conflict', 'duplicate_request', 'obsolete']);
    const soundPreference = 'valimex-admin-reception-sound-muted';
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    let busy = false;
    let pendingScan;
    let pendingRemoval;
    let selectionConfirmation;
    let removalSubmitting = false;
    let historyRequest = 0;
    let resultTimer;
    let resultVersion = 0;
    let audio;
    let audioResuming;
    let muted = false;
    let reader;
    let readerRun = 0;
    let lastCameraScan;
    let readerReady = Promise.resolve();
    let readerStopping = Promise.resolve();
    let qrLoader;

    const focusField = () => {
        if (!camera.classList.contains('show')) input.focus({preventScroll: true});
    };
    const scanBlocked = () => busy || resultDialog.open || Boolean(selectionConfirmation);
    const requestKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), digit => digit.toString(16).padStart(2, '0')).join('');

    function enableSound() {
        if (!AudioContext || muted || audioResuming) return;
        try {
            audio ??= new AudioContext();
            if (audio.state !== 'running') {
                audioResuming = audio.resume().catch(() => {}).finally(() => { audioResuming = undefined; });
            }
        } catch {
            // Visual feedback is still available when the browser blocks audio.
        }
    }

    function renderSoundToggle() {
        soundToggle.setAttribute('aria-pressed', String(!muted));
        soundToggle.querySelector('i').className = muted ? 'ti ti-volume-off' : 'ti ti-volume';
        soundToggle.querySelector('span').textContent = muted ? 'Son coupé' : 'Son activé';
    }

    if (AudioContext) {
        try { muted = localStorage.getItem(soundPreference) === 'true'; } catch {}
        renderSoundToggle();
        soundToggle.hidden = false;
        soundToggle.addEventListener('click', () => {
            muted = !muted;
            try { localStorage.setItem(soundPreference, String(muted)); } catch {}
            renderSoundToggle();
        });
        document.addEventListener('click', enableSound);
        document.addEventListener('keydown', enableSound);
    }

    async function playScanTone(tone, version) {
        if (muted || !audio) return;
        await audioResuming;
        if (muted || audio.state !== 'running' || !resultDialog.open || version !== resultVersion) return;
        try {
            const start = audio.currentTime + .015;
            const {wave, notes} = scanOutcomes[tone];
            for (const [frequency, offset, duration, level] of notes) {
                const time = start + offset;
                const oscillator = audio.createOscillator();
                const volume = audio.createGain();
                oscillator.type = wave;
                oscillator.frequency.value = frequency;
                volume.gain.setValueAtTime(.001, time);
                volume.gain.exponentialRampToValueAtTime(level, time + .012);
                volume.gain.exponentialRampToValueAtTime(level * .7, time + .06);
                volume.gain.exponentialRampToValueAtTime(.001, time + duration);
                oscillator.connect(volume).connect(audio.destination);
                oscillator.addEventListener('ended', () => { oscillator.disconnect(); volume.disconnect(); }, {once: true});
                oscillator.start(time);
                oscillator.stop(time + duration);
            }
        } catch {
            // A missing audio output does not interrupt scanning.
        }
    }

    function dismissScanResult() {
        if (!resultDialog.open) return;
        clearTimeout(resultTimer);
        const success = resultDialog.dataset.tone === 'success';
        if (success) input.value = '';
        resultDialog.close();
        syncScanControls();
        if (camera.classList.contains('show')) {
            if (lastCameraScan) lastCameraScan.time = Date.now();
        } else {
            focusField();
            if (!success) input.select();
        }
    }

    function showScanResult(tone, message, tracking) {
        resultDialog.dataset.tone = tone;
        resultTitle.textContent = scanOutcomes[tone].title;
        resultMessage.textContent = message;
        resultTracking.querySelector('strong').textContent = tracking;
        resultTracking.hidden = !tracking;
        resultClose.hidden = tone === 'success';
        resultDialog.showModal();
        // A scanner's Enter suffix must not acknowledge a warning or error.
        resultBody.focus({preventScroll: true});
        if (tone === 'success') resultTimer = setTimeout(dismissScanResult, 1000);
        playScanTone(tone, ++resultVersion);
    }

    resultClose.addEventListener('click', dismissScanResult);
    resultDialog.addEventListener('cancel', event => event.preventDefault());

    function feedbackMessage(text, tone) {
        const icons = {success: 'ti-circle-check', warning: 'ti-alert-triangle', danger: 'ti-circle-x'};
        feedback.className = 'alert receipt-feedback mb-0 alert-' + tone;
        feedback.querySelector('i').className = 'ti ' + icons[tone];
        feedback.querySelector('span').textContent = text;
        feedback.hidden = false;
    }
    async function refreshHistory() {
        const id = ++historyRequest;
        try {
            const response = await fetch(history.dataset.fragment, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
            if (response.ok) {
                const html = await response.text();
                if (id === historyRequest) history.innerHTML = html;
            }
        } catch {
            // The server continues storing the audit even if this refresh fails.
        }
    }
    function setBusy(value) {
        busy = value;
        syncScanControls();
        syncSelection();
    }
    function syncScanControls() {
        scanButton.disabled = input.readOnly = scanBlocked();
    }
    function syncSelection() {
        const selection = Array.from(tableBody.querySelectorAll('input[type=checkbox]'));
        const count = selection.filter(field => field.checked).length;
        checkAll.disabled = !selection.length;
        checkAll.checked = count > 0 && count === selection.length;
        checkAll.indeterminate = count > 0 && count < selection.length;
        removeSelected.disabled = !count || busy;
        tableBody.querySelectorAll('[data-remove-parcel]').forEach(button => { button.disabled = busy; });
    }
    function syncCount() {
        const count = tableBody.rows.length;
        document.getElementById('total_scanne').textContent = count;
        document.getElementById('receipt-parcel-empty').hidden = count > 0;
        document.getElementById('receipt-parcels-scroll').hidden = !count;
        document.getElementById('receipt-delete-button').hidden = count > 0;
        document.getElementById('receipt-close-button').disabled = !count;
        syncSelection();
    }
    function appendParcel(parcel) {
        if (Array.from(tableBody.rows).some(row => row.dataset.parcelId === String(parcel.id))) return;
        const row = tableBody.insertRow(0);
        row.dataset.parcelId = parcel.id;
        const select = document.createElement('input');
        select.type = 'checkbox';
        select.className = 'form-check-input';
        select.name = 'colis_ids[]';
        select.value = parcel.id;
        select.setAttribute('aria-label', 'Sélectionner ' + parcel.code_suivi);
        row.insertCell().append(select);

        const link = document.createElement('a');
        link.href = 'Colis_Info?id=' + encodeURIComponent(parcel.code_suivi);
        link.className = 'fw-semibold';
        link.textContent = parcel.code_suivi;
        row.insertCell().append(link);
        for (const text of [parcel.produit, parcel.destinataire, parcel.ville, parcel.prix]) row.insertCell().textContent = text;
        for (let index = 0; index < 2; index++) {
            const badge = document.createElement('span');
            badge.className = 'badge';
            badge.dataset.parcelStatus = parcel.status_code;
            badge.style.cssText = parcel.status_style;
            badge.textContent = parcel.status_label;
            row.insertCell().append(badge);
        }
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-outline-danger';
        remove.dataset.removeParcel = parcel.id;
        remove.textContent = 'Retirer';
        row.insertCell().append(remove);
        syncCount();
    }
    async function post(form, body) {
        const response = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json'}});
        if (response.status === 403) throw new Error('Rechargez la page pour renouveler la session du formulaire.');
        if (!response.headers.get('Content-Type')?.includes('application/json')) {
            throw new Error('Le serveur n’a pas répondu. Vérifiez la connexion puis réessayez.');
        }
        return response.json();
    }
    async function scan(code) {
        code = code.trim();
        if (scanBlocked() || !code) return;
        if (!pendingScan || pendingScan.code !== code) {
            pendingScan = {code, key: requestKey()};
        }
        const request = new FormData(scanForm);
        request.set('code_suivi', code);
        request.set('request_key', pendingScan.key);
        feedback.hidden = true;
        setBusy(true);
        let tone = 'danger';
        let message;
        let tracking = code;
        try {
            const result = await post(scanForm, request);
            pendingScan = undefined;
            if (result.success === true && result.outcome === 'added' && result.colis) {
                appendParcel(result.colis);
                tone = 'success';
                tracking = result.colis.code_suivi;
                message = result.message || result.colis.status_label;
            } else {
                if (warningOutcomes.has(result.outcome)) tone = 'warning';
                message = result.message || 'Le colis n’a pas été ajouté.';
            }
            refreshHistory();
        } catch (error) {
            message = error instanceof TypeError ? 'Le serveur n’a pas répondu. Vérifiez la connexion puis réessayez.' : error.message;
        } finally {
            showScanResult(tone, message, tracking);
            setBusy(false);
        }
    }

    scanForm.addEventListener('submit', event => {
        event.preventDefault();
        scan(input.value);
    });
    checkAll.addEventListener('change', () => {
        tableBody.querySelectorAll('input[type=checkbox]').forEach(box => { box.checked = checkAll.checked; });
        syncSelection();
    });
    tableBody.addEventListener('change', syncSelection);

    function setRemovalError(message = '') {
        removeError.textContent = message;
        removeError.hidden = !message;
    }

    function setRemovalSubmitting(value) {
        removalSubmitting = removeConfirm.disabled = removeCancel.disabled = value;
        removeConfirm.textContent = value ? 'Retrait en cours…' : 'Retirer les colis';
        if (value) removeModal.focus();
    }

    async function remove(ids, fromSelection = false) {
        if (busy || !ids.length) return;
        const request = new FormData(removeForm);
        request.delete('colis_ids[]');
        ids.forEach(id => request.append('colis_ids[]', id));
        const selection = [...ids].sort().join(',');
        if (pendingRemoval?.selection !== selection) pendingRemoval = {selection, key: requestKey()};
        request.set('request_key', pendingRemoval.key);
        setBusy(true);
        if (fromSelection) {
            setRemovalError();
            setRemovalSubmitting(true);
        }
        let completed = false;
        try {
            const result = await post(removeForm, request);
            pendingRemoval = undefined;
            if (!result.success) throw new Error(result.message || 'Le retrait n’a pas pu être effectué.');
            for (const row of Array.from(tableBody.rows)) {
                if (ids.includes(row.dataset.parcelId)) row.remove();
            }
            syncCount();
            feedbackMessage(result.removed ? result.removed + ' colis retiré(s) du bon.' : 'Ces colis ne figurent plus sur le bon.', 'success');
            refreshHistory();
            completed = true;
        } catch (error) {
            if (fromSelection) {
                setRemovalError(error instanceof TypeError ? 'Le serveur n’a pas répondu. Vérifiez la connexion puis réessayez.' : error.message);
            } else {
                feedbackMessage(error.message, 'danger');
            }
        } finally {
            setBusy(false);
            if (fromSelection) {
                setRemovalSubmitting(false);
                if (completed) bootstrap.Modal.getInstance(removeModal).hide();
                else removeConfirm.focus();
            } else {
                focusField();
            }
        }
    }

    removeForm.addEventListener('submit', event => {
        event.preventDefault();
        if (scanBlocked()) return;
        const ids = new FormData(removeForm).getAll('colis_ids[]');
        if (!ids.length) return;
        selectionConfirmation = {ids, trigger: event.submitter ?? removeSelected};
        syncScanControls();
        setRemovalError();
        removeConfirm.disabled = true;
        removeCount.textContent = `${ids.length} colis sélectionné${ids.length === 1 ? '' : 's'}`;
        bootstrap.Modal.getOrCreateInstance(removeModal).show(selectionConfirmation.trigger);
    });
    removeConfirm.addEventListener('click', () => {
        if (selectionConfirmation) remove(selectionConfirmation.ids, true);
    });
    removeModal.addEventListener('shown.bs.modal', () => {
        removeConfirm.disabled = false;
        removeCancel.focus();
    });
    removeModal.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const last = event.shiftKey ? removeCancel : removeConfirm;
        const first = event.shiftKey ? removeConfirm : removeCancel;
        if (removeConfirm.disabled || document.activeElement === last) {
            event.preventDefault();
            if (!removeConfirm.disabled) first.focus();
        }
    });
    removeModal.addEventListener('hide.bs.modal', event => {
        if (removalSubmitting) event.preventDefault();
    });
    removeModal.addEventListener('hidden.bs.modal', () => {
        const trigger = selectionConfirmation?.trigger;
        selectionConfirmation = undefined;
        syncScanControls();
        if (trigger?.isConnected && !trigger.disabled) trigger.focus({preventScroll: true});
        else focusField();
    });
    tableBody.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-parcel]');
        if (button && !scanBlocked() && window.confirm('Retirer la sélection du bon de réception ?')) {
            remove([button.dataset.removeParcel]);
        }
    });

    function loadQrLibrary() {
        if (window.Html5Qrcode) return Promise.resolve();
        if (!qrLoader) {
            qrLoader = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                const failed = () => {
                    script.remove();
                    qrLoader = undefined;
                    reject(new Error('Le lecteur ne répond pas.'));
                };
                const timer = setTimeout(failed, 10000);
                script.onload = () => {
                    clearTimeout(timer);
                    if (window.Html5Qrcode) resolve();
                    else failed();
                };
                script.onerror = () => { clearTimeout(timer); failed(); };
                script.src = 'https://unpkg.com/html5-qrcode';
                document.head.append(script);
            });
        }
        return qrLoader;
    }

    async function stopReader(instance) {
        if (!instance) return;
        if (instance.isScanning) await instance.stop();
        instance.clear();
    }

    camera.addEventListener('shown.bs.modal', () => {
        const run = ++readerRun;
        lastCameraScan = undefined;
        cameraStatus.textContent = 'Initialisation de la caméra…';
        if (!navigator.mediaDevices?.getUserMedia) {
            cameraStatus.textContent = 'La caméra nécessite une connexion sécurisée et un navigateur compatible. Vous pouvez saisir le code manuellement.';
            return;
        }
        readerReady = (async () => {
            await Promise.all([readerStopping, loadQrLibrary()]);
            if (run !== readerRun) return;
            const current = new Html5Qrcode('reader');
            reader = current;
            await current.start({facingMode: 'environment'}, {fps: 10}, decoded => {
                const now = Date.now();
                if (run !== readerRun || scanBlocked() || (decoded === lastCameraScan?.code && now - lastCameraScan.time < 1600)) return;
                lastCameraScan = {code: decoded, time: now};
                scan(decoded);
            });
            if (run === readerRun) cameraStatus.textContent = 'Caméra active. Placez le code-barres dans le cadre.';
        })().catch(() => {
            if (run === readerRun) {
                cameraStatus.textContent = 'Caméra indisponible. Vérifiez l’autorisation du navigateur ou arrêtez pour saisir le code de suivi.';
            }
        });
    });
    camera.addEventListener('hide.bs.modal', () => {
        readerRun++;
        readerStopping = readerReady.then(() => {
            const current = reader;
            reader = undefined;
            return stopReader(current);
        }).catch(() => {});
    });
    camera.addEventListener('hidden.bs.modal', () => requestAnimationFrame(focusField));
    const confirmDelete = document.querySelector('#receipt-delete[data-receipt-auto]');
    if (confirmDelete) bootstrap.Modal.getOrCreateInstance(confirmDelete).show();
    syncSelection();
})();
