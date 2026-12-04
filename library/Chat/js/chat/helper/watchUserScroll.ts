export interface UserScrollWatcher {
	/** True while the user has scrolled up and not yet come back to the bottom. */
	hasScrolledAway(): boolean;
	stop(): void;
}

/** How close to the bottom, in pixels, still counts as being at the bottom. */
const BOTTOM_THRESHOLD = 32;

/**
 * Watches whether the user has scrolled away from the bottom of the container, like chat
 * interfaces that stop following new content while you read further up, and follow again
 * once you're back at the bottom.
 *
 * Scrolling up is always the user, since scrolling to the bottom from code only moves down and
 * new content doesn't change the scroll position. So any input (wheel, touch, keyboard,
 * scrollbar) is covered without listening for each of them.
 */
export function watchUserScroll(scrollContainer: HTMLElement | null | undefined): UserScrollWatcher {
	const controller = new AbortController();
	let hasScrolledAway = false;
	let lastScrollTop = scrollContainer?.scrollTop ?? 0;
	let lastScrollHeight = scrollContainer?.scrollHeight ?? 0;

	scrollContainer?.addEventListener("scroll", () => {
		const { scrollTop, scrollHeight, clientHeight } = scrollContainer;
		// When content gets shorter the browser moves the scroll position up by itself
		const contentShrank = scrollHeight < lastScrollHeight;

		// Checked before the bottom threshold, so a small step up (trackpads scroll a few
		// pixels at a time) stops following instead of being pulled back to the bottom
		if (scrollTop < lastScrollTop && !contentShrank) {
			hasScrolledAway = true;
		} else if (scrollHeight - scrollTop - clientHeight <= BOTTOM_THRESHOLD) {
			hasScrolledAway = false;
		}

		lastScrollTop = scrollTop;
		lastScrollHeight = scrollHeight;
	}, { passive: true, signal: controller.signal });

	return {
		hasScrolledAway: () => hasScrolledAway,
		stop: () => controller.abort(),
	};
}
