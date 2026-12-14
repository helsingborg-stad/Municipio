declare const modularityLang: { close: string; modules: string; editModule: string };
declare const modularityFrontLanguage: { close: string; modules: string; editModule: string };

class Modal {
	modalContainer: HTMLDialogElement | null = null;

	get isOpen() {
		return this.modalContainer?.open ?? false;
	}

	constructor(private readonly onSave: (id: number) => void) {}

	public open(url: string, moduleName?: string) {
		this.close();
		const labels = typeof modularityLang !== "undefined" ? modularityLang :
			typeof modularityFrontLanguage !== "undefined" ? modularityFrontLanguage : null;
		const dialog = document.createElement("dialog");
		dialog.id = "modularity-modal";
		dialog.setAttribute("aria-labelledby", "modularity-modal-title");
		dialog.innerHTML = `
			<div class="modularity-modal-header">
				<strong id="modularity-modal-title"></strong>
				<button type="button" class="modularity-modal-close" autofocus>
					<span aria-hidden="true">×</span>
				</button>
			</div>
			<div class="modularity-modal-wrapper">
				<div class="modularity-modal-spinner-container"><span class="modularity-modal-spinner"></span></div>
				<iframe class="modularity-modal-iframe"></iframe>
			</div>`;
		const frame = dialog.querySelector("iframe")!;
		frame.title = moduleName
			? (labels?.editModule ?? "Edit %s").replace("%s", () => moduleName)
			: labels?.modules ?? "Modularity";
		dialog.querySelector("strong")!.textContent = frame.title;
		frame.addEventListener("load", () => {
			dialog.querySelector(".modularity-modal-spinner-container")?.remove();
		}, { once: true });
		frame.addEventListener("modularity:saved", (event) => {
			if (this.modalContainer === dialog) {
				this.onSave((event as CustomEvent<number>).detail);
			}
		}, { once: true });
		frame.src = url;

		const button = dialog.querySelector("button")!;
		button.append(labels?.close ?? "Close");
		button.addEventListener("click", () => this.close());
		dialog.addEventListener("close", () => {
			if (this.modalContainer === dialog) this.close();
		});

		this.modalContainer = dialog;
		document.body.append(dialog);
		document.body.classList.add("modularity-modal-open");
		dialog.showModal();
	}

	public close() {
		const dialog = this.modalContainer;
		if (!dialog) return;
		this.modalContainer = null;
		dialog.close();
		dialog.remove();
		document.body.classList.remove("modularity-modal-open");
	}
}

export default Modal;
