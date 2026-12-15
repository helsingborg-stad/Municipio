(() => {
    const { __ } = wp.i18n;
    const config = window.modularityFrontend;
    const areas = Object.entries(config.areas);
    const types = Object.entries(config.types).sort((a, b) => a[1].label.localeCompare(b[1].label));
    const slots = new Map();
    let area, anchor, busy = false, searchController;

    function el(tag, text = '', className = '') {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text;
        return node;
    }

    const tip = el('div', '', 'modularity-frontend-editor-tip');
    tip.id = 'modularity-frontend-editor-tip';
    tip.popover = 'hint';
    if (tip.popover !== 'hint') tip.popover = 'manual';
    tip.setAttribute('role', 'tooltip');
    const panel = el('section', '', 'modularity-frontend-editor modularity-frontend-editor-panel');
    panel.popover = 'auto';
    panel.id = 'modularity-frontend-editor-panel';
    const dock = el('nav', '', 'modularity-frontend-editor modularity-frontend-editor-dock');
    dock.setAttribute('aria-label', __('Module editing', 'municipio'));
    const status = el('span');
    status.setAttribute('role', 'status');
    document.body.append(dock, panel, tip);

    function position(node, source) {
        const rect = source.getBoundingClientRect();
        const height = node.offsetHeight;
        const below = rect.bottom + 8;
        const above = rect.top - height - 8;
        const top = below + height > innerHeight - 12 && above > 12 ? above : below;
        node.style.left = Math.max(12, Math.min(rect.left, innerWidth - node.offsetWidth - 12)) + 'px';
        node.style.top = Math.max(12, Math.min(top, innerHeight - height - 12)) + 'px';
    }

    function button(label, action, icon = '') {
        const node = el('button');
        node.append(icon || label);
        node.type = 'button';
        node.onclick = action;
        if (icon) {
            node.setAttribute('aria-label', label);
            node.className = 'modularity-frontend-editor-icon';
            const show = () => {
                if (!node.isConnected) return;
                tip.textContent = label;
                tip.showPopover();
                position(tip, node);
            };
            node.onmouseenter = show;
            node.onfocus = () => { if (node.matches(':focus-visible')) show(); };
            node.onmouseleave = node.onblur = node.onpointerdown = () => tip.hidePopover();
        }
        return node;
    }

    function select(label, choices, value, change) {
        const input = el('select');
        input.setAttribute('aria-label', label);
        for (const [key, name] of choices) input.add(new Option(name, key));
        input.value = value;
        input.onchange = () => change(input.value);
        return input;
    }

    let selectedSidebar;
    const resizedColumns = new Map();
    function resizeColumn(column, size) {
        const original = [...column.classList].find(name => /^o-layout-grid--col-span-\d+@md$/.test(name));
        if (!original) return;
        const temporary = 'o-layout-grid--col-span-' + size + '@md';
        resizedColumns.set(column, {original, temporary});
        column.classList.replace(original, temporary);
    }
    function clearSelection() {
        if (!selectedSidebar) return;
        if (selectedSidebar.classList.contains('modularity-frontend-editor-placeholder')) {
            selectedSidebar.remove();
        } else {
            selectedSidebar.classList.remove('modularity-frontend-editor-selected');
        }
        for (const [column, {original, temporary}] of resizedColumns) {
            column.classList.replace(temporary, original);
        }
        resizedColumns.clear();
        selectedSidebar = null;
    }

    // Only the chosen empty area participates in the layout. Municipio has
    // both a flex-based master template and a twelve-column grid template.
    function revealEmpty(key) {
        const main = document.getElementById('main-content');
        if (!main) return null;
        const grid = main.classList.contains('o-layout-grid');
        const column = grid ? main.querySelector(':scope > article')
            : main.querySelector('.o-grid > .u-flex-direction--column');
        const row = column?.parentElement || main;
        const placeholder = el('div', config.areas[key].name, 'modularity-frontend-editor-placeholder');
        const side = key.match(/^(left|right)-sidebar(-bottom)?$/);
        if (side && column) {
            const left = side[1] === 'left';
            const sibling = left ? column.previousElementSibling : column.nextElementSibling;
            if (sibling) {
                if (side[2]) sibling.append(placeholder);
                else sibling.prepend(placeholder);
            } else {
                if (grid) {
                    const opposite = main.querySelector(':scope > aside');
                    resizeColumn(column, opposite ? 6 : 8);
                    if (opposite) resizeColumn(opposite, 3);
                    placeholder.classList.add('o-layout-grid--col-span-12',
                        opposite ? 'o-layout-grid--col-span-3@md' : 'o-layout-grid--col-span-4@md',
                        left ? 'o-layout-grid--order-1@md' : 'o-layout-grid--order-3');
                } else {
                    // Match the master template. Flex order utilities require a breakpoint.
                    const order = left ? 1 : 3;
                    placeholder.classList.add('o-grid-12', 'o-grid-4@lg', 'o-grid-4@xl',
                        'o-order-' + order + '@lg', 'o-order-' + order + '@xl');
                }
                if (left) column.before(placeholder);
                else column.after(placeholder);
            }
        } else if (key === 'slider-area' || key === 'top-sidebar') {
            (grid ? main.parentElement : main).before(placeholder);
        } else if (key === 'above-columns-sidebar') {
            (grid || !column ? main : row.parentElement).before(placeholder);
        } else if (key === 'content-area-bottom') {
            (grid || !column ? main : row.parentElement).after(placeholder);
        } else if (key === 'bottom-sidebar') {
            (grid ? main.parentElement : main).after(placeholder);
        } else if (key === 'content-area-top') {
            (column || main).prepend(placeholder);
        } else if (key === 'content-area') {
            (column || main).append(placeholder);
        } else {
            return null;
        }
        return placeholder;
    }

    function show(key, source, view = manage) {
        if (area !== key) clearSelection();
        area = key;
        anchor = source;
        tip.hidePopover();
        searchController?.abort();
        const header = el('div', '', 'modularity-frontend-editor-row modularity-frontend-editor-head');
        header.tabIndex = -1;
        const heading = el('div');
        heading.append(el('strong', config.areas[key].name));
        if (view === manage) {
            const count = config.areas[key].items.length;
            heading.append(el('small', count === 0 ? __('No modules', 'municipio')
                : count + ' ' + (count === 1 ? __('module', 'municipio') : __('modules', 'municipio'))));
        }
        header.append(heading,
            button(__('Close', 'municipio'), () => panel.hidePopover(), '×'));
        panel.setAttribute('aria-label', config.areas[key].name);
        panel.replaceChildren(header);
        view();
        if (!panel.matches(':popover-open')) panel.showPopover({source});
        panel.scrollTop = 0;
        position(panel, source);
        (panel.querySelector('input[type=search]') || header).focus({preventScroll: true});
    }

    panel.addEventListener('click', () => tip.hidePopover());
    panel.addEventListener('toggle', () => {
        if (!panel.matches(':popover-open')) {
            searchController?.abort();
            tip.hidePopover();
            clearSelection();
        }
    });
    window.addEventListener('resize', () => {
        if (panel.matches(':popover-open')) position(panel, anchor);
    });

    async function request(op, params, signal) {
        const body = new URLSearchParams({
            action: config.action, page: config.page, nonce: config.areas[area].nonce,
            area, version: config.version, op, ...params
        });
        const response = await fetch(config.admin + 'admin-ajax.php', {method: 'POST', body, signal});
        const result = await response.json();
        if (!result.success) throw new Error(result.data || __('Reload and try again.', 'municipio'));
        return result.data;
    }

    function reload(key) {
        sessionStorage.setItem('modularity-frontend-editor-' + config.page, key);
        location.reload();
    }

    async function change(op, index = '', value = '') {
        if (busy) return;
        busy = true;
        panel.inert = true;
        status.textContent = __('Saving…', 'municipio');
        try {
            await request(op, {index, value, targetNonce: config.areas[value]?.nonce || ''});
            reload(op === 'move' ? value : area);
        } catch (error) {
            panel.inert = false;
            busy = false;
            for (const control of panel.querySelectorAll('[role=switch]')) {
                control.setAttribute('aria-checked', control.dataset.saved);
            }
            status.textContent = error.message;
        }
    }

    function edit(type, id) {
        panel.hidePopover();
        const {Editor, Prompt} = window.Modularity;
        Editor.Thickbox.postAction = id ? 'edit-inline-not-saved' : 'frontend-create';
        const url = new URL(id ? 'post.php' : 'post-new.php', config.admin);
        url.search = new URLSearchParams({
            is_thickbox: true, is_inline: true, ...(id ? {post: id, action: 'edit'} : {post_type: type})
        });
        const label = config.types[type]?.label || type;
        if (id) return Prompt.Modal.open(url.href, label);

        const feedback = el('span');
        feedback.setAttribute('role', 'status');
        Prompt.Modal.open(url.href, label, async moduleId => {
            if (busy) return;
            busy = true;
            feedback.textContent = __('Saving…', 'municipio');
            try {
                await request('add', {value: moduleId});
                if (Prompt.Modal.modalContainer === dialog) Prompt.Modal.close();
                reload(area);
            } catch (error) {
                busy = false;
                feedback.textContent = error.message;
            }
        });
        const dialog = Prompt.Modal.modalContainer;
        dialog.querySelector('.modularity-modal-close').before(feedback);
    }

    function toggle(label, checked, onChange) {
        const control = button(label, () => {
            control.setAttribute('aria-checked', String(!checked));
            onChange();
        });
        control.setAttribute('role', 'switch');
        control.setAttribute('aria-checked', String(checked));
        control.dataset.saved = String(checked);
        return control;
    }

    function actionIcon(label, icon, action) {
        const glyph = el('span', '', 'dashicons dashicons-' + icon);
        glyph.setAttribute('aria-hidden', 'true');
        return button(label, action, glyph);
    }

    function disclosure(label, icon, section, input) {
        section.hidden = true;
        const trigger = actionIcon(label, icon, () => {
            const opening = trigger.getAttribute('aria-expanded') !== 'true';
            for (const other of panel.querySelectorAll('.modularity-frontend-editor-tools [aria-expanded=true]')) {
                other.setAttribute('aria-expanded', 'false');
                document.getElementById(other.getAttribute('aria-controls')).hidden = true;
            }
            if (opening) {
                trigger.setAttribute('aria-expanded', 'true');
                if (input) section.replaceChildren(el('span', label), input);
                section.hidden = false;
            }
            position(panel, anchor);
            if (opening && input) {
                input.focus({preventScroll: true});
                section.scrollIntoView({block: 'nearest'});
            }
        });
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', section.id);
        return trigger;
    }

    function manage() {
        const current = config.areas[area];
        const header = panel.querySelector('.modularity-frontend-editor-head');
        const actions = el('div', '', 'modularity-frontend-editor-tools');
        const add = actionIcon(__('Add module', 'municipio'), 'plus-alt2', () => show(area, anchor, create));
        add.classList.add('modularity-frontend-editor-primary');
        actions.append(add, actionIcon(__('Import module', 'municipio'), 'download', () => show(area, anchor, imports)));
        const options = el('div', '', 'modularity-frontend-editor-options');
        options.setAttribute('role', 'group');
        options.setAttribute('aria-label', __('Area settings', 'municipio'));
        options.append(
            el('strong', __('Area settings', 'municipio')),
            toggle(__('Place modules before widgets', 'municipio'), current.before === true,
                () => change('widgets', '', 'hook')),
            toggle(__('Hide global widgets', 'municipio'), current.hideWidgets === true,
                () => change('widgets', '', 'hide_widgets'))
        );
        options.id = 'modularity-frontend-editor-area-settings';
        actions.append(disclosure(__('Area settings', 'municipio'), 'ellipsis', options));
        header.lastElementChild.before(actions);
        header.after(options);

        current.items.forEach((item, index) => {
            const type = config.types[item.type];
            const card = el('div', '', 'modularity-frontend-editor-item');
            const row = el('div', '', 'modularity-frontend-editor-row');
            const title = item.title || type?.label || '#' + item.id;
            const name = item.edit ? button(title, () => edit(item.type, item.id)) : el('span', title);
            name.className = 'modularity-frontend-editor-name';
            const info = el('div', '', 'modularity-frontend-editor-info');
            info.append(name, el('small', [type?.label || item.type, item.hidden ? __('Hidden', 'municipio') : '',
                config.widths[item.width]].filter(Boolean).join(' · ')));
            const tools = el('div', '', 'modularity-frontend-editor-tools');
            tools.setAttribute('role', 'group');
            tools.setAttribute('aria-label', title);
            const settings = el('div', '', 'modularity-frontend-editor-setting');
            settings.id = 'modularity-frontend-editor-setting-' + index;

            function option(label, icon, input) {
                return disclosure(label, icon, settings, input);
            }

            const up = actionIcon(__('Move up', 'municipio'), 'arrow-up-alt2', () => change('up', index));
            const down = actionIcon(__('Move down', 'municipio'), 'arrow-down-alt2', () => change('down', index));
            up.disabled = index === 0;
            down.disabled = index === current.items.length - 1;
            const editItem = actionIcon(__('Edit', 'municipio'), 'edit', () => edit(item.type, item.id));
            editItem.disabled = !item.edit;
            const visibility = actionIcon(item.hidden ? __('Show module', 'municipio') : __('Hide module', 'municipio'),
                item.hidden ? 'hidden' : 'visibility', () => change('visibility', index));
            const width = __('Width', 'municipio');
            tools.append(editItem, visibility, option(width, 'editor-expand',
                select(width, [['', __('Auto width', 'municipio')], ...Object.entries(config.widths)],
                    item.width, value => change('width', index, value))));
            const targets = areas.filter(([key]) => key !== area && type && !type.exclude.includes(key));
            const move = __('Move to area', 'municipio');
            if (targets.length) tools.append(option(move, 'migrate', select(move,
                [['', __('Move to…', 'municipio')], ...targets.map(([key, data]) => [key, data.name])],
                '', value => value && change('move', index, value))));
            const remove = actionIcon(__('Remove', 'municipio'), 'trash', () => {
                if (confirm(__('Remove this placement? The module will remain in the library.', 'municipio'))) {
                    change('remove', index);
                }
            });
            remove.classList.add('modularity-frontend-editor-remove');
            tools.append(up, down, remove);
            row.append(info, tools);
            card.append(row, settings);
            panel.append(card);
        });
        panel.append(el('small', __('Changes save automatically', 'municipio'), 'modularity-frontend-editor-save-note'));
    }

    function picker(placeholder) {
        const input = el('input');
        input.type = 'search';
        input.placeholder = placeholder;
        input.setAttribute('aria-label', placeholder);
        const results = el('div', '', 'modularity-frontend-editor-list');
        panel.append(button(__('← Back', 'municipio'), () => show(area, anchor)), input, results);
        return {input, results};
    }

    function create() {
        const {input, results} = picker(__('Find a module type', 'municipio'));
        input.oninput = () => {
            results.replaceChildren();
            for (const [key, type] of types) {
                if (type.create && !type.exclude.includes(area)
                    && type.label.toLowerCase().includes(input.value.toLowerCase())) {
                    const entry = button(type.label, () => edit(key));
                    entry.className = 'modularity-frontend-editor-type';
                    const icon = el('span', '', type.icon ? 'modularity-frontend-editor-type-icon' : 'dashicons dashicons-grid-view');
                    icon.setAttribute('aria-hidden', 'true');
                    if (type.icon) icon.style.maskImage = 'url("' + type.icon + '")';
                    entry.prepend(icon);
                    results.append(entry);
                }
            }
            if (!results.childElementCount) results.append(el('p', __('No matching module types.', 'municipio')));
        };
        input.oninput();
    }

    function imports() {
        const {input, results} = picker(__('Search existing modules', 'municipio'));
        results.before(el('p', __('Imported modules are shared. Edits appear everywhere they are used.', 'municipio')));
        let timer;
        async function search(paged = 1) {
            if (!input.isConnected) return;
            searchController?.abort();
            searchController = new AbortController();
            const {signal} = searchController;
            results.replaceChildren(el('p', __('Searching…', 'municipio')));
            try {
                const {items, pages} = await request('search', {term: input.value, paged}, signal);
                results.replaceChildren();
                if (!items.length) results.append(el('p', __('No modules found.', 'municipio')));
                for (const item of items) {
                    const entry = button(item.title || '#' + item.id, () => change('add', '', item.id));
                    entry.append(el('small', config.types[item.type].label + ' · #' + item.id));
                    results.append(entry);
                }
                if (paged > 1) results.append(button(__('Previous', 'municipio'), () => search(paged - 1)));
                if (paged < pages) results.append(button(__('Next', 'municipio'), () => search(paged + 1)));
                panel.scrollTop = 0;
            } catch (error) {
                if (!signal.aborted) results.textContent = error.message;
            }
        }
        input.oninput = () => {
            clearTimeout(timer);
            searchController?.abort();
            timer = setTimeout(search, 250);
        };
        search();
    }

    function tool(label, path, action) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        const shape = document.createElementNS(svg.namespaceURI, 'path');
        shape.setAttribute('d', path);
        svg.append(shape);
        return button(label, action, svg);
    }

    for (const [key] of areas) {
        const sidebar = document.getElementById('sidebar-' + key);
        if (!sidebar) continue;
        sidebar.classList.add('modularity-frontend-editor-area');
        sidebar.dataset.modularityFrontendEditorArea = key;
        slots.set(key, sidebar);
    }
    // Reuse the renderer's permission-checked edit links, including shared modules.
    for (const link of document.querySelectorAll('.modularity-edit-module a[data-module-name]')) {
        const bar = link.parentElement;
        const wrapper = bar.parentElement;
        const slot = wrapper.closest('[data-modularity-frontend-editor-area]');
        const name = link.dataset.moduleName;
        const url = link.href;
        const editButton = tool(__('Edit', 'municipio') + ' ' + name,
            'M4 16 16 4a2.83 2.83 0 0 1 4 4L8 20l-5 1z M14 6l4 4', () => {
                window.Modularity.Editor.Thickbox.postAction = 'edit-inline-not-saved';
                window.Modularity.Prompt.Modal.open(url, name);
            });
        wrapper.classList.add('modularity-frontend-editor-module');
        bar.className = 'modularity-frontend-editor modularity-frontend-editor-inline';
        bar.replaceChildren(editButton);
        if (slot) {
            const add = tool(__('Add module', 'municipio'), 'M5 12h14 M12 5v14',
                () => show(slot.dataset.modularityFrontendEditorArea, add, create));
            const more = tool(__('More', 'municipio'), 'M5 12h.1 M12 12h.1 M19 12h.1',
                () => show(slot.dataset.modularityFrontendEditorArea, more));
            more.classList.add('modularity-frontend-editor-more');
            bar.append(add, more);
        }
    }

    function visit(key) {
        if (!key) return;
        clearSelection();
        const slot = slots.get(key);
        area = key;
        selectedSidebar = slot || revealEmpty(key);
        selectedSidebar?.classList.add('modularity-frontend-editor-selected');
        selectedSidebar?.scrollIntoView({block: 'center', behavior: 'instant'});
        show(key, selectedSidebar || chooser);
    }
    const map = el('section', '', 'modularity-frontend-editor modularity-frontend-editor-map');
    map.popover = 'auto';
    map.id = 'modularity-frontend-editor-map';
    map.tabIndex = -1;
    map.setAttribute('aria-label', __('Module areas', 'municipio'));
    document.body.append(map);
    const chooser = button(__('Module areas', 'municipio'), () => {
        if (map.matches(':popover-open')) return map.hidePopover();
        panel.hidePopover();
        clearSelection();
        drawMap();
        map.showPopover({source: chooser});
        map.focus({preventScroll: true});
    });
    chooser.setAttribute('aria-controls', map.id);
    chooser.setAttribute('aria-expanded', 'false');
    map.addEventListener('toggle', () => {
        chooser.setAttribute('aria-expanded', String(map.matches(':popover-open')));
    });

    // Read rendered positions each time. Empty areas have no DOM node, so use
    // the same layout regions as the temporary placement preview.
    function drawMap() {
        const main = document.getElementById('main-content');
        const article = main?.querySelector('#article, :scope > article, .c-article');
        const title = main?.querySelector('h1')?.textContent.trim() || __('Page content', 'municipio');
        const heading = el('div', '', 'modularity-frontend-editor-row');
        heading.append(el('strong', __('Module areas', 'municipio')),
            button(__('Close', 'municipio'), () => map.hidePopover(), '×'));
        const columns = el('div', '', 'modularity-frontend-editor-map-columns');
        const left = el('div', '', 'modularity-frontend-editor-map-side');
        const center = el('div', '', 'modularity-frontend-editor-map-center');
        const right = el('div', '', 'modularity-frontend-editor-map-side');
        const page = el('div', title, 'modularity-frontend-editor-map-page');
        const before = el('div', '', 'modularity-frontend-editor-map-stack');
        const after = el('div', '', 'modularity-frontend-editor-map-stack');
        center.append(page);
        const plan = ['header-area-site-banner', 'slider-area', 'top-sidebar', 'above-columns-sidebar',
            'left-sidebar', 'left-sidebar-bottom', 'content-area-top', 'content-area', 'right-sidebar',
            'right-sidebar-bottom', 'content-area-bottom', 'bottom-sidebar', 'footer-area-top'];
        const order = key => plan.includes(key) ? plan.indexOf(key) : plan.length;
        const sorted = [...areas].sort(([a], [b]) => order(a) - order(b));
        const precedes = (a, b) => !!(a?.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING);
        for (const [key, data] of sorted) {
            const sidebar = slots.get(key);
            const tile = button(data.name, () => {
                map.hidePopover();
                visit(key);
            });
            tile.dataset.area = key;
            tile.className = 'modularity-frontend-editor-map-tile';
            const count = data.items.length;
            if (count) {
                tile.append(el('span', String(count)));
                tile.setAttribute('aria-label', data.name + ' · ' + __('Modules', 'municipio') + ' ' + count);
            } else if (!sidebar) {
                tile.classList.add('modularity-frontend-editor-map-empty');
                tile.setAttribute('aria-label', data.name + ' · ' + __('Empty', 'municipio'));
            }

            let region;
            if (sidebar && main && !main.contains(sidebar)) {
                region = precedes(sidebar, main) ? before : after;
            } else if (key.startsWith('left-sidebar')) region = left;
            else if (key.startsWith('right-sidebar')) region = right;
            else if (order(key) <= order('above-columns-sidebar')) region = before;
            else if (key === 'content-area-bottom' || key === 'bottom-sidebar' || key.startsWith('footer-')) region = after;
            else if (sidebar && article && !article.contains(sidebar)) {
                const bounds = sidebar.getBoundingClientRect();
                const content = article.getBoundingClientRect();
                if (bounds.width && bounds.right <= content.left) region = left;
                else if (bounds.width && bounds.left >= content.right) region = right;
            }
            if (!region && (sidebar && article ? precedes(sidebar, article) : key === 'content-area-top')) {
                center.insertBefore(tile, page);
                continue;
            }
            const group = region || center;
            const next = sidebar && [...group.children].find(child => {
                const other = slots.get(child.dataset.area);
                return other && precedes(sidebar, other);
            });
            group.insertBefore(tile, next || null);
        }
        if (left.childElementCount) columns.append(left);
        columns.append(center);
        if (right.childElementCount) columns.append(right);
        map.replaceChildren(heading, before, columns, after);
        if (map.querySelector('.modularity-frontend-editor-map-empty')) {
            map.append(el('small', __('Dashed areas are empty', 'municipio')));
        }
    }

    const exit = el('a', __('Exit editing', 'municipio'));
    exit.href = config.exit;
    dock.append(status, areas.length ? chooser : el('span', __('No enabled areas', 'municipio')), exit);
    const last = sessionStorage.getItem('modularity-frontend-editor-' + config.page);
    sessionStorage.removeItem('modularity-frontend-editor-' + config.page);
    if (config.areas[last]) visit(last);
})();
