class Footer implements FooterInterface {
	private isVisibleClass = 'is-visible';
	private reserveSpaceClass = 'c-chat__footer--reserve-space';
	private reservedContent = new Set<Node>();

	public constructor(private footerElement: HTMLElement) {}

	public getFooter(): HTMLElement {
		return this.footerElement;
	}

	public hide(): void {
		this.getFooter().classList.remove(this.isVisibleClass);
	}

	public show(): void {
		this.getFooter().classList.add(this.isVisibleClass);
	}

	public isVisible(): boolean {
		return this.getFooter().classList.contains(this.isVisibleClass);
	}

	/**
	 * Appends content to the footer.
	 * Returns the added node, keep it to remove it later.
	 */
	public add(content: Node, options: FooterContentOptions = {}): Node {
		this.getFooter().appendChild(content);

		if (options.reserveSpace) {
			this.reservedContent.add(content);
		}

		this.updateReserveSpace();

		return content;
	}

	/**
	 * Removes previously added content from the footer.
	 */
	public remove(content: Node): void {
		if (this.has(content)) {
			this.getFooter().removeChild(content);
		}

		this.reservedContent.delete(content);
		this.updateReserveSpace();
	}

	/**
	 * Removes all content from the footer.
	 */
	public clear(): void {
		this.getFooter().replaceChildren();
		this.reservedContent.clear();
		this.updateReserveSpace();
	}

	public has(content: Node): boolean {
		return content.parentNode === this.getFooter();
	}

	public isEmpty(): boolean {
		return this.getFooter().childElementCount === 0 && (this.getFooter().textContent ?? '').trim() === '';
	}

	public getContent(): string {
		return this.getFooter().innerHTML;
	}

	/**
	 * Replaces all footer content with the given content.
	 */
	public setContent(content: Node, options: FooterContentOptions = {}): void {
		this.getFooter().replaceChildren(content);
		this.reservedContent.clear();

		if (options.reserveSpace) {
			this.reservedContent.add(content);
		}

		this.updateReserveSpace();
	}

	/**
	 * The footer takes up space in the layout while it holds content added with reserveSpace.
	 */
	private updateReserveSpace(): void {
		this.reservedContent.forEach((content) => {
			if (!this.has(content)) {
				this.reservedContent.delete(content);
			}
		});

		this.getFooter().classList.toggle(this.reserveSpaceClass, this.reservedContent.size > 0);
	}
}

export default Footer;
