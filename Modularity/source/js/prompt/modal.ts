declare const modularityLang: { close: string; modules: string; editModule: string };
declare const modularityFrontLanguage: { close: string; modules: string; editModule: string };

class Modal {
	modalContainer: HTMLDialogElement | null = null;

	get isOpen() {
		return this.modalContainer?.open ?? false;
	}

	constructor(private readonly onSave: (id: number) => void) {}

	public open(url: string, moduleName?: string, onPublish?: (id: number) => void, placement?: HTMLElement) {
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
					<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none">
						<path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
					</svg>
					<span></span>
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
		const editorUrl = new URL(url, document.baseURI);
		if (placement) {
			const style = getComputedStyle(placement);
			const width = Math.round(placement.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight));
			if (width > 0) {
				editorUrl.searchParams.set("modularity_preview_width", String(width));
				const heroArea = placement.closest<HTMLElement>("#sidebar-slider-area");
				if (heroArea && width >= heroArea.clientWidth - 1) {
					editorUrl.searchParams.set("modularity_full_width", "1");
				}
			}
		}
		const origin = editorUrl.origin;
		const receiveSave = (event: MessageEvent) => {
			if (this.modalContainer !== dialog || event.source !== frame.contentWindow || event.origin !== origin) return;
			const message = event.data;
			if (message?.type !== "modularity:saved" || !Number.isSafeInteger(message.id) || message.id <= 0) return;
			if (onPublish) {
				if (["publish", "private"].includes(message.status)) onPublish(message.id);
			} else {
				window.removeEventListener("message", receiveSave);
				this.onSave(message.id);
			}
		};
		window.addEventListener("message", receiveSave);
		dialog.addEventListener("close", () => window.removeEventListener("message", receiveSave), { once: true });
		frame.src = editorUrl.href;

		const button = dialog.querySelector("button")!;
		button.querySelector("span")!.textContent = labels?.close ?? "Close";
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
