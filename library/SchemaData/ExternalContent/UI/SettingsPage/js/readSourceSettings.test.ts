/**
 * @jest-environment jsdom
 */
import { mountRow } from './fixtures';
import { readSourceLabels, readSourceSettings } from './readSourceSettings';

describe('readSourceSettings', () => {
	afterEach(() => (document.body.innerHTML = ''));

	it('reads the fields of the row and its rules, ignoring the clone row', () => {
		const row = mountRow({ rules: [['name', 'CONTAINS', 'concert'], ['eventStatus', 'NOT_EQUALS', 'Cancelled']], relation: 'AND' });

		const settings = readSourceSettings(row);

		expect(settings.post_type).toBe('event');
		expect(settings.source_typesense_host).toBe('example.com');
		expect(settings.rules_relation).toBe('AND');
		expect(settings.rules).toEqual([
			{ property_path: 'name', operator: 'CONTAINS', value: 'concert' },
			{ property_path: 'eventStatus', operator: 'NOT_EQUALS', value: 'Cancelled' },
		]);
	});

	it('skips empty rules', () => {
		const row = mountRow({ rules: [['', 'EQUALS', '']] });

		expect(readSourceSettings(row).rules).toEqual([]);
	});

	it('reads the labels of select fields', () => {
		expect(readSourceLabels(mountRow())).toEqual({ postType: 'Event', sourceType: 'typesense', schedule: 'Once Hourly' });
	});
});
