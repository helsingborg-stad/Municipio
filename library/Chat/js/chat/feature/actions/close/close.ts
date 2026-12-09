class Close implements ChatAction {
	private closeButtonElement: HTMLElement | null = null;
	private buttonTargetString = "[data-js-chat-close]";
	private listeners: ((event: Event) => void)[] = [];

	constructor(
		private actionsContainer: HTMLElement,
		private chatTemplates: HTMLTemplateElement,
		private confirmationController: CloseConfirmationControllerInterface,
	) {
	}

	public add(): this {
		if (!this.closeButtonElement) {
			this.closeButtonElement = this.createButton();
			this.actionsContainer.appendChild(this.closeButtonElement);
		}

		this.confirmationController.initialize();

		this.setListeners();

		return this;
	}

	public remove(): void {
		if (!this.closeButtonElement) {
			return;
		}

		this.closeButtonElement.removeEventListener("click", this.onClick);
		this.closeButtonElement.remove();
		this.closeButtonElement = null;

		this.confirmationController.remove();
	}

	private setListeners(): void {
		if (!this.closeButtonElement) {
			return;
		}

		this.closeButtonElement.removeEventListener("click", this.onClick);
		this.closeButtonElement.addEventListener("click", this.onClick);
	}

	private onClick = (event: Event): void => {
		if (!this.closeButtonElement) {
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		this.confirmationController.requestConfirmation(() => this.executeConfirmedClose());
	};

	private executeConfirmedClose(): void {
		if (!this.closeButtonElement) {
			return;
		}

		const event = new Event("click", { cancelable: true });
		this.listeners.forEach(listener => listener(event));

		if (event.defaultPrevented) {
			return;
		}

		const popoverTargetId =
			this.closeButtonElement.getAttribute("popovertarget") ??
			"chat-global-root";
		const popoverTarget = document.getElementById(popoverTargetId);

		if (!popoverTarget) {
			return;
		}

		if (typeof popoverTarget.hidePopover === "function") {
			popoverTarget.hidePopover();
		}
	};

	/** Called when the close is confirmed. A listener can keep the chat open by calling event.preventDefault(). */
	public addListener(listener: (event: Event) => void): void {
		this.listeners.push(listener);
	}

	private createButton(): HTMLElement {
		const templateButton = this.chatTemplates.content.querySelector(
			this.buttonTargetString,
		);

		if (!templateButton) {
			throw new Error("Close button template not found");
		}

		const button = templateButton.cloneNode(true) as HTMLElement;
		button.removeAttribute("popovertargetaction");

		return button;
	}
}

export default Close;
