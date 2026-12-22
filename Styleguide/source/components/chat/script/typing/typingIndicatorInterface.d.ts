interface TypingIndicatorInterface {
	getElement(): HTMLElement;
	show(label?: string): void;
	hide(): void;
	isVisible(): boolean;
}
