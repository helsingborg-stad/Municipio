type FooterContentOptions = {
	/**
	 * Lets the footer take up space in the layout while this content is in it,
	 * instead of floating over the messages.
	 */
	reserveSpace?: boolean;
};

interface FooterInterface {
	getFooter(): HTMLElement;
	hide(): void;
	show(): void;
	isVisible(): boolean;
	add(content: Node, options?: FooterContentOptions): Node;
	remove(content: Node): void;
	clear(): void;
	has(content: Node): boolean;
	isEmpty(): boolean;
	getContent(): string;
	setContent(content: Node, options?: FooterContentOptions): void;
}
