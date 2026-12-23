import { test, expect } from '@playwright/test';

test('standalone docs render bundled components and assets', async ({ page, request, baseURL }) => {
    const errors = [];
    const links = new Set();
    const local = url => new URL(url).origin === baseURL;
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });
    page.on('requestfailed', req => {
        if (local(req.url())) errors.push(`${req.url()}: ${req.failure().errorText}`);
    });
    page.on('response', response => {
        if (!local(response.url())) return;
        const type = response.request().resourceType();
        const mime = response.headers()['content-type'] ?? '';
        if (response.status() >= 400 || (['stylesheet', 'script', 'image'].includes(type) && mime.includes('text/html'))) {
            errors.push(`${response.status()} ${mime} ${response.url()}`);
        }
    });

    for (const path of ['/', '/concepts/token-system', '/components', '/components/button', '/components/card']) {
        expect((await page.goto(path)).status(), path).toBe(200);
        await expect(page.locator('body')).not.toContainText('Error 404');
        await expect(page.locator('link[rel="stylesheet"][href*="/assets/dist/"]').first()).toBeAttached();
        await expect(page.locator('script[src*="/assets/dist/"]').first()).toBeAttached();
        if (path.startsWith('/components/')) {
            const component = path.split('/').pop();
            await expect(page.locator(`.markup-preview .c-${component}`).first()).toBeAttached();
        }
        if (path === '/components/button') {
            await expect(page.locator('.markup-preview .c-icon--svg-material svg').first()).toBeAttached();
        }
        for (const href of await page.locator('a[href]:not(.markup-preview *)').evaluateAll(nodes => nodes.map(a => a.href).filter(href => typeof href === 'string'))) {
            if (href && local(href)) links.add(href.split('#')[0]);
        }
    }
    expect(links.has(`${baseURL}/components/button`)).toBeTruthy();
    for (const href of links) {
        const response = await request.get(href);
        expect(response.ok(), href).toBeTruthy();
        expect(await response.text(), href).not.toContain('Error 404');
        await response.dispose();
    }
    const sprite = await request.get('/assets/dist/icons/material-symbols-outlined.svg');
    expect(await sprite.text()).toContain('<symbol');
    if (process.env.IMAGE_SMOKE) {
        for (const path of ['/.env', '/config.php', '/composer.lock', '/vendor/autoload.php', '/source/php/App.php', '/cache/test']) {
            expect((await request.get(path)).status(), path).toBe(404);
        }
    }
    expect(errors).toEqual([]);
});
