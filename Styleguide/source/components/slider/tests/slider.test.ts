import Slider, { SLIDER_CHANGE_EVENT, SLIDER_READY_EVENT } from '../index';

const SLIDE_WIDTH = 100;

function createSlider(slideCount = 3): { element: HTMLElement; track: HTMLElement } {
	const element = document.createElement('div');
	element.className = 'c-slider';
	element.innerHTML = `
		<div data-js-slider-track>
			<div data-js-slider-inner>
				${Array.from({ length: slideCount }, () => '<div class="c-slider__item"></div>').join('')}
			</div>
		</div>
	`;

	const track = element.querySelector<HTMLElement>('[data-js-slider-track]')!;
	let scrollLeft = 0;
	Object.defineProperty(track, 'scrollLeft', { get: () => scrollLeft, set: (value: number) => { scrollLeft = value; } });
	Object.defineProperty(track, 'clientWidth', { value: SLIDE_WIDTH });
	Object.defineProperty(track, 'scrollWidth', { value: SLIDE_WIDTH * slideCount });
	track.scrollTo = jest.fn((options?: ScrollToOptions | number) => {
		if (typeof options === 'object' && options.left !== undefined) scrollLeft = options.left;
	}) as unknown as HTMLElement['scrollTo'];

	element.querySelectorAll<HTMLElement>('.c-slider__item').forEach((slide, index) => {
		Object.defineProperty(slide, 'offsetLeft', { value: index * SLIDE_WIDTH });
		Object.defineProperty(slide, 'offsetWidth', { value: SLIDE_WIDTH });
	});

	document.body.appendChild(element);
	return { element, track };
}

describe('Slider', () => {
	beforeAll(() => {
		window.matchMedia = jest.fn().mockReturnValue({ matches: false });
	});

	afterEach(() => {
		document.body.innerHTML = '';
		jest.useRealTimers();
	});

	it('dispatches a ready event exposing the slider instance', () => {
		const { element } = createSlider();
		const listener = jest.fn();
		document.addEventListener(SLIDER_READY_EVENT, listener);

		const slider = new Slider(element);

		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener.mock.calls[0][0].detail).toEqual({ sliderElement: element, slider });
		document.removeEventListener(SLIDER_READY_EVENT, listener);
	});

	describe('narrow only', () => {
		let resizeCallback: (() => void) | undefined;

		beforeEach(() => {
			resizeCallback = undefined;
			(window as unknown as { ResizeObserver: unknown }).ResizeObserver = jest.fn((callback: () => void) => {
				resizeCallback = callback;
				return { observe: jest.fn(), disconnect: jest.fn() };
			});
		});

		afterEach(() => {
			delete (window as unknown as { ResizeObserver?: unknown }).ResizeObserver;
		});

		function createNarrowOnlySlider(): { element: HTMLElement; track: HTMLElement } {
			const slider = createSlider();
			slider.element.classList.add('c-slider--narrow-only');
			slider.track.setAttribute('tabindex', '0');
			slider.track.setAttribute('role', 'region');
			slider.track.setAttribute('aria-roledescription', 'carousel');
			return slider;
		}

		it('removes carousel semantics while laid out as a grid', () => {
			const { element, track } = createNarrowOnlySlider();
			track.style.overflowX = 'visible';

			new Slider(element);

			expect(element.hasAttribute('data-js-slider-static')).toBe(true);
			expect(track.hasAttribute('tabindex')).toBe(false);
			expect(track.hasAttribute('role')).toBe(false);
			expect(track.hasAttribute('aria-roledescription')).toBe(false);
			expect(track.hasAttribute('aria-label')).toBe(false);
			element.querySelectorAll('.c-slider__item').forEach((slide) => {
				expect(slide.hasAttribute('aria-label')).toBe(false);
			});
		});

		it('restores carousel semantics when the container becomes narrow', () => {
			const { element, track } = createNarrowOnlySlider();
			track.style.overflowX = 'visible';
			new Slider(element);

			track.style.overflowX = 'auto';
			resizeCallback?.();

			expect(element.hasAttribute('data-js-slider-static')).toBe(false);
			expect(track.getAttribute('tabindex')).toBe('0');
			expect(track.getAttribute('role')).toBe('region');
			expect(track.getAttribute('aria-roledescription')).toBe('carousel');
			expect(track.getAttribute('aria-label')).toMatch(/^Slider/);
			expect(element.querySelector('.c-slider__item')?.getAttribute('aria-label')).toBe('1 of 3');
		});

		it('keeps carousel semantics for sliders without the modifier', () => {
			const { element, track } = createSlider();
			track.setAttribute('tabindex', '0');
			track.style.overflowX = 'visible';

			new Slider(element);

			expect(element.hasAttribute('data-js-slider-static')).toBe(false);
			expect(track.getAttribute('tabindex')).toBe('0');
		});
	});

	it('scrolls the track to the requested slide with goTo', () => {
		const { element, track } = createSlider();
		const slider = new Slider(element);

		slider.goTo(2);

		expect(track.scrollTo).toHaveBeenCalledWith({ left: 2 * SLIDE_WIDTH, behavior: 'smooth' });
		expect(slider.getCurrentIndex()).toBe(2);
	});

	it('clamps goTo to the available slides', () => {
		const { element, track } = createSlider();
		const slider = new Slider(element);

		slider.goTo(10);

		expect(track.scrollTo).toHaveBeenCalledWith({ left: 2 * SLIDE_WIDTH, behavior: 'smooth' });
	});

	it('dispatches a change event once scrolling settles on a new slide', () => {
		const { element, track } = createSlider();
		const slider = new Slider(element);
		const listener = jest.fn();
		element.addEventListener(SLIDER_CHANGE_EVENT, listener);

		track.scrollLeft = SLIDE_WIDTH;
		track.dispatchEvent(new Event('scroll'));
		track.scrollLeft = 2 * SLIDE_WIDTH;
		track.dispatchEvent(new Event('scroll'));
		track.dispatchEvent(new Event('scrollend'));

		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener.mock.calls[0][0].detail).toEqual({ sliderElement: element, slider, index: 2 });
	});

	it('falls back to a timeout when scrollend is not dispatched', () => {
		jest.useFakeTimers();
		const { element, track } = createSlider();
		new Slider(element);
		const listener = jest.fn();
		element.addEventListener(SLIDER_CHANGE_EVENT, listener);

		track.scrollLeft = SLIDE_WIDTH;
		track.dispatchEvent(new Event('scroll'));
		expect(listener).not.toHaveBeenCalled();

		jest.advanceTimersByTime(200);

		expect(listener).toHaveBeenCalledTimes(1);
		expect(listener.mock.calls[0][0].detail.index).toBe(1);
	});

	it('does not dispatch a change event when the slide is unchanged', () => {
		const { element, track } = createSlider();
		new Slider(element);
		const listener = jest.fn();
		element.addEventListener(SLIDER_CHANGE_EVENT, listener);

		track.scrollLeft = 20;
		track.dispatchEvent(new Event('scroll'));
		track.dispatchEvent(new Event('scrollend'));

		expect(listener).not.toHaveBeenCalled();
	});
});
