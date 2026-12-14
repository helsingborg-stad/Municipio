wp.domReady(() => {
    const { select, dispatch, subscribe } = wp.data;

    function selectModule() {
        const block = select('core/block-editor').getBlocks()[0];
        if (block?.name !== 'acf/' + select('core/editor').getCurrentPostType()) return;

        unsubscribe();
        dispatch('core/block-editor').selectBlock(block.clientId);
        dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
    }

    const unsubscribe = subscribe(selectModule);
    selectModule();
});

if (window.frameElement?.closest('#modularity-modal')) {
    // Gutenberg fires this action after the REST request succeeds, before save
    // bookkeeping finishes. Let the editor finish before removing its iframe.
    wp.hooks.addAction('editor.savePost', 'modularity/close-editor', ({ id, type }, options = {}) => {
        if (options.isAutosave || options.isPreview || type !== wp.data.select('core/editor').getCurrentPostType()) {
            return;
        }

        const frame = window.frameElement;
        window.setTimeout(() => {
            frame?.dispatchEvent(new CustomEvent('modularity:saved', { detail: id }));
        }, 0);
    }, 100);
}
