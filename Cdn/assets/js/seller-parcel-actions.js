(() => {
    const table = document.getElementById('Table');
    const archiveModal = document.getElementById('seller-parcel-archive-modal');
    const archiveForm = archiveModal?.querySelector('form');
    const feedback = document.getElementById('seller-parcel-archive-feedback');
    const menuToggle = '[data-seller-parcel-menu-toggle]';
    let menu;
    let trigger;
    let modalOpener;
    let activeRequest = false;

    function closeMenu(returnFocus = false) {
        if (!menu) return;
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (trigger.isConnected) {
            trigger.parentElement.append(menu);
            if (returnFocus) trigger.focus({preventScroll: true});
        } else {
            menu.remove();
        }
        menu = trigger = null;
    }

    function openMenu(button, last = false) {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) return;
        closeMenu();
        menu = panel;
        trigger = button;
        trigger.setAttribute('aria-expanded', 'true');
        document.body.append(menu);
        const anchor = trigger.getBoundingClientRect();
        const edge = 8;
        const gap = 6;
        const viewportWidth = document.documentElement.clientWidth;
        const below = window.innerHeight - anchor.bottom - gap - edge;
        const above = anchor.top - gap - edge;
        menu.style.maxHeight = '';
        menu.hidden = false;
        const dropUp = menu.offsetHeight > below && above > below;
        menu.style.maxHeight = `${Math.max(0, dropUp ? above : below)}px`;
        menu.style.left = `${Math.max(edge, Math.min(anchor.right - menu.offsetWidth, viewportWidth - menu.offsetWidth - edge))}px`;
        menu.style.top = `${dropUp ? anchor.top - gap - menu.offsetHeight : anchor.bottom + gap}px`;
        const items = [...menu.querySelectorAll('[role="menuitem"]')];
        items.forEach(item => { item.tabIndex = -1; });
        items[last ? items.length - 1 : 0]?.focus({preventScroll: true});
    }

    function confirmArchive(action, button, opener) {
        if (!archiveForm) return;
        const restore = action === 'restore';
        modalOpener = opener;
        archiveForm.elements.expedition_id.value = button.dataset.parcelId;
        archiveForm.elements.archive_action.value = action;
        archiveModal.querySelector('[data-seller-archive-reference]').textContent = button.dataset.parcelCode;
        archiveModal.querySelector('#seller-parcel-archive-title').textContent = restore ? 'Restaurer ce colis ?' : 'Archiver ce colis ?';
        archiveModal.querySelector('#seller-parcel-archive-description').textContent = restore
            ? 'Le colis revient dans vos expéditions avec son statut actuel.'
            : 'Le colis sera déplacé vers « Colis archivés ». Vous pourrez le restaurer à tout moment. La livraison et le suivi continuent.';
        archiveForm.querySelector('button[type="submit"]').textContent = restore ? 'Restaurer' : 'Archiver';
        archiveModal.querySelector('[data-seller-archive-error]').hidden = true;
        bootstrap.Modal.getOrCreateInstance(archiveModal).show();
    }

    document.addEventListener('click', event => {
        const toggle = event.target.closest(menuToggle);
        if (toggle) {
            if (trigger === toggle) closeMenu();
            else openMenu(toggle);
            return;
        }

        const archiveAction = event.target.closest('[data-seller-parcel-archive]');
        if (archiveAction) {
            const opener = trigger || archiveAction;
            closeMenu(true);
            confirmArchive(archiveAction.dataset.sellerParcelArchive, archiveAction, opener);
            return;
        }

        const item = menu?.contains(event.target) && event.target.closest('[role="menuitem"]');
        if (!item) return;
        const {sellerParcelAction, id} = item.dataset;
        closeMenu(true);
        if (sellerParcelAction === 'register') Coli_Enregistree(id);
        if (sellerParcelAction === 'request-return') Statu_Retour(id, 'Demande Retour');
        if (sellerParcelAction === 'confirm-return') Statu_Retour(id, 'Retourné');
    });

    document.addEventListener('pointerdown', event => {
        if (menu && !menu.contains(event.target) && !trigger.contains(event.target)) closeMenu();
    });

    document.addEventListener('keydown', event => {
        const toggle = event.target.closest(menuToggle);
        if (toggle && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            openMenu(toggle, event.key === 'ArrowUp');
            return;
        }
        if (!menu || (!menu.contains(event.target) && event.target !== trigger)) return;
        if (event.key === 'Escape' || event.key === 'Tab') {
            if (event.key === 'Escape') event.preventDefault();
            closeMenu(true);
            return;
        }
        if (!['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const items = [...menu.querySelectorAll('[role="menuitem"]')];
        const current = items.indexOf(document.activeElement);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? items.length - 1
            : (current + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items[next]?.focus();
    });

    window.addEventListener('scroll', event => {
        if (menu && (!(event.target instanceof Node) || !menu.contains(event.target))) closeMenu();
    }, {capture: true, passive: true});
    window.addEventListener('resize', () => closeMenu());
    if (table) window.jQuery(table).on('preDraw.dt', () => closeMenu());

    if (!archiveForm) return;
    archiveModal.addEventListener('shown.bs.modal', () => archiveForm.querySelector('.modal-footer [data-bs-dismiss]').focus());
    archiveModal.addEventListener('hide.bs.modal', event => { if (activeRequest) event.preventDefault(); });
    archiveModal.addEventListener('hidden.bs.modal', () => modalOpener?.focus({preventScroll: true}));

    if (!table || !feedback) return;
    archiveForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (activeRequest) return;
        activeRequest = true;
        const submit = archiveForm.querySelector('button[type="submit"]');
        const error = archiveModal.querySelector('[data-seller-archive-error]');
        submit.disabled = true;
        error.hidden = true;
        try {
            const response = await fetch(archiveForm.action, {
                method: 'POST', headers: {Accept: 'application/json'}, body: new FormData(archiveForm),
            });
            const json = response.headers.get('Content-Type')?.includes('application/json') ? await response.json() : null;
            if (!response.ok || !json?.success) {
                throw new Error(json?.message || (response.status === 403 || response.redirected
                    ? 'Votre session a expiré. Rechargez la page et réessayez.'
                    : 'L’action a échoué. Veuillez réessayer.'));
            }
            activeRequest = false;
            modalOpener = null;
            archiveModal.addEventListener('hidden.bs.modal', () => {
                feedback.textContent = json.message;
                feedback.hidden = false;
                feedback.focus({preventScroll: true});
            }, {once: true});
            bootstrap.Modal.getInstance(archiveModal).hide();
            window.jQuery(table).DataTable().ajax.reload();
        } catch (failure) {
            error.textContent = failure.message || 'L’action a échoué. Veuillez réessayer.';
            error.hidden = false;
        } finally {
            activeRequest = false;
            submit.disabled = false;
        }
    });
})();
