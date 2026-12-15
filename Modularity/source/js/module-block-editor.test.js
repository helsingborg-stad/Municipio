const source = require('node:fs').readFileSync(require.resolve('./module-block-editor.js'), 'utf8');

test('first publish notifies the dialog once, ignoring autosaves, previews, and failures', () => {
    jest.useFakeTimers();
    const dialog = document.createElement('dialog');
    dialog.id = 'modularity-modal';
    const frame = dialog.appendChild(document.createElement('iframe'));
    document.body.append(dialog);
    const saved = jest.spyOn(window, 'postMessage').mockImplementation(() => {});
    let saving, options, notify;
    const editor = {
        isSavingPost: () => saving,
        isAutosavingPost: () => options.autosave,
        isPreviewingPost: () => options.preview,
        getCurrentPostId: () => 12,
        didPostSaveRequestSucceed: () => !options.failed,
        getCurrentPostAttribute: () => options.status || 'publish',
    };
    frame.contentWindow.wp = {
        domReady: jest.fn(),
        hooks: {addFilter: jest.fn()},
        data: {select: () => editor, subscribe: callback => { notify = callback; }},
    };
    frame.contentWindow.eval(`(function(location){${source}})({search: '?is_thickbox=true', origin: 'https://example.org'})`);
    function save(params) {
        options = params;
        saving = true;
        notify();
        saving = false;
        notify();
        notify();
        jest.runAllTimers();
    }
    save({autosave: true});
    save({preview: true});
    save({failed: true});
    expect(saved).not.toHaveBeenCalled();
    save({});
    expect(saved).toHaveBeenCalledTimes(1);
    expect(saved).toHaveBeenCalledWith({type: 'modularity:saved', id: 12, status: 'publish'}, 'https://example.org');
    saved.mockRestore();
    dialog.remove();
    jest.useRealTimers();
});

test('sidebar and preview use the Gutenberg title without editing the saved block attributes', () => {
    let title = 'Notice';
    const editor = {
        getEditorSettings: () => ({modularityBlockName: 'acf/mod-notice'}),
        getEditedPostAttribute: () => title,
        editPost: edits => { title = edits.title; },
    };
    const select = () => editor;
    window.wp = {
        domReady: jest.fn(), hooks: {addFilter: jest.fn()},
        data: {select, dispatch: select, useSelect: callback => callback(select)},
        element: {createElement: require('react').createElement, Fragment: require('react').Fragment, useMemo: fn => fn()},
        components: {TextControl: 'input', PanelBody: 'section'}, blockEditor: {InspectorControls: 'aside'},
        i18n: {__: text => text},
    };
    window.eval(source);
    const wrap = wp.hooks.addFilter.mock.calls[0][2];
    const attributes = {};
    const moduleEdit = wrap('article')({name: 'acf/mod-notice', attributes});
    const render = () => moduleEdit.type(moduleEdit.props).props.children;
    const field = () => render()[0].props.children.props.children.props;
    field().onChange('Changed');
    expect(title).toBe('Changed');
    expect(render()[1].props.attributes.modularityPreviewTitle).toBe('Changed');
    title = '';
    expect(field().value).toBe('');
    expect(attributes).toEqual({});
    delete window.wp;
});
