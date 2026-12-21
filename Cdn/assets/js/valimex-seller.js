(() => {
    const root = document.documentElement;
    if (!root.classList.contains('valimex-seller')) return;

    const workspace = document.querySelector('.content-wrapper');
    const menu = document.getElementById('layout-menu');
    const menuToggle = document.querySelector('.seller-nav-toggle');
    const mobile = window.matchMedia('(max-width: 1199.98px)');
    const themeToggle = document.querySelector('[data-seller-theme-toggle]');

    const pickupLink = menu?.querySelector('.seller-pickup-link');
    if (pickupLink) {
        const endpoint = new URL(pickupLink.href);
        endpoint.searchParams.set('pickup', 'count');
        const number = new Intl.NumberFormat('fr-FR');
        const badges = [...pickupLink.querySelectorAll('[data-seller-pickup-count]')];
        const description = document.getElementById('seller-pickup-count-description');
        let revision = 0;
        const updatePickupCounts = counts => {
            if (!counts || ![counts.eligible, counts.stockEligible].every(value => Number.isInteger(value) && value >= 0)) return;
            for (const badge of badges) {
                const count = counts[badge.dataset.sellerPickupCount];
                badge.hidden = count === 0;
                badge.querySelector('b').textContent = number.format(count);
            }
            const labels = [];
            if (counts.eligible) labels.push(number.format(counts.eligible) + ' colis éligible(s)');
            if (counts.stockEligible) labels.push(number.format(counts.stockEligible) + ' unité(s) de stock en attente');
            description.textContent = labels.join(' · ');
            if (labels.length) pickupLink.setAttribute('aria-describedby', description.id);
            else pickupLink.removeAttribute('aria-describedby');
        };
        document.addEventListener('seller:pickup-count', event => {
            revision++;
            updatePickupCounts(event.detail);
        });
        async function refreshPickupCount() {
            if (document.hidden) return;
            const requestRevision = ++revision;
            try {
                const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
                if (!response.ok || response.redirected) return;
                const counts = await response.json();
                if (revision === requestRevision) updatePickupCounts(counts);
            } catch {
                // Keep the last known count until the next refresh.
            }
        }
        window.addEventListener('pageshow', event => { if (event.persisted) refreshPickupCount(); });
        document.addEventListener('visibilitychange', refreshPickupCount);
        setInterval(refreshPickupCount, 20000);
    }

    if (themeToggle && window.templateCustomizer) {
        const dark = window.templateCustomizer.settings.style === 'dark';
        themeToggle.hidden = false;
        themeToggle.setAttribute('aria-pressed', String(dark));
        themeToggle.addEventListener('click', () => window.templateCustomizer.setStyle(dark ? 'light' : 'dark'));
    }

    if (menu && menuToggle) {
        const sidebarToggle = menu.querySelector('.seller-menu-toggle');
        const topLevelLink = '.menu-inner > .menu-item > .menu-link';
        const isRail = () => !mobile.matches && root.classList.contains('layout-menu-collapsed');
        const tooltips = window.bootstrap?.Tooltip
            ? [...menu.querySelectorAll(topLevelLink)].map(link => new window.bootstrap.Tooltip(link, {
                title: link.getAttribute('aria-label'),
                container: document.body,
                placement: 'right',
                offset: [0, 18],
            }))
            : [];
        let wasRail;

        const refreshSubmenus = () => {
            const rail = isRail();
            menu.querySelectorAll('.menu-toggle[aria-controls]').forEach((link) => {
                link.setAttribute('aria-expanded', String(!rail && link.parentElement.classList.contains('open')));
            });
        };
        const refreshMenu = () => {
            const expanded = mobile.matches && root.classList.contains('layout-menu-expanded');
            const rail = isRail();
            menu.inert = mobile.matches && !expanded;
            menuToggle.setAttribute('aria-expanded', String(expanded));
            menuToggle.setAttribute('aria-label', expanded ? 'Fermer le menu vendeur' : 'Ouvrir le menu vendeur');
            sidebarToggle.setAttribute('aria-expanded', String(mobile.matches ? expanded : !rail));
            sidebarToggle.setAttribute('aria-label', mobile.matches ? 'Fermer le menu vendeur'
                : rail ? 'Agrandir le menu vendeur' : 'Réduire le menu vendeur');

            if (rail !== wasRail) {
                tooltips.forEach(tooltip => {
                    if (rail) {
                        tooltip.enable();
                    } else {
                        tooltip.hide();
                        tooltip.disable();
                    }
                });
                wasRail = rail;
                refreshSubmenus();
            }
        };
        new MutationObserver(refreshMenu).observe(root, { attributes: true, attributeFilter: ['class'] });
        new MutationObserver(refreshSubmenus).observe(menu, { subtree: true, attributes: true, attributeFilter: ['class'] });
        mobile.addEventListener('change', () => {
            if (!mobile.matches && window.config?.enableMenuLocalStorage) {
                try {
                    const preference = localStorage.getItem('templateCustomizer-' + window.templateName + '--LayoutCollapsed');
                    if (preference !== null) window.Helpers.setCollapsed(preference === 'true', false);
                } catch {}
            }
            refreshMenu();
        });
        menu.addEventListener('click', (event) => {
            const link = event.target.closest(topLevelLink + '.menu-toggle');
            if (!link || !isRail()) return;
            event.preventDefault();
            event.stopPropagation();
            sidebarToggle.click();
            window.Helpers.mainMenu.open(link);
        }, true);
        menu.addEventListener('keydown', (event) => {
            if (event.key === ' ' && event.target.matches('.menu-toggle[role="button"]')) {
                event.preventDefault();
                event.target.click();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mobile.matches && root.classList.contains('layout-menu-expanded')) {
                window.Helpers?.setCollapsed(true);
                menuToggle.focus();
            } else if (event.key === 'Escape' && isRail()) {
                tooltips.forEach(tooltip => tooltip.hide());
            }
        });
        refreshMenu();
        refreshSubmenus();
    }

    if (!workspace) return;

    const tableLanguage = window.jQuery?.fn.dataTable?.defaults?.oLanguage;
    if (tableLanguage) {
        Object.assign(tableLanguage, {
            sEmptyTable: 'Aucune donnée à afficher.',
            sZeroRecords: 'Aucun résultat pour ces filtres.',
            sLoadingRecords: 'Chargement…',
            sProcessing: 'Chargement…',
            sSearch: 'Rechercher',
            sLengthMenu: '_MENU_ lignes par page',
            sInfo: '_START_ à _END_ sur _TOTAL_ résultats',
            sInfoEmpty: '0 résultat',
            sInfoFiltered: '(sur _MAX_ résultats au total)',
        });
    }

    workspace.addEventListener('keydown', (event) => {
        if (event.target.id === 'dropzoneTrigger' && ['Enter', ' '].includes(event.key)) {
            event.preventDefault();
            event.target.click();
        }
    });
    workspace.addEventListener('click', (event) => {
        const option = event.target.closest('[data-seller-days]');
        if (!option) return;
        const dropdown = option.closest('.dropdown');
        dropdown.querySelectorAll('[data-seller-days]').forEach((item) => {
            item.setAttribute('aria-pressed', String(item === option));
        });
        const period = dropdown.querySelector('[data-seller-period]');
        if (period) period.textContent = option.textContent.trim();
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
        'ti-search': 'Rechercher',
        'ti-filter': 'Filtrer',
        'ti-x': 'Fermer',
    };

    const labelControls = () => {
        workspace.querySelectorAll('a, button, input[type="checkbox"], select').forEach((element) => {
            if (element.hasAttribute('aria-label') || element.hasAttribute('aria-labelledby') || element.labels?.length) return;
            if (element.matches('a, button') && element.textContent.trim()) return;
            const title = element.getAttribute('title') || element.getAttribute('data-bs-original-title');
            const icon = element.querySelector('.ti');
            const iconName = icon && [...icon.classList].find((name) => actionNames[name]);
            const label = title || actionNames[iconName]
                || (element.matches('.btn-close') ? 'Fermer' : '')
                || (element.id === 'selectAll' ? 'Sélectionner tous les colis' : '')
                || (element.matches('td input[type="checkbox"]') ? 'Sélectionner la ligne' : '')
                || (element.matches('[data-bs-toggle="dropdown"]') ? 'Afficher les actions' : '');
            if (label) element.setAttribute('aria-label', label);
        });
    };

    const prepareTables = () => {
        workspace.querySelectorAll('table').forEach((table) => {
            if (table.closest('td, .dataTables_scrollHead, .dt-scroll-head, .dataTables_scrollFoot, .dt-scroll-foot')) return;
            const columns = [...(table.tHead?.rows[0]?.cells ?? [])].filter((cell) => !cell.classList.contains('d-none'));
            if (columns.length < 4) return;
            const selector = '.table-responsive, .seller-table-scroll, .dataTables_scrollBody, .dt-scroll-body';
            let region = table.parentElement;
            if (!region.matches(selector) && !table.closest('.dataTables_scrollBody, .dt-scroll-body')) {
                region = document.createElement('div');
                region.className = 'seller-table-scroll';
                table.before(region);
                region.append(table);
            }

            if (columns.length > 5) {
                table.classList.add('seller-wide-table');
                table.style.setProperty('--seller-table-width', Math.min(72, Math.max(42, columns.length * 5.7)) + 'rem');
            }
            region.tabIndex = 0;
            region.setAttribute('role', 'region');
            const caption = table.caption?.textContent.trim();
            const cardTitle = table.closest('.card')?.querySelector('.card-header h5, .card-header h4')?.textContent.trim();
            if (!region.hasAttribute('aria-labelledby')) {
                region.setAttribute('aria-label', caption || cardTitle || 'Tableau de données');
            }
        });
    };

    let scheduled = false;
    const refresh = () => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            prepareTables();
            labelControls();
        });
    };
    new MutationObserver(refresh).observe(workspace, { childList: true, subtree: true });
    if (window.jQuery) window.jQuery(document).on('init.dt draw.dt', refresh);
    refresh();
})();
