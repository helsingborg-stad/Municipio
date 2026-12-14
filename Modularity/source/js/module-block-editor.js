wp.domReady(() => {
    const { select, dispatch, subscribe } = wp.data;
    const popup = window.parent !== window && new URLSearchParams(location.search).get('is_thickbox') === 'true';
    let selected = false;
    let saving = false;

    function syncEditor() {
        const editor = select('core/editor');
        const block = select('core/block-editor').getBlocks()[0];
        if (!selected && block?.name === 'acf/' + editor.getCurrentPostType()) {
            selected = true;
            dispatch('core/block-editor').selectBlock(block.clientId);
            dispatch('core/edit-post').openGeneralSidebar('edit-post/block');
        }

        if (!popup) return;
        if (editor.isSavingPost()) {
            saving = !editor.isAutosavingPost();
            return;
        }
        if (!saving) return;
        saving = false;
        if (!editor.didPostSaveRequestSucceed()) return;

        const dialog = window.parent.Modularity?.Editor?.Thickbox;
        if (dialog?.postAction === 'edit-inline-not-saved') {
            window.parent.location.reload();
        } else if (['add', 'edit'].includes(dialog?.postAction)) {
            dialog.modulePostCreated(editor.getCurrentPostId());
        }
    }

    subscribe(syncEditor);
    syncEditor();
});
