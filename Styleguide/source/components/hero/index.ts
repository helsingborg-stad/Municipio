/** Keeps image/video playback controls in sync with component-local Design settings. */
class Hero {
	private controls: HTMLButtonElement | null;
	private image: HTMLElement | null;
	private video: HTMLVideoElement | null;
	private reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	constructor(private element: HTMLElement) {
		this.controls = element.querySelector('.c-hero__controls');
		this.image = element.querySelector('.c-hero__image, .c-hero__group-image');
		this.video = element.querySelector('video');
		this.controls?.addEventListener('click', () => {
			if (this.video) {
				if (this.video.paused) void this.video.play().catch(() => this.sync());
				else this.video.pause();
			} else {
				this.image?.classList.toggle('is-paused');
			}
			this.sync();
		});
		this.video?.addEventListener('play', () => this.sync());
		this.video?.addEventListener('pause', () => this.sync());
		this.reducedMotion.addEventListener('change', () => this.applyMotionPreference());
		// The customizer applies component overrides to the Hero's style attribute.
		new MutationObserver(() => this.sync()).observe(element, { attributes: true, attributeFilter: ['style', 'class'] });
		this.applyMotionPreference();
	}

	private applyMotionPreference(): void {
		if (this.reducedMotion.matches) this.video?.pause();
		this.sync();
	}

	private sync(): void {
		if (!this.controls) return;
		const animated = this.image && getComputedStyle(this.image).animationName !== 'none';
		this.controls.hidden = !this.video && !animated;
		const paused = this.video ? this.video.paused : this.image?.classList.contains('is-paused');
		this.controls.classList.toggle('is-paused', !!paused);
		this.controls.setAttribute('aria-label', `${paused ? 'Play' : 'Pause'} Hero media`);
		this.controls.setAttribute('aria-pressed', String(!!paused));
	}
}

export function init(): void {
	const initialize = () =>
		document.querySelectorAll<HTMLElement>('.c-hero').forEach((element) => {
			if (element.dataset.heroInitialized) return;
			element.dataset.heroInitialized = 'true';
			new Hero(element);
		});
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
	else initialize();
}
