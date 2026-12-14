(() => {
    const table = document.getElementById('vendeursTable');
    if (!table) return;

    const toggle = '[data-vendor-actions-toggle]';
    const tip = document.createElement('div');
    tip.className = 'admin-vendor-tooltip';
    tip.setAttribute('aria-hidden', 'true'); // The button already exposes the same accessible name.
    tip.hidden = true;
    document.body.append(tip);
    let owner, suppressFocus, pointer, suppressedPointer;

    const hide = () => {
        owner = null;
        tip.hidden = true;
    };
    const hideForLayout = () => {
        suppressedPointer = pointer;
        hide();
    };
    const show = button => {
        if (button.getAttribute('aria-expanded') === 'true') return;
        owner = button;
        tip.textContent = button.getAttribute('aria-label');
        tip.hidden = false;
        const rect = button.getBoundingClientRect();
        const center = rect.left + rect.width / 2 - tip.offsetWidth / 2;
        tip.style.left = Math.max(4, Math.min(center, window.innerWidth - tip.offsetWidth - 4)) + 'px';
        tip.style.top = (rect.top > tip.offsetHeight + 8 ? rect.top - tip.offsetHeight - 6 : rect.bottom + 6) + 'px';
    };
    table.addEventListener('pointerover', event => {
        const button = event.target.closest(toggle);
        if (button && event.pointerType !== 'touch' && !button.contains(event.relatedTarget)) {
            pointer = event.clientX + ',' + event.clientY;
            if (pointer !== suppressedPointer) show(button);
        }
    });
    table.addEventListener('pointerout', event => {
        if (owner?.contains(event.target) && !owner.contains(event.relatedTarget)) hide();
    });
    table.addEventListener('focusin', event => {
        if (event.target.matches(toggle) && event.target !== suppressFocus && event.target.matches(':focus-visible')) {
            show(event.target);
        }
    });
    table.addEventListener('focusout', event => {
        if (owner === event.target) hide();
    });
    const hideForMenu = event => {
        suppressFocus = event.target.closest('.dropdown')?.querySelector(toggle) ?? suppressFocus;
        hide();
    };
    table.addEventListener('click', hideForMenu, true);
    for (const event of ['show.bs.dropdown', 'hide.bs.dropdown', 'hidden.bs.dropdown']) table.addEventListener(event, hideForMenu);
    table.addEventListener('keydown', event => { if (event.key === 'Escape') hideForMenu(event); }, true);
    document.addEventListener('focusin', event => {
        if (suppressFocus && !suppressFocus.closest('.dropdown')?.contains(event.target)) suppressFocus = null;
    }, true);
    window.addEventListener('pointermove', event => {
        pointer = event.clientX + ',' + event.clientY;
        if (suppressedPointer !== pointer) suppressedPointer = null;
    }, {passive: true});
    window.addEventListener('scroll', hideForLayout, {capture: true, passive: true});
    window.addEventListener('resize', hideForLayout);
    window.addEventListener('blur', hide);
    window.jQuery(table).on('preDraw.dt', hideForLayout);

    table.addEventListener('submit', event => {
        const form = event.target.closest('[data-vendor-open]');
        if (!form || !window.crypto?.getRandomValues || !('BroadcastChannel' in window)) return;
        const id = [...crypto.getRandomValues(new Uint8Array(16))].map(byte => byte.toString(16).padStart(2, '0')).join('');
        const name = 'valimex-vendor-' + id;
        const tab = window.open('', name);
        if (!tab) return;
        tab.opener = null;
        const channel = new BroadcastChannel(name);
        channel.onmessage = event => {
            if (event.data !== 'ended') return;
            window.focus();
            tab.close();
            channel.close();
        };
        setTimeout(() => channel.close(), 12 * 60 * 1000);
        const input = document.createElement('input');
        Object.assign(input, {type: 'hidden', name: 'return_channel', value: id});
        form.target = name;
        form.removeAttribute('rel');
        form.append(input);
        setTimeout(() => {
            input.remove();
            form.target = '_blank';
            form.rel = 'noopener';
        }, 0);
    });
})();
