/**
 * Scrolls the given container to its bottom on the next animation frame,
 * so the layout of newly appended content is accounted for.
 */
export function scrollToBottom(container: HTMLElement): void {
	requestAnimationFrame(() => {
		container.scrollTop = container.scrollHeight;
	});
}
