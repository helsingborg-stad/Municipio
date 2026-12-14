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
		frame.dispatchEvent(new CustomEvent("modularity:saved", { detail: 42 }));
	}
	expect(saved).toHaveBeenCalledTimes(1);
	expect(saved).toHaveBeenCalledWith(42);
	expect(modal.isOpen).toBe(false);
});
