function renderBanner(itemCount = 3): { banner: HTMLElement; items: HTMLElement[]; sliderElement: HTMLElement } {
	document.body.innerHTML = `
		<div data-js-backdrop-banner>
			<div data-js-backdrop-banner-image-front></div>
			<div data-js-backdrop-banner-image-back></div>
			${Array.from(
				{ length: itemCount },
				(_, index) => `<div data-js-backdrop-banner-navigation-item="${index}" data-js-backdrop-banner-image-url="image-${index}.jpg"></div>`,
			).join("")}
			<div class="c-slider" data-js-backdrop-banner-slider="true"></div>
		</div>
	`;

	return {
		banner: document.querySelector<HTMLElement>("[data-js-backdrop-banner]")!,
		items: Array.from(document.querySelectorAll<HTMLElement>("[data-js-backdrop-banner-navigation-item]")),
		sliderElement: document.querySelector<HTMLElement>("[data-js-backdrop-banner-slider]")!,
	};
}

function dispatchSliderReady(sliderElement: Element, slider: { goTo: jest.Mock }): void {
	document.dispatchEvent(new CustomEvent("slider:ready", { detail: { sliderElement, slider } }));
}

describe("backdrop banner", () => {
	beforeEach(() => {
		jest.resetModules();
		(global as any).ResizeObserver = jest.fn().mockImplementation(() => ({ observe: jest.fn() }));
	});

	it("activates the hovered navigation item without a slider", () => {
		const { items } = renderBanner();
		require("./backdrop-banner");

		items[1].dispatchEvent(new MouseEvent("mouseenter"));

		expect(items[1].classList.contains("is-active")).toBe(true);
		expect(items.filter((item) => item.classList.contains("is-active"))).toHaveLength(1);
	});

	it("does not activate on hover when the banner has no-hover", () => {
		const { banner, items } = renderBanner();
		require("./backdrop-banner");
		banner.classList.add("no-hover");

		items[1].dispatchEvent(new MouseEvent("mouseenter"));

		expect(items[1].classList.contains("is-active")).toBe(false);
	});

	it("moves the lower slider to the hovered item", () => {
		const { items, sliderElement } = renderBanner();
		require("./backdrop-banner");
		const slider = { goTo: jest.fn() };
		dispatchSliderReady(sliderElement, slider);

		items[2].dispatchEvent(new MouseEvent("mouseenter"));

		expect(slider.goTo).toHaveBeenCalledWith(2);
	});

	it("ignores ready events from other sliders", () => {
		const { items } = renderBanner();
		require("./backdrop-banner");
		const otherSlider = { goTo: jest.fn() };
		dispatchSliderReady(document.createElement("div"), otherSlider);

		items[2].dispatchEvent(new MouseEvent("mouseenter"));

		expect(otherSlider.goTo).not.toHaveBeenCalled();
	});

	it("activates the matching navigation item when the slider changes", () => {
		const { items, sliderElement } = renderBanner();
		require("./backdrop-banner");

		sliderElement.dispatchEvent(new CustomEvent("slider:change", { detail: { index: 2 } }));

		expect(items[2].classList.contains("is-active")).toBe(true);
	});
});
