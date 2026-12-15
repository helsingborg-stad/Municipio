import { afterEach, describe, expect, it, jest } from "@jest/globals";

const originals = new Map<string, PropertyDescriptor | undefined>();

afterEach(() => {
	document.body.replaceChildren();
	jest.restoreAllMocks();
	for (const [key, descriptor] of originals) {
		if (descriptor) Object.defineProperty(window, key, descriptor);
		else Reflect.deleteProperty(window, key);
	}
	originals.clear();
});

/** Registers the entry point with fake ACF, TinyMCE and jQuery APIs. */
function setup(isAcf = true, visual = true) {
	jest.spyOn(console, "info").mockImplementation(() => {});
	const wrapper = document.createElement("div");
	if (isAcf) wrapper.className = "acf-field-wysiwyg";
	const field = document.createElement("textarea");
	wrapper.append(field);
	document.body.append(wrapper);
	field.id = "acf-editor";
	field.value = "Original text";
	let content = field.value;
	const commands = new Map<string, (event: { command: string }) => void>();
	const editor = {
		getElement: () => field,
		getContent: () => content,
		save: jest.fn(() => { field.value = content; }),
		on: (event: string, callback: (event: { command: string }) => void) => { commands.set(event, callback); },
	};
	const handlers = new Map<string, (event: unknown, instance: typeof editor) => void>();
	const changed = jest.fn();
	wrapper.addEventListener("change", changed);
	const globals = {
		jQuery: () => ({ on: (event: string, callback: (event: unknown, instance: typeof editor) => void) => { handlers.set(event, callback); } }),
		tinymce: visual ? { get: () => editor, editors: [] } : undefined,
		wpLink: { isMCE: () => visual, textarea: field },
		wpActiveEditor: "acf-editor",
	};
	for (const [key, value] of Object.entries(globals)) {
		originals.set(key, Object.getOwnPropertyDescriptor(window, key));
		Object.defineProperty(window, key, { value, configurable: true });
	}
	jest.isolateModules(() => require("./wysiwygLinkSync"));
	return {
		field, editor, changed,
		emit: (event: string) => handlers.get(event)?.({}, editor),
		setContent: (value: string) => { content = value; },
		command: (event: string, command: string) => commands.get(event)?.({ command }),
	};
}

describe("ACF WYSIWYG link synchronization", () => {
	it("notifies Gutenberg after Quicktags inserts a link without TinyMCE", async () => {
		const fixture = setup(true, false);
		fixture.emit("wplink-open");
		fixture.field.value = '<a href="/visit/">Visit</a>';
		fixture.emit("wplink-close");
		await Promise.resolve();

		expect(fixture.changed).toHaveBeenCalledTimes(1);
		expect(fixture.editor.save).not.toHaveBeenCalled();
	});

	it("does not report a change when the Quicktags dialog is canceled", async () => {
		const fixture = setup(true, false);
		fixture.emit("wplink-open");
		fixture.emit("wplink-close");
		await Promise.resolve();

		expect(fixture.changed).not.toHaveBeenCalled();
	});

	it.each(["inline", "dialog"])("notifies ACF after a %s link changes the backing field", (ui) => {
		const fixture = setup();
		fixture.emit("tinymce-editor-init");
		if (ui === "inline") fixture.command("BeforeExecCommand", "wp_link_apply");
		else fixture.emit("wplink-open");
		const linkedContent = '<p><a href="/visit/">Visit</a></p>';
		fixture.setContent(linkedContent);
		fixture.field.value = linkedContent;

		if (ui === "inline") fixture.command("ExecCommand", "wp_link_apply");
		else fixture.emit("wplink-close");

		expect(fixture.field.value).toBe(linkedContent);
		expect(fixture.changed).toHaveBeenCalledTimes(1);
	});

	it("ignores unrelated commands and does not report unchanged content", () => {
		const fixture = setup();
		fixture.emit("tinymce-editor-init");

		fixture.command("BeforeExecCommand", "Bold");
		fixture.command("ExecCommand", "Bold");
		expect(fixture.editor.save).not.toHaveBeenCalled();
		fixture.command("BeforeExecCommand", "wp_link_apply");
		fixture.command("ExecCommand", "wp_link_apply");
		fixture.emit("wplink-open");
		fixture.emit("wplink-close");

		expect(fixture.changed).not.toHaveBeenCalled();
	});

	it("does not sync a link dialog attached to a non-ACF editor", () => {
		const fixture = setup(false);

		fixture.emit("wplink-open");
		fixture.setContent("Changed content");
		fixture.emit("wplink-close");

		expect(fixture.editor.save).not.toHaveBeenCalled();
	});
});