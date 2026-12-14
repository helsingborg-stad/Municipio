test("only a manual save of the open module notifies its parent dialog", () => {
    jest.useFakeTimers();
    const dialog = document.createElement("dialog");
    dialog.id = "modularity-modal";
    const frame = dialog.appendChild(document.createElement("iframe"));
    document.body.append(dialog);
    const saved = jest.fn();
    frame.addEventListener("modularity:saved", saved);
    const addAction = jest.fn();
    frame.contentWindow.setTimeout = window.setTimeout;
    frame.contentWindow.wp = {
        domReady: jest.fn(),
        hooks: { addAction },
        data: { select: () => ({ getCurrentPostType: () => "mod-image" }) },
    };
    const source = require("node:fs").readFileSync(require.resolve("./module-block-editor.js"), "utf8");
    frame.contentWindow.eval(source);
    const [hook, , onSave] = addAction.mock.calls[0];
    expect(hook).toBe("editor.savePost");
    const post = { type: "mod-image", id: 12 };
    onSave(post, { isAutosave: true });
    onSave(post, { isPreview: true });
    onSave({ type: "page", id: 42 });
    jest.runAllTimers();
    expect(saved).not.toHaveBeenCalled();
    onSave(post);
    jest.runAllTimers();
    expect(saved).toHaveBeenCalledTimes(1);
    expect(saved.mock.calls[0][0].detail).toBe(12);
    dialog.remove();
    jest.useRealTimers();
});
