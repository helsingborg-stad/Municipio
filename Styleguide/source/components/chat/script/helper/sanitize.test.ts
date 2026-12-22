import { sanitizeMarkup, sanitizeMarkupToFragment } from './sanitize';

describe('sanitizeMarkup', () => {
    it('keeps plain text and simple formatting', () => {
        expect(sanitizeMarkup('Hello <strong>world</strong><br>again')).toBe('Hello <strong>world</strong><br>again');
    });

    it('keeps safe links', () => {
        expect(sanitizeMarkup('<a href="https://example.com" target="_blank">link</a>'))
            .toBe('<a href="https://example.com" target="_blank">link</a>');
    });

    it.each([
        ['script tags', '<script>alert(1)</script>ok'],
        ['event handlers', '<p onclick="alert(1)">ok</p>'],
        ['images with onerror', '<img src=x onerror="alert(1)">ok'],
        ['javascript: urls', '<a href="javascript:alert(1)">ok</a>'],
        ['tab-obfuscated javascript: urls', '<a href="java&#9;script:alert(1)">ok</a>'],
        ['svg xlink:href', '<svg><a xlink:href="javascript:alert(1)"><text>ok</text></a></svg>'],
        ['mXSS via math/style', '<math><mtext><table><mglyph><style><img src=x onerror=alert(1)></style></mglyph></table></mtext></math>ok'],
    ])('removes %s', (_name, payload) => {
        const result = sanitizeMarkup(payload);
        expect(result).not.toMatch(/script|onerror|onclick|<img|<svg|xlink/i);
    });

    it('removes style attributes and unknown classes', () => {
        expect(sanitizeMarkup('<span class="foo" style="color:red">ok</span>')).toBe('<span>ok</span>');
    });

    it('replaces empty line-break wrappers with line breaks', () => {
        expect(sanitizeMarkup('a<div><br></div>b')).toBe('a<br>b');
    });
});

describe('sanitizeMarkupToFragment', () => {
    it('returns a fragment without unsafe nodes', () => {
        const fragment = sanitizeMarkupToFragment('<b>ok</b><img src=x onerror="alert(1)">');
        const container = document.createElement('div');
        container.appendChild(fragment);
        expect(container.innerHTML).toBe('<b>ok</b>');
    });
});
