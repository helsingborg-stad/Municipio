import type NavigationItem from "./navigation-item";

const SLIDER_READY_EVENT = "slider:ready";
const SLIDER_CHANGE_EVENT = "slider:change";
const SLIDER_SELECTOR = "[data-js-backdrop-banner-slider]";

type StyleguideSlider = {
	goTo(index: number, announce?: boolean): void;
};

type SliderEventDetail = {
	sliderElement?: Element;
	slider?: StyleguideSlider;
	index?: number;
};

/**
 * Keeps the lower content slider in sync with the upper navigation items.
 */
export default class BackdropBannerSlider {
	private slider: StyleguideSlider | null = null;
	private readonly sliderElement: HTMLElement | null;

	constructor(
		backdropBanner: HTMLElement,
		private navigationItems: NavigationItem[],
	) {
		this.sliderElement = backdropBanner.querySelector<HTMLElement>(SLIDER_SELECTOR);

		if (!this.sliderElement) {
			return;
		}

		document.addEventListener(SLIDER_READY_EVENT, (event) => this.handleReady(event as CustomEvent<SliderEventDetail>));
		this.sliderElement.addEventListener(SLIDER_CHANGE_EVENT, (event) => this.handleChange(event as CustomEvent<SliderEventDetail>));
	}

	public goTo(index: number): void {
		this.slider?.goTo(index);
	}

	private handleReady(event: CustomEvent<SliderEventDetail>): void {
		if (event.detail?.sliderElement !== this.sliderElement || typeof event.detail.slider?.goTo !== "function") {
			return;
		}

		this.slider = event.detail.slider;
	}

	private handleChange(event: CustomEvent<SliderEventDetail>): void {
		const index = event.detail?.index;

		if (typeof index !== "number") {
			return;
		}

		this.navigationItems[index]?.activate();
	}
}
