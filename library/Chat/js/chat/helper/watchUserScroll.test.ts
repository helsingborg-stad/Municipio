import { watchUserScroll } from "./watchUserScroll";

describe("watchUserScroll", () => {
	// 1000px of content in a 200px tall container, so the bottom is at scrollTop 800
	const createContainer = (scrollTop = 800) => {
		const container = document.createElement("div");
		Object.defineProperty(container, "scrollHeight", { value: 1000, configurable: true });
		Object.defineProperty(container, "clientHeight", { value: 200, configurable: true });
		container.scrollTop = scrollTop;
		return container;
	};

	const scrollTo = (container: HTMLElement, scrollTop: number): void => {
		container.scrollTop = scrollTop;
		container.dispatchEvent(new Event("scroll"));
	};

	it("is not scrolled away from the start", () => {
		// Act
		const watcher = watchUserScroll(createContainer());

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("is scrolled away when the user scrolls up", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);

		// Act
		scrollTo(container, 500);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(true);
	});

	it("is scrolled away by a small step up while still close to the bottom", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);

		// Act
		scrollTo(container, 797);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(true);
	});

	it("is not scrolled away when shorter content moves the scroll position up", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);
		Object.defineProperty(container, "scrollHeight", { value: 900, configurable: true });

		// Act
		scrollTo(container, 700);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("is no longer scrolled away when the user scrolls back to the bottom", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);
		scrollTo(container, 500);

		// Act
		scrollTo(container, 800);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("counts being close to the bottom as being at the bottom", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);
		scrollTo(container, 500);

		// Act
		scrollTo(container, 780);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("stays scrolled away when the user scrolls down without reaching the bottom", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);
		scrollTo(container, 300);

		// Act
		scrollTo(container, 600);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(true);
	});

	it("is not scrolled away by scrolling down, which is what scrolling to the bottom from code does", () => {
		// Arrange
		const container = createContainer(0);
		const watcher = watchUserScroll(container);

		// Act
		scrollTo(container, 400);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("stops listening when stopped", () => {
		// Arrange
		const container = createContainer();
		const watcher = watchUserScroll(container);

		// Act
		watcher.stop();
		scrollTo(container, 500);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
	});

	it("does nothing without a container", () => {
		// Act
		const watcher = watchUserScroll(null);

		// Assert
		expect(watcher.hasScrolledAway()).toBe(false);
		expect(() => watcher.stop()).not.toThrow();
	});
});
