/**
 * A small "is typing" indicator, rendered in the chat footer.
 */
class TypingIndicator implements TypingIndicatorInterface {
	private element: HTMLElement | null = null;

	constructor(
		private chatElement: HTMLElement,
		private footer: FooterInterface,
	) {}

	public getElement(): HTMLElement {
		if (!this.element) {
			this.element = this.createElement();
		}

		return this.element;
	}

	/**
	 * Shows the typing indicator in the footer.
	 *
	 * @param label Accessible label read by screen readers, e.g. "Chatbot is typing".
	 */
	public show(label?: string): void {
		const element = this.getElement();
		const wasVisible = this.isVisible();

		if (label !== undefined) {
			element.setAttribute('aria-label', label);
		}

		if (!this.footer.has(element)) {
			this.footer.add(element);
		}

		this.footer.show();

		if (!wasVisible) {
			this.chatElement.dispatchEvent(new CustomEvent('chat:typing-indicator-shown'));
		}
	}

	/**
	 * Hides the typing indicator. The footer is hidden as well if nothing else is left in it.
	 */
	public hide(): void {
		if (!this.element || !this.footer.has(this.element)) {
			return;
		}

		const wasVisible = this.isVisible();

		this.footer.remove(this.element);

		if (this.footer.isEmpty()) {
			this.footer.hide();
		}

		if (wasVisible) {
			this.chatElement.dispatchEvent(new CustomEvent('chat:typing-indicator-hidden'));
		}
	}

	public isVisible(): boolean {
		return this.element !== null && this.footer.has(this.element) && this.footer.isVisible();
	}

	private createElement(): HTMLElement {
		const element = document.createElement('span');
		element.classList.add('c-chat__typing-indicator');
		element.setAttribute('role', 'status');

		for (let i = 0; i < 3; i++) {
			const dot = document.createElement('span');
			dot.setAttribute('aria-hidden', 'true');
			element.appendChild(dot);
		}

		return element;
	}
}

export default TypingIndicator;
