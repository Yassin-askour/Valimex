(() => {
    const root = document.documentElement;
    const workspace = document.querySelector('.layout-page');
    const menu = document.getElementById('layout-menu');
    const mainToggle = document.querySelector('.admin-menu-toggle');
    const drawerToggle = document.querySelector('.admin-drawer-toggle');
    const themeToggle = document.querySelector('[data-admin-theme]');
    const mobile = window.matchMedia('(max-width: 1199.98px)');
    const courier = root.classList.contains('valimex-courier');
    const preference = courier ? 'valimex-courier-menu-collapsed' : 'valimex-admin-menu-collapsed';
    const links = '.menu-inner > .menu-item > .menu-link';

    if ((!courier && !root.classList.contains('valimex-admin')) || !menu || !mainToggle || !drawerToggle) return;

    if (themeToggle && window.templateCustomizer) {
        themeToggle.hidden = false;
        themeToggle.addEventListener('click', () => {
            window.templateCustomizer.setStyle(root.classList.contains('dark-style') ? 'light' : 'dark');
        });
    }

    const isRail = () => !mobile.matches && root.classList.contains('layout-menu-collapsed');
    const isDrawerOpen = () => mobile.matches && root.classList.contains('layout-menu-expanded');

    const tooltips = window.bootstrap?.Tooltip
        ? [...menu.querySelectorAll(links)].map(link => new window.bootstrap.Tooltip(link, {
            title: link.getAttribute('aria-label'),
            placement: 'right',
            container: document.body,
            customClass: 'admin-rail-tooltip',
            offset: [0, 17],
        }))
        : [];

    let previousRail;
    const syncMenu = () => {
        const rail = isRail();
        const drawer = isDrawerOpen();
        menu.inert = mobile.matches && !drawer;
        drawerToggle.setAttribute('aria-expanded', String(drawer));
        drawerToggle.setAttribute('aria-label', drawer ? 'Fermer le menu' : 'Ouvrir le menu');
        mainToggle.setAttribute('aria-expanded', String(mobile.matches ? drawer : !rail));
        mainToggle.setAttribute('aria-label', mobile.matches ? 'Fermer le menu' : rail ? 'Agrandir le menu' : 'Réduire le menu');
        mainToggle.firstElementChild.className = 'ti ' + (
            mobile.matches ? 'ti-x' : rail ? 'ti-layout-sidebar-left-expand' : 'ti-layout-sidebar-left-collapse'
        );
        if (rail !== previousRail) {
            tooltips.forEach(tooltip => {
                if (rail) tooltip.enable();
                else {
                    tooltip.hide();
                    tooltip.disable();
                }
            });
            previousRail = rail;
        }
        menu.querySelectorAll('.menu-toggle[aria-controls]').forEach(link => {
            link.setAttribute('aria-expanded', String(!rail && link.parentElement.classList.contains('open')));
        });
        if (themeToggle) {
            const dark = root.classList.contains('dark-style');
            themeToggle.setAttribute('aria-pressed', String(dark));
            themeToggle.dataset.adminTooltip = dark ? 'Passer en mode clair' : 'Passer en mode sombre';
            themeToggle.firstElementChild.className = 'ti ' + (dark ? 'ti-sun' : 'ti-moon');
        }
    };

    const persistRail = (collapsed) => {
        window.Helpers?.setCollapsed(collapsed, false);
        try { localStorage.setItem(preference, String(collapsed)); } catch {}
        syncMenu();
    };
    const restoreRail = () => {
        if (mobile.matches) return;
        try { window.Helpers?.setCollapsed(localStorage.getItem(preference) === 'true', false); } catch {}
    };
    const closeDrawer = () => {
        window.Helpers?.setCollapsed(true, false);
        syncMenu();
        drawerToggle.focus();
    };
    let overlay = document.querySelector('.layout-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'layout-overlay';
        document.querySelector('.layout-wrapper')?.append(overlay);
    }

    mainToggle.addEventListener('click', () => {
        if (mobile.matches) closeDrawer();
        else persistRail(!isRail());
    });
    drawerToggle.addEventListener('click', () => {
        if (isDrawerOpen()) closeDrawer();
        else {
            window.Helpers?.setCollapsed(false, false);
            syncMenu();
            mainToggle.focus();
        }
    });
    menu.addEventListener('click', event => {
        const link = event.target.closest(links + '.menu-toggle');
        if (!link || !isRail()) return;
        event.preventDefault();
        event.stopPropagation();
        persistRail(false);
        window.Helpers?.mainMenu?.open(link);
        syncMenu();
    }, true);
    menu.addEventListener('keydown', event => {
        if (event.key === ' ' && event.target.matches('.menu-toggle[role="button"]')) {
            event.preventDefault();
            event.target.click();
        }
        if (event.key === 'Tab' && isDrawerOpen()) {
            const controls = [...menu.querySelectorAll('a[href], button:not([disabled])')].filter(el => el.getClientRects().length);
            const first = controls[0];
            const last = controls.at(-1);
            if ((event.shiftKey && event.target === first) || (!event.shiftKey && event.target === last)) {
                event.preventDefault();
                (event.shiftKey ? last : first)?.focus();
            }
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (isDrawerOpen()) closeDrawer();
        else if (isRail()) tooltips.forEach(tooltip => tooltip.hide());
    });
    overlay.addEventListener('click', () => {
        if (mobile.matches) closeDrawer();
    });
    mobile.addEventListener('change', () => {
        if (mobile.matches) window.Helpers?.setCollapsed(true, false);
        else restoreRail();
        syncMenu();
    });
    new MutationObserver(syncMenu).observe(root, { attributes: true, attributeFilter: ['class'] });
    new MutationObserver(syncMenu).observe(menu.querySelector('.menu-inner'), {
        attributes: true, attributeFilter: ['class'], subtree: true
    });
    restoreRail();
    syncMenu();

    const controlTooltips = new Map();
    const syncTooltips = () => {
        if (!window.bootstrap?.Tooltip) return;
        for (const [control, tooltip] of controlTooltips) {
            if (control.isConnected) continue;
            tooltip.dispose();
            controlTooltips.delete(control);
        }
        document.querySelectorAll('[data-admin-tooltip]').forEach(control => {
            if (control.matches('[data-vendor-actions-toggle]')) return;
            if (controlTooltips.has(control)) return;
            const tooltip = new window.bootstrap.Tooltip(control, {
                title: () => control.dataset.adminTooltip || control.getAttribute('aria-label'),
                container: document.body,
                customClass: 'admin-control-tooltip',
            });
            controlTooltips.set(control, tooltip);
        });
    };
    document.addEventListener('click', event => {
        controlTooltips.get(event.target.closest('[data-admin-tooltip]'))?.hide();
    });
    syncTooltips();

    if (!workspace) return;
    const contentId = courier ? 'livreur-content' : 'admin-content';
    const primaryContent = workspace.querySelector(`#${contentId}, .content-wrapper > .container-p-y, :scope > main`) ?? workspace;
    primaryContent.id ||= contentId;
    primaryContent.tabIndex = -1;
    document.querySelector('.admin-skip')?.addEventListener('click', event => {
        event.preventDefault();
        primaryContent.focus();
        primaryContent.scrollIntoView();
    });
    workspace.addEventListener('keydown', event => {
        if (event.target.matches('.dropzone-style .dz-message[role="button"]')
            && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            event.target.click();
        }
    });

    const actionNames = {
        'ti-eye': 'Voir le détail',
        'ti-edit': 'Modifier',
        'ti-pencil': 'Modifier',
        'ti-trash': 'Supprimer',
        'ti-dots': 'Afficher les actions',
        'ti-dots-vertical': 'Afficher les actions',
        'ti-download': 'Télécharger',
        'ti-printer': 'Imprimer',
        'ti-history': 'Afficher l’historique',
        'ti-file-text': 'Voir le document',
        'ti-plus': 'Ajouter',
        'ti-check': 'Valider',
        'ti-search': 'Rechercher',
        'ti-filter': 'Filtrer',
        'ti-x': 'Fermer',
    };
    let scheduled = false;
    const enhanceWorkspace = () => {
        scheduled = false;
        workspace.querySelectorAll(':is(.content-wrapper, main, .modal) :is(a,button)').forEach(element => {
            if (element.matches('[data-vendor-actions-toggle]') || element.hasAttribute('aria-labelledby') || element.textContent.trim()) return;
            const icon = element.querySelector('.ti');
            const iconName = icon && [...icon.classList].find(name => actionNames[name]);
            const label = element.getAttribute('aria-label') || element.title
                || element.getAttribute('data-bs-original-title') || actionNames[iconName]
                || (element.matches('.btn-close') ? 'Fermer' : '')
                || (element.matches('[data-bs-toggle="dropdown"]') ? 'Afficher les actions' : '');
            if (!label) return;
            if (!element.hasAttribute('aria-label')) element.setAttribute('aria-label', label);
            if (!element.matches('[data-bs-toggle="tooltip"], [data-bs-original-title], .btn-close')) {
                element.setAttribute('data-admin-tooltip', element.dataset.adminTooltip || label);
            }
        });
        workspace.querySelectorAll('table').forEach(table => {
            if (table.closest('td') || table.matches('.directory-table')) return;
            if ((table.tHead?.rows[0]?.cells.length ?? 0) < 4) return;
            let region = table.parentElement;
            if (!region.matches('.table-responsive, .admin-table-scroll, .admin-parcel-table-scroll, .dataTables_scrollBody, .dt-scroll-body')) {
                region = document.createElement('div');
                region.className = 'admin-table-scroll';
                table.before(region);
                region.append(table);
            }
            if (!region.hasAttribute('tabindex')) {
                region.tabIndex = 0;
                region.setAttribute('role', 'region');
                region.setAttribute('aria-label', 'Tableau défilant');
            }
        });
        if (window.bootstrap?.Dropdown) {
            workspace.querySelectorAll(':is(.table-responsive, .admin-table-scroll, .admin-parcel-table-scroll) td [data-bs-toggle="dropdown"]')
                .forEach(control => {
                    window.bootstrap.Dropdown.getOrCreateInstance(control, {
                        popperConfig: defaults => ({ ...defaults, strategy: 'fixed' }),
                    });
                });
        }
        syncTooltips();
    };
    new MutationObserver(() => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(enhanceWorkspace);
    }).observe(workspace, { childList: true, subtree: true });
    enhanceWorkspace();
})();
