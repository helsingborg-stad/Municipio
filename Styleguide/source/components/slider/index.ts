import VideoControls from '../../js/helpers/video';

const AUTOSLIDE = 'data-js-slider__autoslide';
const PAUSE_TOGGLE = 'c-slider__autoslide-toggle';
const IS_PAUSED = 'c-slider--is-paused';
const SLIDER_ITEM = 'c-slider__item';
const SLIDE_BY_PAGE = 'data-js-slider-slide-by-page';
const NARROW_ONLY = 'c-slider--narrow-only';
const IS_STATIC = 'data-js-slider-static';
const CAROUSEL_TRACK_ATTRIBUTES = ['tabindex', 'role', 'aria-roledescription'] as const;

export const SLIDER_READY_EVENT = 'slider:ready';
export const SLIDER_CHANGE_EVENT = 'slider:change';

const SCROLL_SETTLE_DELAY = 150;

type SliderReadyEventDetail = {
    sliderElement: Element;
    slider: Slider;
};

export type SliderChangeEventDetail = SliderReadyEventDetail & {
    index: number;
};

export default class Slider {
    private readonly sliderElement: HTMLElement;
    private readonly track: HTMLElement | null;
    private readonly slides: HTMLElement[];
    private readonly prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    private readonly autoplayDelay: number;
    private autoplayTimer: number | undefined;
    private scrollAnimationFrame: number | undefined;
    private scrollSettleTimer: number | undefined;
    private currentIndex = 0;

    constructor(slider: Element) {
        this.sliderElement = slider as HTMLElement;
        this.track = this.sliderElement.querySelector<HTMLElement>('[data-js-slider-track]');
        this.slides = Array.from(this.sliderElement.querySelectorAll<HTMLElement>(`[data-js-slider-slide], .${SLIDER_ITEM}`));
        this.autoplayDelay = this.getAutoplayDelay();
        this.setTrackLabel();
        this.lazyloadVideo();
        this.addVideoControls();

        if (!this.track || this.slides.length < 2) {
            this.sliderElement.querySelector('.c-slider__arrows')?.remove();
            this.dispatchReadyEvent();
            return;
        }

        this.currentIndex = this.getCurrentIndex();
        this.updateSlideMotionFromScroll();
        this.updateNavigation();
        this.setupNavigation();
        this.setupNarrowOnly();
        this.setupAutoplay();
        this.dispatchReadyEvent();
    }

    private getAutoplayDelay(): number {
        const delay = Number.parseInt(this.sliderElement.getAttribute(AUTOSLIDE) ?? '0', 10);
        return Number.isFinite(delay) && delay > 0 ? delay * 1000 : 0;
    }

    private setupNavigation(): void {
        const buttons = this.getNavigationButtons();
        buttons.previous?.addEventListener('click', () => this.goBy(-this.getNavigationStep(), true));
        buttons.next?.addEventListener('click', () => this.goBy(this.getNavigationStep(), true));
        this.track?.addEventListener('scroll', () => this.handleScroll(), { passive: true });
        this.track?.addEventListener('scrollend', () => this.handleScrollSettled());
        this.track?.addEventListener('keydown', (event) => this.handleKeydown(event));
    }

    private handleScroll(): void {
        if (this.scrollAnimationFrame !== undefined) return;

        this.scrollAnimationFrame = window.requestAnimationFrame(() => {
            this.updateSlideMotionFromScroll();
            this.updateNavigation();
            this.scrollAnimationFrame = undefined;
        });

        // Fallback for browsers without the scrollend event.
        window.clearTimeout(this.scrollSettleTimer);
        this.scrollSettleTimer = window.setTimeout(() => this.handleScrollSettled(), SCROLL_SETTLE_DELAY);
    }

    /**
     * Dispatches a change event once scrolling has settled on a new slide,
     * so slides passed during a smooth scroll do not trigger intermediate changes.
     */
    private handleScrollSettled(): void {
        window.clearTimeout(this.scrollSettleTimer);
        this.scrollSettleTimer = undefined;

        const index = this.getCurrentIndex();
        if (index === this.currentIndex) return;

        this.currentIndex = index;
        this.dispatchChangeEvent(index);
    }

    /**
     * Mirrors Minimal Slider's scroll-driven fade: a slide's opacity reflects
     * the proportion currently visible in the viewport.
     */
    private updateSlideMotionFromScroll(): void {
        if (!this.track || this.prefersReducedMotion.matches) {
            this.slides.forEach((slide) => {
                slide.style.removeProperty('--c-slider--slide-progress');
            });
            return;
        }

        const viewportLeft = this.track.scrollLeft;
        const viewportRight = viewportLeft + this.track.clientWidth;

        this.slides.forEach((slide) => {
            const slideLeft = slide.offsetLeft;
            const slideWidth = Math.max(1, slide.offsetWidth);
            const slideRight = slideLeft + slideWidth;
            const visibleWidth = Math.max(0, Math.min(slideRight, viewportRight) - Math.max(slideLeft, viewportLeft));

            slide.style.setProperty('--c-slider--slide-progress', (visibleWidth / slideWidth).toFixed(3));
        });
    }

    private handleKeydown(event: KeyboardEvent): void {
        switch (event.key) {
            case 'ArrowLeft':
                event.preventDefault();
                this.goBy(-this.getNavigationStep(), true);
                break;
            case 'ArrowRight':
                event.preventDefault();
                this.goBy(this.getNavigationStep(), true);
                break;
            case 'Home':
                event.preventDefault();
                this.goTo(0, true);
                break;
            case 'End':
                event.preventDefault();
                this.goTo(this.getLastStartIndex(), true);
                break;
        }
    }

    private goBy(offset: number, announce = false): void {
        this.goTo(this.getCurrentIndex() + offset, announce);
    }

    public goTo(index: number, announce = false): void {
        const targetIndex = Math.max(0, Math.min(index, this.getLastStartIndex()));
        const target = this.slides[targetIndex];
        if (announce) this.announceSlide(targetIndex);

        if (!this.track || !target) return;

        this.track.scrollTo({
            left: target.offsetLeft,
            behavior: this.prefersReducedMotion.matches ? 'auto' : 'smooth',
        });
    }

    public getCurrentIndex(): number {
        if (!this.track) return 0;

        return this.slides.reduce((currentIndex, slide, index) => {
            const currentDistance = Math.abs(this.slides[currentIndex].offsetLeft - this.track!.scrollLeft);
            const nextDistance = Math.abs(slide.offsetLeft - this.track!.scrollLeft);
            return nextDistance < currentDistance ? index : currentIndex;
        }, 0);
    }

    private getNavigationStep(): number {
        if (this.sliderElement.getAttribute(SLIDE_BY_PAGE) !== 'true') return 1;

        const inner = this.sliderElement.querySelector<HTMLElement>('[data-js-slider-inner]');
        const firstSlide = this.slides[0];
        if (!this.track || !inner || !firstSlide) return 1;

        const gap = Number.parseFloat(getComputedStyle(inner).columnGap) || 0;
        const columns = Math.round((this.track.clientWidth + gap) / (firstSlide.offsetWidth + gap));
        return Math.max(1, columns);
    }

    private getLastStartIndex(): number {
        return this.slides.length - (this.sliderElement.getAttribute(SLIDE_BY_PAGE) === 'true' ? this.getNavigationStep() : 1);
    }

    private getNavigationButtons(): { previous: HTMLButtonElement | null; next: HTMLButtonElement | null } {
        const selector = this.sliderElement.getAttribute('data-js-slider-buttons');
        const container = selector ? document.getElementById(selector) : this.sliderElement;
        return {
            previous: container?.querySelector<HTMLButtonElement>('[data-js-slider-prev]') ?? null,
            next: container?.querySelector<HTMLButtonElement>('[data-js-slider-next]') ?? null,
        };
    }

    /**
     * A narrow only slider is laid out as a grid in wider containers. While it
     * is not scrollable it should not be announced or focusable as a carousel.
     */
    private setupNarrowOnly(): void {
        const track = this.track;
        if (!track || !this.sliderElement.classList.contains(NARROW_ONLY) || typeof ResizeObserver === 'undefined') return;

        const carouselAttributes = new Map(
            CAROUSEL_TRACK_ATTRIBUTES.map((name) => [name, track.getAttribute(name)]),
        );

        const update = (): void => {
            const isStatic = getComputedStyle(track).overflowX === 'visible';
            if (isStatic === this.sliderElement.hasAttribute(IS_STATIC)) return;

            this.sliderElement.toggleAttribute(IS_STATIC, isStatic);
            carouselAttributes.forEach((value, name) => {
                if (isStatic || value === null) {
                    track.removeAttribute(name);
                } else {
                    track.setAttribute(name, value);
                }
            });

            if (isStatic) {
                track.removeAttribute('aria-label');
                this.slides.forEach((slide) => {
                    slide.removeAttribute('aria-label');
                    slide.style.removeProperty('--c-slider--slide-progress');
                });
            } else {
                this.setTrackLabel();
                this.updateSlideMotionFromScroll();
                this.updateNavigation();
            }
        };

        new ResizeObserver(update).observe(this.sliderElement);
        update();
    }

    private updateNavigation(): void {
        if (!this.track || this.sliderElement.hasAttribute(IS_STATIC)) return;

        const { previous, next } = this.getNavigationButtons();
        const atStart = this.track.scrollLeft <= 1;
        const atEnd = this.track.scrollLeft >= this.track.scrollWidth - this.track.clientWidth - 1;
        this.sliderElement.toggleAttribute('data-js-slider-at-end', atEnd && this.track.scrollWidth > this.track.clientWidth + 1);
        this.setButtonState(previous, atStart);
        this.setButtonState(next, atEnd);

        const currentSlide = this.getCurrentIndex() + 1;
        this.slides.forEach((slide, index) => {
            slide.setAttribute('aria-label', `${index + 1} of ${this.slides.length}`);
        });
        this.track.setAttribute('aria-label', `Slider, slide ${currentSlide} of ${this.slides.length}`);
    }

    private announceSlide(startIndex: number): void {
        const status = this.sliderElement.querySelector<HTMLElement>('[data-js-slider-status]');
        if (!status) return;

        const endIndex = Math.min(this.slides.length - 1, startIndex + this.getNavigationStep() - 1);
        status.textContent = startIndex === endIndex
            ? `Slide ${startIndex + 1} of ${this.slides.length}`
            : `Slides ${startIndex + 1} to ${endIndex + 1} of ${this.slides.length}`;
    }

    private setButtonState(button: HTMLButtonElement | null, disabled: boolean): void {
        if (!button) return;
        button.disabled = disabled;
        button.setAttribute('aria-disabled', String(disabled));
    }

    private setupAutoplay(): void {
        const toggle = this.sliderElement.querySelector<HTMLElement>(`.${PAUSE_TOGGLE}`);
        if (!this.autoplayDelay || !toggle) return;

        toggle.setAttribute('aria-label', 'Pause slider');
        toggle.addEventListener('click', () => this.toggleAutoplay());
        this.sliderElement.addEventListener('mouseenter', () => this.stopAutoplay());
        this.sliderElement.addEventListener('mouseleave', () => this.startAutoplay());
        this.sliderElement.addEventListener('focusin', () => this.stopAutoplay());
        this.sliderElement.addEventListener('focusout', () => this.startAutoplay());

        if (!this.prefersReducedMotion.matches && !this.sliderElement.classList.contains(IS_PAUSED)) {
            this.startAutoplay();
        }
    }

    private toggleAutoplay(): void {
        const paused = !this.sliderElement.classList.contains(IS_PAUSED);
        this.sliderElement.classList.toggle(IS_PAUSED, paused);
        const toggle = this.sliderElement.querySelector(`.${PAUSE_TOGGLE}`);
        toggle?.setAttribute('aria-label', paused ? 'Play slider' : 'Pause slider');
        this.announceAutoplay(paused);
        this.sliderElement.querySelectorAll<HTMLVideoElement>('video').forEach((video) => {
            if (paused) {
                video.pause();
            } else {
                void video.play();
            }
        });
        paused ? this.stopAutoplay() : this.startAutoplay();
    }

    private announceAutoplay(paused: boolean): void {
        const status = this.sliderElement.querySelector<HTMLElement>('[data-js-slider-status]');
        if (status) status.textContent = paused ? 'Autoplay paused' : 'Autoplay playing';
    }

    private startAutoplay(): void {
        if (!this.autoplayDelay || this.prefersReducedMotion.matches || this.sliderElement.classList.contains(IS_PAUSED) || this.autoplayTimer) return;
        this.autoplayTimer = window.setInterval(() => {
            const atEnd = this.track && this.track.scrollLeft >= this.track.scrollWidth - this.track.clientWidth - 1;
            this.goTo(atEnd ? 0 : this.getCurrentIndex() + this.getNavigationStep());
        }, this.autoplayDelay);
    }

    private stopAutoplay(): void {
        if (this.autoplayTimer === undefined) return;
        window.clearInterval(this.autoplayTimer);
        this.autoplayTimer = undefined;
    }

    private lazyloadVideo(): void {
        this.slides.forEach((slide) => {
            const sourceUrl = this.getSafeVideoUrl(slide.getAttribute('data-js-slider-video'));
            const source = slide.querySelector<HTMLSourceElement>('video source');
            if (sourceUrl && source) {
                source.src = sourceUrl;
                source.closest('video')?.load();
            }
        });
    }

    private getSafeVideoUrl(url: string | null): string | null {
        if (!url) return null;

        try {
            const parsedUrl = new URL(url, window.location.href);
            return ['http:', 'https:', 'blob:'].includes(parsedUrl.protocol) ? parsedUrl.href : null;
        } catch {
            return null;
        }
    }

    private addVideoControls(): void {
        this.slides.forEach((slide) => {
            if (slide.querySelector('video')) new VideoControls(slide);
        });
    }

    private setTrackLabel(): void {
        this.track?.setAttribute('aria-label', this.sliderElement.getAttribute('aria-label') ?? 'Slider');
    }

    private dispatchChangeEvent(index: number): void {
        this.sliderElement.dispatchEvent(new CustomEvent<SliderChangeEventDetail>(SLIDER_CHANGE_EVENT, {
            bubbles: true,
            detail: { sliderElement: this.sliderElement, slider: this, index },
        }));
    }

    private dispatchReadyEvent(): void {
        document.dispatchEvent(new CustomEvent<SliderReadyEventDetail>(SLIDER_READY_EVENT, {
            bubbles: true,
            detail: { sliderElement: this.sliderElement, slider: this },
        }));
    }
}

export function init(): void {
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.c-slider').forEach((slider) => {
            new Slider(slider);
        });
    });
}
