import { expect, test } from '@playwright/test';

test('logotype grids support manual and autoplay sliders without arrows', async ({ page }) => {
	await page.goto('/components/logotypegrid');
	const sliders = page.locator('.markup-preview .c-logotypegrid--slider .c-slider');
	await expect(sliders).toHaveCount(2);
	const manual = sliders.nth(0);
	const autoplay = sliders.nth(1);
	await expect(manual.locator('.c-slider__item')).toHaveCount(8);
	await expect(manual).toHaveClass(/c-slider__peek/);
	await expect(manual).toHaveClass(/c-slider__peek--always/);
	await expect(sliders.locator('.c-slider__arrows')).toHaveCount(0);
	await expect(manual.locator('.c-slider__autoslide-toggle')).toHaveCount(0);
	await expect(autoplay.locator('.c-slider__autoslide-toggle')).toHaveAttribute('aria-label', 'Pause slider');
	// The toggle is only revealed (and clickable) while the slider is hovered or focused.
	await autoplay.hover();
	await autoplay.locator('.c-slider__autoslide-toggle').click();
	await expect(autoplay.locator('.c-slider__autoslide-toggle')).toHaveAttribute('aria-label', 'Play slider');
	const track = manual.locator('[data-js-slider-track]');
	await track.focus();
	await track.press('ArrowRight');
	await expect.poll(() => track.evaluate((element) => element.scrollLeft)).toBeGreaterThan(0);
});

test('always-on peek shows part of the next slide at narrow and wide container sizes', async ({ page }) => {
	await page.setViewportSize({ width: 1600, height: 900 });
	await page.goto('/components/logotypegrid');
	const slider = page.locator('.markup-preview .c-logotypegrid--slider .c-slider').first();
	const track = slider.locator('[data-js-slider-track]');
	const slides = slider.locator('.c-slider__item');
	for (const width of [400, 800]) {
		await slider.evaluate((element, value) => { element.style.width = `${value}px`; }, width);
		const trackBox = await track.boundingBox();
		const columns = width < 384 ? 1 : width < 576 ? 2 : width < 768 ? 3 : 4;
		const nextSlide = await slides.nth(columns).boundingBox();
		expect(nextSlide!.x).toBeLessThan(trackBox!.x + trackBox!.width);
		expect(nextSlide!.x + nextSlide!.width).toBeGreaterThan(trackBox!.x + trackBox!.width);
	}
});

test('grid logos are capped to the default width', async ({ page }) => {
	await page.goto('/components/logotypegrid');
	const logos = page.locator('.markup-preview .c-logotypegrid__logo');
	await expect(logos.first()).toBeVisible();
	for (const logo of await logos.all()) {
		const width = await logo.evaluate((element) => element.getBoundingClientRect().width);
		expect(width).toBeLessThanOrEqual(210.5);
	}
});
