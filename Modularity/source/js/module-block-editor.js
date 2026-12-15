wp.hooks.addFilter('editor.BlockEdit', 'modularity/module-title', BlockEdit => {
    const {createElement: create, Fragment, useMemo} = wp.element;

    function ModuleEdit(props) {
        const title = wp.data.useSelect(select => select('core/editor').getEditedPostAttribute('title') ?? '', []);
        // Pass unsaved changes to ACF's preview without storing a second title in block data.
        const attributes = useMemo(() => props.name.startsWith('acf/')
            ? {...props.attributes, modularityPreviewTitle: title}
            : props.attributes, [props.name, props.attributes, title]);

        return create(Fragment, null,
            create(wp.blockEditor.InspectorControls, null,
                create(wp.components.PanelBody, null,
                    create(wp.components.TextControl, {
                        label: wp.i18n.__('Title'),
                        value: title,
                        onChange: title => wp.data.dispatch('core/editor').editPost({title}),
                        __next40pxDefaultSize: true,
                        __nextHasNoMarginBottom: true,
                    })
                )
            ),
            create(BlockEdit, {...props, attributes})
        );
    }

    return props => props.name === wp.data.select('core/editor').getEditorSettings().modularityBlockName
        ? create(ModuleEdit, props)
        : create(BlockEdit, props);
});

wp.domReady(() => {
    const { select, dispatch, subscribe } = wp.data;

    function selectModule() {
        const block = select('core/block-editor').getBlocks()[0];
        if (!block) return;
        const {modularityBlockName, modularityUsageWarning} = select('core/editor').getEditorSettings();
        if (block.name !== modularityBlockName) return;

        unsubscribe();
        if (modularityUsageWarning) {
            dispatch('core/notices').createWarningNotice(modularityUsageWarning, {id: 'modularity-shared-module'});
        }
        // Let Gutenberg finish restoring its initial selection before opening the inspector.
        requestAnimationFrame(() => {
            dispatch('core/block-editor').selectBlock(block.clientId);
            dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
        });
    }

    const unsubscribe = subscribe(selectModule);
    selectModule();
});

if (window.parent !== window && new URLSearchParams(location.search).get('is_thickbox') === 'true') {
    // Wait for Gutenberg to finish the manual save, including its first publish.
    let savingId;
    wp.data.subscribe(() => {
        const editor = wp.data.select('core/editor');
        if (editor.isSavingPost()) {
            savingId = editor.isAutosavingPost() || editor.isPreviewingPost() ? null : editor.getCurrentPostId();
            return;
        }
        if (!savingId) return;
        const id = savingId;
        savingId = null;
        if (editor.getCurrentPostId() !== id || !editor.didPostSaveRequestSucceed()) return;

        // The frontend and admin documents can be isolated even on the same host.
        window.parent.postMessage({
            type: 'modularity:saved',
            id: Number(id),
            status: editor.getCurrentPostAttribute('status'),
        }, location.origin);
    }, 'core/editor');
}
