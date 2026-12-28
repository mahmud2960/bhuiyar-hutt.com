(() => {
    const narrow = window.matchMedia('(max-width: 767px)');
    for (const toggle of document.querySelectorAll('[data-order-panel-toggle]')) {
        const panels = toggle.getAttribute('aria-controls').split(/\s+/).map(id => document.getElementById(id)).filter(Boolean);
        if (!panels.length) continue;
        let expanded = toggle.dataset.startOpen === 'true';
        const sync = () => {
            toggle.hidden = !narrow.matches;
            toggle.setAttribute('aria-expanded', String(expanded || !narrow.matches));
            panels.forEach(panel => { panel.hidden = narrow.matches && !expanded; });
        };
        toggle.addEventListener('click', () => { expanded = !expanded; sync(); });
        if (narrow.addEventListener) narrow.addEventListener('change', sync);
        else narrow.addListener(sync);
        sync();
    }

    let active = null;
    const close = (restoreFocus = false) => {
        if (!active) return;
        const {trigger, options} = active;
        active = null;
        options.hidePopover?.();
        options.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) trigger.focus({preventScroll: true});
    };

    for (const dropdown of document.querySelectorAll('[data-order-status-dropdown]')) {
        const source = dropdown.nextElementSibling;
        const trigger = dropdown.querySelector('.order-status-trigger');
        const options = dropdown.querySelector('.order-status-options');
        if (!source?.matches('select[data-order-status-url]') || !trigger || !options) continue;

        // Keep the menu out of the scrollable table's layout and clipping area.
        if (typeof options.showPopover !== 'function') document.body.append(options);
        dropdown.hidden = false;
        source.hidden = true;
        trigger.addEventListener('click', () => {
            if (active?.trigger === trigger) return close(true);
            close();

            const margin = 8;
            const gap = 4;
            const rect = trigger.getBoundingClientRect();
            const width = Math.min(Math.max(rect.width, 172), document.documentElement.clientWidth - margin * 2);
            const below = document.documentElement.clientHeight - rect.bottom - margin - gap;
            const above = rect.top - margin - gap;
            const openAbove = below < 208 && above > below;
            options.style.width = `${width}px`;
            options.style.left = `${Math.max(margin, Math.min(rect.left, document.documentElement.clientWidth - width - margin))}px`;
            options.style.maxHeight = `min(13rem, ${Math.max(0, openAbove ? above : below)}px)`;
            options.hidden = false;
            options.showPopover?.();
            options.style.top = `${openAbove ? rect.top - gap - options.offsetHeight : rect.bottom + gap}px`;
            active = {trigger, options};
            trigger.setAttribute('aria-expanded', 'true');
            options.scrollTop = 0;
            options.querySelector('button:not(:disabled)')?.focus({preventScroll: true});
        });
        options.addEventListener('click', event => {
            const option = event.target.closest('[data-status-option]');
            if (!option || option.disabled) return;
            close(true);
            source.value = option.dataset.statusOption;
            source.dispatchEvent(new Event('change', {bubbles: true}));
        });
    }

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !active) return;
        event.preventDefault();
        close(true);
    });
    document.addEventListener('click', event => {
        if (active && !active.trigger.contains(event.target) && !active.options.contains(event.target)) close();
    });
    document.addEventListener('focusin', event => {
        if (active && !active.trigger.contains(event.target) && !active.options.contains(event.target)) close();
    });
    window.addEventListener('scroll', event => {
        if (active && (!(event.target instanceof Node) || !active.options.contains(event.target))) close();
    }, {capture: true, passive: true});
    window.addEventListener('resize', () => close());
})();
