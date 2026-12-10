type Child = Node | string | null | undefined | false;

/**
 * Create an element with attributes and children. Text is always set as text, never as HTML.
 */
export const el = <K extends keyof HTMLElementTagNameMap>(
	tag: K,
	attributes: Record<string, string> = {},
	children: Child[] = [],
): HTMLElementTagNameMap[K] => {
	const element = document.createElement(tag);
	Object.entries(attributes).forEach(([name, value]) => element.setAttribute(name, value));
	children.forEach((child) => {
		if (child) {
			element.append(child);
		}
	});
	return element;
};
