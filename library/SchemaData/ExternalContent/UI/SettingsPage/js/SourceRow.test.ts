/**
 * @jest-environment jsdom
 */
import { createTranslate } from './describe';
import { mountRow } from './fixtures';
import PreviewClient from './PreviewClient';
import SourceRow from './SourceRow';
import { PreviewResponse } from './types';

const t = createTranslate({ statusObjects: '%s objects', statusError: 'Error', statusStale: 'Changed since test', statusUntested: 'Not tested' });

const clientReturning = (response: PreviewResponse) => {
	const client = new PreviewClient({ ajaxUrl: '', action: '', nonce: '' });
	jest.spyOn(client, 'preview').mockResolvedValue(response);
	return client;
};

describe('SourceRow', () => {
	afterEach(() => (document.body.innerHTML = ''));

	it('adds a header with the post type and a chip per rule', () => {
		const row = mountRow({ rules: [['name', 'CONTAINS', 'concert']] });
		new SourceRow(row, clientReturning({ ok: false, message: '' }), t, false);

		expect(row.querySelector('.mun-ec-header__title')?.textContent).toBe('Event');
		expect(row.querySelectorAll('.mun-ec-chip')).toHaveLength(1);
		expect(row.querySelector('.mun-ec-chip')?.textContent).toBe('name ∋ “concert”');
		expect(row.querySelector('.mun-ec-status')?.textContent).toBe('Not tested');
	});

	it('collapses and expands the row', () => {
		const row = mountRow();
		const sourceRow = new SourceRow(row, clientReturning({ ok: false, message: '' }), t, true);
		const toggle = row.querySelector('.mun-ec-header__toggle') as HTMLButtonElement;

		expect(row.classList.contains(SourceRow.COLLAPSED_CLASS)).toBe(true);
		expect(toggle.getAttribute('aria-expanded')).toBe('false');

		toggle.click();

		expect(sourceRow.isCollapsed()).toBe(false);
		expect(toggle.getAttribute('aria-expanded')).toBe('true');
	});

	it('shows the result of a test and sends the current settings', async () => {
		const row = mountRow();
		const client = clientReturning({ ok: true, total: 10, matched: 4, samples: [{ name: 'Concert', id: 'e1', data: { name: 'Concert' } }], query: '' });
		const sourceRow = new SourceRow(row, client, t, false);

		await sourceRow.test();

		expect(client.preview).toHaveBeenCalledWith(expect.objectContaining({ post_type: 'event', source_typesense_collection: 'Event' }));
		expect(row.querySelector('.mun-ec-status')?.textContent).toBe('4 objects');
		expect(row.querySelector('.mun-ec-samples__name')?.textContent).toBe('Concert');
	});

	it('shows errors returned by the endpoint as text', async () => {
		const row = mountRow();
		const sourceRow = new SourceRow(row, clientReturning({ ok: false, message: '<b>401</b>', errors: ['Enter a port.'] }), t, false);

		await sourceRow.test();

		expect(row.querySelector('.mun-ec-result__error strong')?.textContent).toBe('<b>401</b>');
		expect(row.querySelector('.mun-ec-result__error li')?.textContent).toBe('Enter a port.');
		expect(row.querySelector('.mun-ec-status')?.textContent).toBe('Error');
	});

	it('marks the result as out of date when settings change after a test', async () => {
		const row = mountRow();
		const sourceRow = new SourceRow(row, clientReturning({ ok: true, total: 1, matched: 1, samples: [], query: '' }), t, false);
		await sourceRow.test();

		(row.querySelector('[data-name="source_typesense_collection"] input') as HTMLInputElement).value = 'Other';
		sourceRow.refresh();

		expect(row.querySelector('.mun-ec-status')?.textContent).toBe('Changed since test');
		expect(row.querySelector('.mun-ec-result')?.classList.contains('mun-ec-result--stale')).toBe(true);
	});
});
