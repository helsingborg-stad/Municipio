import { expect, type Locator, type Page, test } from '@playwright/test';

const hero = '.c-hero--default.c-hero--normal:not(.c-hero--stretch):not(.c-hero--has-content-background-color)';
const content = `${hero} .c-hero__content`;
const boxedHero = '#hero-content-container';
const cases = [
	['Title Size Multiplier', 'title-size-multiplier', `${hero} .c-hero__title`, 'font-size', '1', '1.5'],
	['Byline Size Multiplier', 'byline-size-multiplier', `${hero} .c-hero__byline`, 'font-size', '1', '1.5'],
	['Body Size Multiplier', 'body-size-multiplier', `${hero} .c-hero__body`, 'font-size', '1', '1.5'],
	['Horizontal Alignment', 'horizontal-alignment', `${hero} .c-hero__container`, 'justify-content', 'flex-start', 'flex-end'],
	['Vertical Alignment', 'vertical-alignment', `${hero} .c-hero__container`, 'align-self', 'flex-start', 'center'],
	['Text Alignment', 'text-alignment', `${hero} .c-hero__title`, 'text-align', 'left', 'right'],
	['Height Multiplier', 'height-multiplier', hero, 'min-height', '1', '2'],
	['Content Width Multiplier', 'content-width-scale', content, 'max-width', '0.5', '1'],
	['Container Padding Multiplier', 'container-padding-multiplier', content, 'padding-top', '1', '2'],
	['Content Element Whitespace Multiplier', 'content-whitespace-multiplier', `${hero} .c-hero__body`, 'margin-top', '1', '2'],
	['Vertical Whitespace Multiplier', 'vertical-whitespace-multiplier', content, 'margin-bottom', '1', '2'],
	['Rounded Content Corners', 'rounded-enabled', content, 'border-top-left-radius', '0', '1'],
	['Content Shadow', 'shadow-enabled', content, 'filter', '0', '1'],
	['Control Inset', 'control-inset-multiplier', '.c-hero--small .c-hero__controls', 'top', '1', '4'],
	['Text Entrance Duration', 'text-duration', `${hero} .c-hero__title`, 'animation-duration', '500ms', '1500ms'],
] as const;
const colorCases = [
	['Content Container Color', 'color--surface', content, 'background-color'],
	['Background Color', 'color--alpha', hero, 'background-color'],
	['Media Controls Color', 'color--primary', '.c-hero--small .c-hero__animation-pause-button', 'color'],
] as const;
const panelCases = [
	['Corner Radius', 'border-radius', content, 'border-top-left-radius', '1', '3'],
	['Corner Shape', 'corner-shape', content, 'corner-shape', 'round', 'bevel'],
	['Shadow Amount', 'shadow-amount', content, 'filter', '0.5', '1.5'],
	['Size', 'space', `${hero} .c-hero__body`, 'margin-top', '1', '2'],
] as const;
const mediaCases = ['small', 'normal', 'large'].flatMap((size) => [
	{ label: `${size[0].toUpperCase() + size.slice(1)} Compact Media Ratio`, variable: 'height-multiplier', size, width: 500 },
	{ label: `${size[0].toUpperCase() + size.slice(1)} Wide Media Ratio`, variable: 'height-multiplier', size, width: 1000 },
]);
const proportions = ['small', 'normal', 'large'].map((size) => ({ label: `${size[0].toUpperCase() + size.slice(1)} Preferred Height`, size }));
const expectedLabels = [...[...panelCases, ...colorCases, ...cases].map(([label]) => label), 'Content Background', 'Image Animation'].sort();

/** Apply a Hero override without requiring the customizer to expose it. */
async function setHeroOverride(page: Page, variable: string, value: string) {
	await page.locator('.c-hero').evaluateAll(
		(elements, { name, value }) => elements.forEach((element) => (element as HTMLElement).style.setProperty(name, value)),
		{ name: `--c-hero--${variable}`, value },
	);
}

function row(page: Page, variable: string): Locator {
	return page.locator(`db-control-row[data-variable="--c-hero--${variable}"]`);
}
async function setControl(page: Page, variable: string, value: string) {
	const control = row(page, variable);
	await expect(control).toBeVisible();
	const select = control.locator('select');
	if (await select.count()) {
		await select.selectOption(value);
		return;
	}
	const range = control.locator('input[type="range"]').first();
	await expect(range).toBeVisible();
	await range.evaluate((element: HTMLInputElement, next) => {
		element.value = next;
		element.dispatchEvent(new Event('input', { bubbles: true }));
	}, value);
}

/** Open the Hero customizer and expand its control categories. */
async function openPanel(page: Page) {
	await page.getByRole('button', { name: 'Open component customizer' }).click();
	await expect(page.locator('.db-builder-customizer')).toBeVisible();
	await page.locator('#db-component-select').selectOption('hero');
	for (const header of await page.locator('.db-category-collapsed .db-category-header').all()) {
		await header.click();
	}
}
async function computed(target: Locator, property: string) {
	return target.evaluate((element, prop) => getComputedStyle(element).getPropertyValue(prop).trim(), property);
}
// Compare painted sRGB pixels: computed colors may serialize as rgb() or color(srgb).
async function paintedColor(target: Locator) {
	return target.evaluate((element) => {
		const canvas = document.createElement('canvas');
		canvas.width = canvas.height = 1;
		const context = canvas.getContext('2d')!;
		context.fillStyle = getComputedStyle(element).color;
		context.fillRect(0, 0, 1, 1);
		return Array.from(context.getImageData(0, 0, 1, 1).data);
	});
}
async function changed(page: Page, variable: string, selector: string, property: string, a: string, b: string) {
	const target = page.locator(selector).first();
	await expect(target).toBeAttached();
	await setHeroOverride(page, variable, a);
	const before = await computed(target, property);
	await setHeroOverride(page, variable, b);
	await expect.poll(() => computed(target, property), `${variable} must change rendered ${property}`).not.toBe(before);
	return { target, before };
}

test.describe('Hero – rendered effects', () => {
	test.beforeEach(async ({ page }) => {
		await page.setViewportSize({ width: 1600, height: 1000 });
		// Retain animation metadata for duration assertions; finish motion only when measuring bounds.
		// Render all CTA sizes before the customizer discovers its targets. The copies
		// use the actual PHP-rendered variant rather than a synthetic test component.
		await page.route('**/components/hero', async (route) => {
			const response = await route.fetch();
			expect(response.status(), 'Hero documentation must render before fixture setup').toBe(200);
			let body = await response.text();
			const cta = body.match(/<section[^>]*class="[^"]*c-hero--callToActions[^"]*"[^>]*>[\s\S]*?<\/section>/)?.[0];
			if (!cta) throw new Error('Missing PHP-rendered call-to-action fixture');
			body = body.replace('</body>', ['small', 'large'].map((size) => cta.replace('c-hero--normal', `c-hero--${size}`)).join('') + '</body>');
			await route.fulfill({ response, body });
		});
		await page.goto('/components/hero');
		await page.locator('.c-hero').evaluateAll((elements) =>
			elements.forEach((element) => {
				(element as HTMLElement).style.width = '1000px';
				(element as HTMLElement).style.maxWidth = 'none';
			}),
		);
	});
	test('boots and exposes exactly the full control inventory', async ({ page }) => {
		await openPanel(page);
		const labels = page.locator('.db-builder-customizer db-control-row:visible .db-control-row-label-text');
		await expect(labels).toHaveCount(expectedLabels.length);
		expect((await labels.allTextContents()).map((label) => label.trim()).sort()).toEqual(expectedLabels);
	});
	test('alignment and content background controls change the hero', async ({ page }) => {
		await openPanel(page);
		const container = page.locator(`${hero} .c-hero__container`).first();
		await setControl(page, 'horizontal-alignment', 'flex-end');
		await expect(container).toHaveCSS('justify-content', 'flex-end');
		const target = page.locator(content).first();
		await setControl(page, 'content-background-enabled', '0');
		const before = await computed(target, 'background-color');
		await setControl(page, 'content-background-enabled', '1');
		await expect.poll(() => computed(target, 'background-color')).not.toBe(before);
	});
	for (const [label, variable, selector, property, a, b] of panelCases) {
		test(`${label} control changes computed ${property}`, async ({ page }) => {
			await openPanel(page);
			await setHeroOverride(page, 'content-background-enabled', '1');
			await setHeroOverride(page, 'rounded-enabled', '1');
			await setHeroOverride(page, 'shadow-enabled', '1');
			const target = page.locator(selector).first();
			await setControl(page, variable, a);
			const before = await computed(target, property);
			await setControl(page, variable, b);
			if (property === 'corner-shape') await expect(target).toHaveCSS(property, /^(bevel|superellipse\(0\))$/);
			else if (property === 'filter') await expect.poll(() => computed(target, property)).not.toBe(before);
			else await expect.poll(async () => parseFloat(await computed(target, property))).toBeGreaterThan(parseFloat(before));
		});
	}
	test('spacing multipliers retain positive rendered whitespace at 0.25', async ({ page }) => {
		await setHeroOverride(page, 'content-background-enabled', '1');
		for (const [variable, selector, property] of [
			['container-padding-multiplier', content, 'padding-top'],
			['content-whitespace-multiplier', `${hero} .c-hero__body`, 'margin-top'],
			['vertical-whitespace-multiplier', content, 'margin-bottom'],
		]) {
			await setHeroOverride(page, variable, '1');
			const baseline = parseFloat(await computed(page.locator(selector).first(), property));
			await setHeroOverride(page, variable, '0.25');
			const minimum = parseFloat(await computed(page.locator(selector).first(), property));
			expect(minimum).toBeGreaterThan(0);
			expect(minimum).toBeCloseTo(baseline * 0.25, 1);
		}
	});
	for (const [label, variable, selector, property, a, b] of cases) {
		test(`${label} changes computed ${property}`, async ({ page }) => {
			await setHeroOverride(page, 'content-background-enabled', '1');
			const { target, before } = await changed(page, variable, selector, property, a, b);
			if (['font-size', 'margin-top', 'margin-bottom', 'padding-top', 'padding-left', 'min-height', 'max-height', 'max-width', 'top', 'border-top-left-radius', 'animation-duration'].includes(property)) {
				expect(parseFloat(await computed(target, property))).toBeGreaterThan(parseFloat(before));
			}
		});
	}
	for (const { label, size } of proportions) {
		test(`${label} changes actual hero height`, async ({ page }) => {
			const target = page.locator(`.c-hero--default.c-hero--${size}`).first();
			// Isolate preferred height from content-driven height.
			await target.locator('.c-hero__container').evaluate((e) => ((e as HTMLElement).style.display = 'none'));
			const { target: root, before } = await changed(page, 'height-multiplier', `.c-hero--default.c-hero--${size}`, 'height', '1', '2');
			expect(parseFloat(await computed(root, 'height'))).toBeCloseTo(parseFloat(before) * 2, 0);
		});
	}
	for (const [size, viewportHeight, minimum] of [
		['small', 400, 320],
		['normal', 500, 400],
		['large', 700, 480],
	] as const) {
		test(`${size} hero prefers viewport height, keeps its minimum and grows with content`, async ({ page }) => {
			const root = page.locator(`.c-hero--default.c-hero--${size}`).first();
			// Fix the shared base input to test the size floor independently of theme defaults.
			await root.evaluate((e) => (e as HTMLElement).style.setProperty('--c-hero--base', '8px'));
			const container = root.locator('.c-hero__container');
			await container.evaluate((e) => ((e as HTMLElement).style.display = 'none'));
			expect(parseFloat(await computed(root, 'height'))).toBeCloseTo(viewportHeight, 0);
			await expect(root).toHaveCSS('max-height', 'none');
			// Width no longer determines preferred height through a percentage spacer.
			await root.evaluate((e) => ((e as HTMLElement).style.width = '300px'));
			expect(parseFloat(await computed(root, 'height'))).toBeCloseTo(viewportHeight, 0);
			await page.setViewportSize({ width: 1600, height: 200 });
			expect(parseFloat(await computed(root, 'height'))).toBeCloseTo(minimum, 0);
			await setHeroOverride(page, 'height-multiplier', '0.5');
			expect(parseFloat(await computed(root, 'height'))).toBeCloseTo(minimum, 0);
			await page.setViewportSize({ width: 1600, height: 1000 });
			await setHeroOverride(page, 'height-multiplier', '1');
			await root.evaluate((e) => ((e as HTMLElement).style.width = '1000px'));
			await container.evaluate((e) => (e as HTMLElement).style.removeProperty('display'));
			await root.locator('.c-hero__body').evaluate((e) => (e.textContent = 'Content must remain visible as the hero grows. '.repeat(400)));
			await root.evaluate((e) =>
				e
					.getAnimations({ subtree: true })
					.filter((a) => a.effect?.getTiming().iterations !== Infinity)
					.forEach((a) => a.finish()),
			);
			const bounds = (await root.boundingBox())!,
				bodyBounds = (await root.locator('.c-hero__body').boundingBox())!;
			expect(bounds.height).toBeGreaterThan(viewportHeight);
			expect(bodyBounds.y + bodyBounds.height).toBeLessThanOrEqual(bounds.y + bounds.height);
			// Scrollable overflow can include visual effects; verify the full content box
			// stays inside the section rather than treating scrollHeight as text geometry.
			const contentBounds = (await root.locator('.c-hero__content').boundingBox())!;
			expect(contentBounds.y).toBeGreaterThanOrEqual(bounds.y);
			expect(contentBounds.y + contentBounds.height).toBeLessThanOrEqual(bounds.y + bounds.height);
		});
	}
	for (const { label, variable, size, width } of mediaCases) {
		test(`${label} changes actual media height`, async ({ page }) => {
			const target = page.locator(`.c-hero--callToActions.c-hero--${size}`);
			await target.evaluate((e, w) => ((e as HTMLElement).style.width = `${w}px`), width);
			const { target: media, before } = await changed(page, variable, `.c-hero--callToActions.c-hero--${size} .c-hero__media`, 'height', '1', '2');
			expect(parseFloat(await computed(media, 'height'))).toBeCloseTo(parseFloat(before) * 2, 0);
		});
	}
	for (const [label, variable, selector, property] of colorCases) {
		test(`${label} changes computed ${property}`, async ({ page }) => {
			await openPanel(page);
			await setHeroOverride(page, 'content-background-enabled', '1');
			const target = page.locator(selector).first();
			const before = await computed(target, property);
			await row(page, variable).locator('.db-swatch-select-option[aria-selected="false"]').first().click();
			await expect.poll(() => computed(target, property)).not.toBe(before);
		});
	}
	test('an enabled shadow uses the Hero shadow palette override', async ({ page }) => {
		await setHeroOverride(page, 'content-background-enabled', '1');
		await setHeroOverride(page, 'shadow-enabled', '1');
		await changed(page, 'shadow-palette', content, 'filter', '#000000', '#ff00ff');
	});
	test('image animation changes rendered motion and supports pause, off and reduced motion', async ({ page }) => {
		const root = page.locator(hero).first(),
			image = root.locator('.c-hero__image');
		const control = root.locator('.c-hero__controls');
		// Keep playback controls clear of the floating Design panel.
		await root.evaluate((e) => (e.style.width = '600px'));
		await expect(image).toHaveCSS('animation-name', 'none');
		await expect(control).toBeHidden();
		await setHeroOverride(page, 'image-animation', 'ken-burns-animation 40s ease infinite');
		await expect(image).toHaveCSS('animation-name', 'ken-burns-animation');
		await expect(image).toHaveCSS('animation-duration', '40s');
		await root.hover();
		await control.click();
		await expect(image).toHaveCSS('animation-play-state', 'paused');
		await control.click();
		await expect(image).toHaveCSS('animation-play-state', 'running');
		await page.emulateMedia({ reducedMotion: 'reduce' });
		await expect(image).toHaveCSS('animation-name', 'none');
		await expect(control).toBeHidden();
		await page.emulateMedia({ reducedMotion: 'no-preference' });
		await setHeroOverride(page, 'image-animation', 'none');
		await expect(image).toHaveCSS('animation-name', 'none');
		await expect(control).toBeHidden();
	});
	for (const [name, selector, imageSelector] of [
		['two-column', '.c-hero--twoColumn', '.c-hero__group-image'],
		['call-to-action', '.c-hero--callToActions.c-hero--normal', '.c-hero__image'],
	]) {
		test(`image animation also affects ${name} media`, async ({ page }) => {
			const root = page.locator(selector),
				image = root.locator(imageSelector);
			await root.evaluate((e) => (e.style.width = '600px'));
			await setHeroOverride(page, 'image-animation', 'ken-burns-animation 40s ease infinite');
			await expect(image).toHaveCSS('animation-name', 'ken-burns-animation');
			const before = await computed(image, 'transform');
			await image.evaluate((e) => {
				e.getAnimations()[0].currentTime = 20000;
			});
			expect(await computed(image, 'transform')).not.toBe(before);
			await root.hover();
			await root.locator('.c-hero__controls').click();
			await expect(image).toHaveCSS('animation-play-state', 'paused');
		});
	}
	test('CTA title and paragraph use the selected background swatch contrast', async ({ page }) => {
		await openPanel(page);
		const root = page.locator('.c-hero--callToActions.c-hero--normal');
		const title = root.locator('.c-hero__title [data-component="typography"]');
		const paragraph = root.locator('.c-hero__body > [data-component="typography"]');
		const options = row(page, 'color--alpha').locator('.db-swatch-select-option');
		const count = await options.count();
		expect(count).toBeGreaterThan(1);
		for (let index = 0; index < count; index++) {
			const option = options.nth(index);
			const contrast = option.locator('.db-swatch-select-chip-contrast');
			await expect(contrast).toHaveCount(1);
			await option.click();
			const expected = await paintedColor(contrast);
			await expect.poll(() => paintedColor(title), `Title contrast for swatch ${index}`).toEqual(expected);
			await expect.poll(() => paintedColor(paragraph), `Paragraph contrast for swatch ${index}`).toEqual(expected);
		}
	});
	test('hero without media uses background contrast and never renders an overlay', async ({ page }) => {
		await openPanel(page);
		await setHeroOverride(page, 'content-background-enabled', '0');
		const root = page.locator('#hero-without-image');
		await expect(root).toBeAttached();
		await expect(root).not.toHaveClass(/c-hero--(?:image|video|overlay)(?:\s|$)/);
		await expect(root.locator('.c-hero__image, .c-hero__video, .c-hero__overlay')).toHaveCount(0);
		const text = root.locator('.c-hero__title, .c-hero__byline, .c-hero__body');
		await expect(text).toHaveCount(3);
		// A deliberately different global overlay contrast must not color this text.
		await root.evaluate((element: HTMLElement) => element.style.setProperty('--color--alpha-contrast', '#ff00ff'));
		const options = row(page, 'color--alpha').locator('.db-swatch-select-option');
		expect(await options.count()).toBeGreaterThan(1);
		const backgrounds = new Set<string>();
		for (let index = 0; index < (await options.count()); index++) {
			await options.nth(index).click();
			backgrounds.add(await computed(root, 'background-color'));
			const expected = await paintedColor(options.nth(index).locator('.db-swatch-select-chip-contrast'));
			for (const element of await text.all()) {
				await expect.poll(() => paintedColor(element)).toEqual(expected);
			}
		}
		expect(backgrounds.size).toBeGreaterThan(1);
		const before = await paintedColor(text.first());
		// Older markup may still include the overlay class without a media modifier.
		await root.evaluate((element) => element.classList.add('c-hero--overlay'));
		expect(await paintedColor(text.first())).toEqual(before);
		await expect(text.first()).toHaveCSS('text-shadow', 'none');
	});
	test('hero without media uses content-container contrast when enabled', async ({ page }) => {
		await openPanel(page);
		await setHeroOverride(page, 'content-background-enabled', '1');
		const root = page.locator('#hero-without-image');
		const before = await computed(root, 'background-color');
		const options = row(page, 'color--surface').locator('.db-swatch-select-option');
		expect(await options.count()).toBeGreaterThan(1);
		for (let index = 0; index < (await options.count()); index++) {
			await options.nth(index).click();
			const expected = await paintedColor(options.nth(index).locator('.db-swatch-select-chip-contrast'));
			for (const element of await root.locator('.c-hero__title, .c-hero__byline, .c-hero__body').all()) {
				await expect.poll(() => paintedColor(element)).toEqual(expected);
			}
		}
		expect(await computed(root, 'background-color')).toBe(before);
		await expect(root.locator('.c-hero__overlay')).toHaveCount(0);
	});
	for (const media of ['image', 'video'] as const) {
		test(`unboxed ${media} text follows the global overlay contrast for every background swatch`, async ({ page }) => {
			await openPanel(page);
			await setHeroOverride(page, 'content-background-enabled', '0');
			const root = media === 'image' ? page.locator(hero).first() : page.locator('.c-hero--video').first();
			await expect(root).toHaveClass(/c-hero--overlay/);
			await expect(root).toHaveClass(new RegExp(`c-hero--${media}(?:\\s|$)`));
			await expect(root.locator(`.c-hero__${media}`)).toBeAttached();
			const text = root.locator('.c-hero__content :is(.c-hero__title, .c-hero__byline, .c-hero__body)');
			expect(await text.count()).toBeGreaterThanOrEqual(media === 'image' ? 3 : 2);
			const options = row(page, 'color--alpha').locator('.db-swatch-select-option');
			expect(await options.count()).toBeGreaterThan(1);
			for (const lightOverlay of [false, true]) {
				await root.evaluate((element: HTMLElement, light) => {
					element.style.setProperty('--color--alpha', light ? 'rgb(255 255 255 / 80%)' : 'rgb(0 0 0 / 80%)');
					element.style.setProperty('--color--alpha-contrast', light ? '#000000' : '#ffffff');
				}, lightOverlay);
				await expect(root.locator('.c-hero__overlay')).toHaveCSS('background-color', lightOverlay ? 'rgba(255, 255, 255, 0.8)' : 'rgba(0, 0, 0, 0.8)');
				for (let index = 0; index < (await options.count()); index++) {
					await options.nth(index).click();
					for (const element of await text.all()) {
						await expect.poll(() => paintedColor(element)).toEqual(lightOverlay ? [0, 0, 0, 255] : [255, 255, 255, 255]);
					}
				}
			}
		});
	}
	test('background swatch leaves the global overlay and boxed content colors unchanged', async ({ page }) => {
		await openPanel(page);
		await setHeroOverride(page, 'content-background-enabled', '1');
		const root = page.locator(hero).first(),
			box = root.locator('.c-hero__content');
		const overlay = root.locator('.c-hero__overlay');
		const title = box.locator('.c-hero__title');
		const before = [await computed(root, 'background-color'), await computed(box, 'background-color'), await computed(title, 'color'), await computed(overlay, 'background-color')];
		await row(page, 'color--alpha').locator('.db-swatch-select-option[aria-selected="false"]').first().click();
		expect(await computed(root, 'background-color')).not.toBe(before[0]);
		expect(await computed(box, 'background-color')).toBe(before[1]);
		expect(await computed(title, 'color')).toBe(before[2]);
		expect(await computed(overlay, 'background-color')).toBe(before[3]);
	});
	test('content-container example uses the boolean argument without inline colors', async ({ page }) => {
		const root = page.locator(boxedHero),
			box = root.locator('.c-hero__content');
		await expect(root).toHaveCount(1);
		await expect(root).toHaveClass(/c-hero--has-content-background-color/);
		await expect(box).toBeAttached();
		expect(parseFloat(await computed(box, 'padding-top'))).toBeGreaterThan(0);
		expect(parseFloat(await computed(box, 'margin-bottom'))).toBeGreaterThan(0);
		expect(await box.getAttribute('style')).toBeNull();
	});
	test('content swatch changes the enabled container without changing the hero background or overlay', async ({ page }) => {
		await openPanel(page);
		const root = page.locator(boxedHero),
			box = root.locator('.c-hero__content');
		await expect(root).toHaveClass(/c-hero--has-content-background-color/);
		await expect(box).toBeAttached();
		const before = [await computed(box, 'background-color'), await computed(root, 'background-color'), await computed(root.locator('.c-hero__overlay'), 'background-color')];
		await row(page, 'color--surface').locator('.db-swatch-select-option[aria-selected="false"]').first().click();
		expect(await computed(box, 'background-color')).not.toBe(before[0]);
		expect(await computed(root, 'background-color')).toBe(before[1]);
		expect(await computed(root.locator('.c-hero__overlay'), 'background-color')).toBe(before[2]);
		expect(await paintedColor(box.locator('.c-hero__title'))).toEqual(await paintedColor(box));
	});
	test('background switch gates padding, surface, overlay and contrast; whitespace remains', async ({ page }) => {
		const target = page.locator(content).first();
		await setHeroOverride(page, 'content-background-enabled', '1');
		const surface = await computed(target, 'background-color');
		const contrast = await computed(target.locator('.c-hero__title'), 'color');
		expect(parseFloat(await computed(target, 'padding-top'))).toBeGreaterThan(0);
		await setHeroOverride(page, 'content-background-enabled', '0');
		await expect(target).toHaveCSS('padding-top', '0px');
		expect(await computed(target, 'background-color')).not.toBe(surface);
		expect(await computed(target.locator('.c-hero__title'), 'color')).not.toBe(contrast);
		expect(parseFloat(await computed(target, 'margin-top'))).toBeGreaterThan(0);
		expect(parseFloat(await computed(target, 'margin-bottom'))).toBeGreaterThan(0);
		await expect(page.locator(`${hero} .c-hero__overlay`).first()).toHaveCSS('opacity', '1');
	});
	test('background off overrides the contentBackground argument and removes padding', async ({ page }) => {
		const root = page.locator(boxedHero);
		await expect(root).toHaveClass(/c-hero--has-content-background-color/);
		const target = root.locator('.c-hero__content');
		await expect(target).toBeAttached();
		await setHeroOverride(page, 'content-background-enabled', '1');
		expect(parseFloat(await computed(target, 'padding-top'))).toBeGreaterThan(0);
		await setHeroOverride(page, 'content-background-enabled', '0');
		await expect(target).toHaveCSS('padding-top', '0px');
		await expect(target).toHaveCSS('background-color', 'color(srgb 0 0 0 / 0)');
	});
	for (const [label, variable, selector] of [
		['title', 'title-size-multiplier', '.c-hero--callToActions .c-hero__title .c-typography'],
		['body', 'body-size-multiplier', '.c-hero--callToActions .c-hero__body .c-typography'],
	] as const) {
		test(`CTA ${label} multiplier changes rendered text size`, async ({ page }) => {
			await changed(page, variable, selector, 'font-size', '1', '1.5');
		});
	}
	test('container resizing and inherited inset change actual padding', async ({ page }) => {
		await setHeroOverride(page, 'content-background-enabled', '1');
		const root = page.locator(hero).first(),
			target = root.locator('.c-hero__content');
		const padding = [];
		for (const width of [300, 400, 800]) {
			await root.evaluate((e, w) => ((e as HTMLElement).style.width = `${w}px`), width);
			padding.push(parseFloat(await computed(target, 'padding-left')));
		}
		expect(padding[1]).toBeCloseTo(padding[0] * 1.5, 1);
		expect(padding[2]).toBeCloseTo(padding[0] * 2, 1);
		await root.evaluate((e) => (e as HTMLElement).style.setProperty('--inherit-inset-multiplier', '3'));
		expect(parseFloat(await computed(target, 'padding-left'))).toBeCloseTo(padding[0] * 3, 1);
	});
	test('content element whitespace also separates the action button from text', async ({ page }) => {
		const selector = '.c-hero--default .c-hero__content:has(> .c-button) > .c-button';
		const { target, before } = await changed(page, 'content-whitespace-multiplier', selector, 'margin-top', '1', '2');
		expect(parseFloat(await computed(target, 'margin-top'))).toBeGreaterThan(parseFloat(before));
	});
	for (const [name, selector, paddingSelector, whitespaceProperty] of [
		['two-column', '.c-hero--twoColumn', '.c-hero__content', 'padding-top'],
		['call-to-action', '.c-hero--callToActions.c-hero--normal', '.c-hero__text', 'padding-top'],
	] as const) {
		test(`shared multipliers affect ${name} layout`, async ({ page }) => {
			await setHeroOverride(page, 'content-background-enabled', '1');
			await changed(page, 'container-padding-multiplier', `${selector} ${paddingSelector}`, 'padding-left', '1', '2');
			await changed(page, 'vertical-whitespace-multiplier', name === 'two-column' ? selector : `${selector} .c-hero__text`, whitespaceProperty, '1', '2');
			await changed(page, 'content-width-scale', `${selector} ${name === 'two-column' ? '.c-hero__content' : '.c-hero__text > .o-grid'}`, 'width', '0.5', '1');
		});
	}
	for (const [label, variable, property, values, axis] of [['vertical', 'vertical-alignment', 'justify-content', ['flex-start', 'center', 'flex-end'], 'y']] as const) {
		test(`multi-column ${label} alignment changes computed layout and text position`, async ({ page }) => {
			const group = page.locator('.c-hero--twoColumn .c-hero__group-content');
			// Short copy leaves measurable room in both axes within the real text column.
			await group
				.locator('[data-component="typography"]')
				.first()
				.evaluate((e) => (e.textContent = 'Short title'));
			await group
				.locator('[data-component="typography"]')
				.nth(1)
				.evaluate((e) => (e.textContent = 'Short paragraph'));
			const title = group.locator('[data-component="typography"]').first();
			const positions = [];
			for (const value of values) {
				await setHeroOverride(page, variable, value);
				await expect(group).toHaveCSS(property, value);
				// Entrance transforms must not affect layout comparisons.
				await group.evaluate((e) => e.getAnimations({ subtree: true }).forEach((a) => a.finish()));
				positions.push((await title.boundingBox())![axis]);
			}
			expect(positions[1]).toBeGreaterThan(positions[0] + 1);
			expect(positions[2]).toBeGreaterThan(positions[1] + 1);
		});
	}
	test('multi-column horizontal alignment swaps the text and image columns', async ({ page }) => {
		const root = page.locator('.c-hero--twoColumn');
		const text = root.locator('.c-hero__content-container'),
			image = root.locator('.c-hero__image-container');
		for (const [value, textFirst] of [
			['flex-start', true],
			['flex-end', false],
			['center', true],
		] as const) {
			await setHeroOverride(page, 'horizontal-alignment', value);
			expect(await computed(text, 'grid-column-start')).toBe(value);
			const textBox = (await text.boundingBox())!,
				imageBox = (await image.boundingBox())!;
			if (textFirst) expect(textBox.x + textBox.width).toBeLessThanOrEqual(imageBox.x);
			else expect(imageBox.x + imageBox.width).toBeLessThanOrEqual(textBox.x);
		}
	});
	test('multi-column text alignment visibly moves the title glyphs', async ({ page }) => {
		const group = page.locator('.c-hero--twoColumn .c-hero__group-content');
		const title = group.locator('[data-component="typography"]').first();
		await title.evaluate((e) => (e.textContent = 'Short title'));
		const positions = [];
		for (const value of ['left', 'center', 'right']) {
			await setHeroOverride(page, 'text-alignment', value);
			await expect(group).toHaveCSS('text-align', value);
			await expect(title).toHaveCSS('text-align', value);
			const groupBox = (await group.boundingBox())!,
				titleBox = (await title.boundingBox())!;
			expect(titleBox.width).toBeCloseTo(groupBox.width, 0);
			positions.push(
				await title.evaluate((e) => {
					const range = document.createRange();
					range.selectNodeContents(e);
					return range.getBoundingClientRect().x;
				}),
			);
		}
		expect(positions[1]).toBeGreaterThan(positions[0] + 1);
		expect(positions[2]).toBeGreaterThan(positions[1] + 1);
	});
	test('shared element whitespace affects two-column text and call-to-action buttons', async ({ page }) => {
		await changed(page, 'content-whitespace-multiplier', '.c-hero--twoColumn .c-hero__group-content', 'row-gap', '1', '2');
		await changed(page, 'content-whitespace-multiplier', '.c-hero--callToActions.c-hero--normal .c-hero__buttons', 'gap', '1', '2');
	});
	test('reset restores rendered spacing and corner radius', async ({ page }) => {
		await openPanel(page);
		await setHeroOverride(page, 'content-background-enabled', '1');
		await setHeroOverride(page, 'rounded-enabled', '1');
		const target = page.locator(content).first();
		const body = target.locator('.c-hero__body');
		const rendered = () => Promise.all([computed(body, 'margin-top'), computed(target, 'border-top-left-radius')]);
		const baseline = await rendered();
		await setControl(page, 'space', '2');
		await setControl(page, 'border-radius', '3');
		const updated = await rendered();
		expect(updated[0]).not.toBe(baseline[0]);
		expect(updated[1]).not.toBe(baseline[1]);
		page.once('dialog', (dialog) => dialog.accept());
		await page.locator('[data-action="reset-component"]').click();
		await expect.poll(rendered).toEqual(baseline);
	});
});
