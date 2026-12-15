import Modal from "./modal";

beforeEach(() => {
	HTMLDialogElement.prototype.showModal = function () {
		this.open = true;
	};
	HTMLDialogElement.prototype.close = function () {
		this.open = false;
		this.dispatchEvent(new Event("close"));
	};
});

test("native close removes the iframe and restores scrolling", () => {
	const modal = new Modal(jest.fn());
	modal.open("about:blank");
	expect(document.querySelector("dialog[open] iframe")).toBeTruthy();
	expect(document.body.classList.contains("modularity-modal-open")).toBe(true);
	modal.modalContainer!.close();
	expect(document.querySelector("dialog")).toBeNull();
	expect(document.body.classList.contains("modularity-modal-open")).toBe(false);
});

test("only the current module can finish the dialog, once", () => {
	const saved = jest.fn(() => modal.close());
	const modal: Modal = new Modal(saved);
	modal.open("about:blank");
	const previous = document.querySelector("iframe")!;
	modal.open("about:blank");
	const current = document.querySelector("iframe")!;
	for (const frame of [previous, current, current]) {
		window.dispatchEvent(new MessageEvent("message", {
			source: frame.contentWindow, origin: "null", data: {type: "modularity:saved", id: 42},
		}));
	}
	expect(saved).toHaveBeenCalledTimes(1);
	expect(saved).toHaveBeenCalledWith(42);
	expect(modal.isOpen).toBe(false);
});

test("shows the Swedish edit title before the iframe loads", () => {
	Object.assign(window, { modularityLang: { modules: "Moduler", editModule: "Redigera %s" } });
	const modal = new Modal(jest.fn());
	modal.open("about:blank", "Bild");
	const frame = document.querySelector("iframe")!;
	expect(document.querySelector("#modularity-modal-title")!.textContent).toBe("Redigera Bild");
	expect(frame.title).toBe("Redigera Bild");
	modal.close();
	modal.open("about:blank");
	expect(document.querySelector("#modularity-modal-title")!.textContent).toBe("Moduler");
	modal.close();
	Reflect.deleteProperty(window, "modularityLang");
});

test("placement accepts only a published module from this editor and origin", () => {
	const publish = jest.fn();
	const modal = new Modal(jest.fn());
	const origin = "https://example.org";
	modal.open(origin + "/post-new.php", "Notice", publish);
	const source = document.querySelector("iframe")!.contentWindow;
	const data = {type: "modularity:saved", id: 12, status: "publish"};
	for (const change of [
		{source: window}, {origin: "https://other.example"}, {data: {...data, status: "draft"}},
		{data: {...data, id: -1}}, {data: {...data, type: "other"}},
	]) {
		window.dispatchEvent(new MessageEvent("message", {origin, source, data, ...change}));
	}
	expect(publish).not.toHaveBeenCalled();
	window.dispatchEvent(new MessageEvent("message", {origin, source, data}));
	expect(publish).toHaveBeenCalledWith(12);
	modal.close();
	window.dispatchEvent(new MessageEvent("message", {origin, source, data}));
	expect(publish).toHaveBeenCalledTimes(1);
});

test("uses the rendered column content width without its gutters", () => {
	const modal = new Modal(jest.fn());
	const column = document.createElement("article");
	column.style.padding = "0 16px 0 24px";
	Object.defineProperty(column, "clientWidth", {value: 520});
	modal.open("/post.php?post=42", "Text", undefined, column);
	const url = new URL(document.querySelector("iframe")!.src);
	expect(url.searchParams.get("modularity_preview_width")).toBe("480");
	expect(url.searchParams.get("post")).toBe("42");
	modal.close();
});

test.each([1920, 960])("detects whether a %ipx placement spans the hero area", (width) => {
	const modal = new Modal(jest.fn());
	const area = document.createElement("section");
	area.id = "sidebar-slider-area";
	const placement = area.appendChild(document.createElement("div"));
	placement.style.padding = "0px";
	Object.defineProperty(area, "clientWidth", {value: 1920});
	Object.defineProperty(placement, "clientWidth", {value: width});
	modal.open("/post.php?post=42", "Hero", undefined, placement);
	const url = new URL(document.querySelector("iframe")!.src);
	expect(url.searchParams.has("modularity_full_width")).toBe(width === 1920);
	modal.close();
});
