type Editor = {
	on(event: "BeforeExecCommand" | "ExecCommand", listener: (event: { command: string }) => void): void;
	getElement(): HTMLElement | null;
	getContent(): string;
	save(): void;
};
type LinkSyncWindow = Window & {
	jQuery?: (element: Document) => {
		on(event: string, callback: (event: unknown, editor: Editor) => void): void;
	};
	tinymce?: { get(id: string): Editor | null; editors: Editor[] };
	wpLink?: { isMCE(): boolean; textarea?: HTMLElement };
	wpActiveEditor?: string;
};

const editorWindow = window as LinkSyncWindow;
const boundEditors = new WeakSet<Editor>();
let dialogEdit: { field: HTMLTextAreaElement; editor: Editor | null; content: string } | undefined;

/** Locate the backing field, including editors created by switching from Text to Visual. */
function getAcfField(field: HTMLElement | null): HTMLTextAreaElement | null {
	return field instanceof HTMLTextAreaElement && field.closest(".acf-field-wysiwyg") ? field : null;
}

/** Notify Gutenberg even if TinyMCE has already saved the textarea value. */
function syncLinkEdit(editor: Editor, previousContent: string): void {
	const field = getAcfField(editor.getElement());
	if (!field || editor.getContent() === previousContent) return;
	editor.save();
	notifyFieldChange(field, "Visual");
}

/** Forward the field edit to native Gutenberg listeners. */
function notifyFieldChange(field: HTMLTextAreaElement, mode: string): void {
	field.dispatchEvent(new Event("change", { bubbles: true }));
}

/** Capture HTML around the inline link toolbar's Apply command. */
function bindInlineLink(editor: Editor): void {
	if (boundEditors.has(editor) || !getAcfField(editor.getElement())) return;
	boundEditors.add(editor);
	let previousContent: string | undefined;
	editor.on("BeforeExecCommand", ({ command }) => {
		if (command === "wp_link_apply") previousContent = editor.getContent();
	});
	editor.on("ExecCommand", ({ command }) => {
		if (command !== "wp_link_apply" || previousContent === undefined) return;
		const content = previousContent;
		previousContent = undefined;
		syncLinkEdit(editor, content);
	});
}

const events = editorWindow.jQuery?.(document);
events?.on("tinymce-editor-init", (_event, editor) => bindInlineLink(editor));
editorWindow.tinymce?.editors.forEach(bindInlineLink);

events?.on("wplink-open", () => {
	const { tinymce, wpActiveEditor, wpLink } = editorWindow;
	const editor = wpLink?.isMCE() && wpActiveEditor ? tinymce?.get(wpActiveEditor) ?? null : null;
	const field = getAcfField(editor?.getElement() ?? wpLink?.textarea ?? document.getElementById(wpActiveEditor ?? ""));
	dialogEdit = field ? { field, editor, content: editor?.getContent() ?? field.value } : undefined;
});

events?.on("wplink-close", () => {
	const edit = dialogEdit;
	dialogEdit = undefined;
	if (!edit) return;
	const changed = (edit.editor?.getContent() ?? edit.field.value) !== edit.content;
	if (!changed) return;
	if (edit.editor) {
		syncLinkEdit(edit.editor, edit.content);
	} else {
		queueMicrotask(() => {
			if (edit.field.isConnected) notifyFieldChange(edit.field, "Text");
		});
	}
});

export {};