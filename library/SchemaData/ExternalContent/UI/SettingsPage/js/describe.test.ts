/**
 * @jest-environment jsdom
 */
import { createTranslate, describeLocation, describeRule, describeSource, formatNumber } from './describe';
import { SourceSettings } from './types';

const t = createTranslate({
	noRules: 'no filter rules',
	oneRule: '1 filter rule',
	manyRules: '%d filter rules',
	relationAll: 'match all',
	relationAny: 'match any',
});

const settings = (overrides: Partial<SourceSettings> = {}): SourceSettings => ({
	post_type: 'event',
	source_type: 'typesense',
	automatic_import_schedule: 'hourly',
	source_json_file_path: '/tmp/events.json',
	source_typesense_protocol: 'https',
	source_typesense_host: 'example.com',
	source_typesense_port: '443',
	source_typesense_collection: 'Event',
	source_typesense_api_key: '',
	rules_relation: 'AND',
	rules: [],
	...overrides,
});

describe('describe', () => {
	it('replaces placeholders in order', () => {
		expect(createTranslate({ x: '%d of %s' })('x', 3, 'ten')).toBe('3 of ten');
	});

	it('falls back to the key when a string is missing', () => {
		expect(t('missing')).toBe('missing');
	});

	it('describes a rule with an operator symbol', () => {
		expect(describeRule({ property_path: 'name', operator: 'NOT_CONTAINS', value: 'cancelled' })).toBe('name ∌ "cancelled"');
	});

	it('describes where a source reads from', () => {
		expect(describeLocation(settings())).toBe('example.com › Event');
		expect(describeLocation(settings({ source_type: 'json' }))).toBe('/tmp/events.json');
	});

	it('summarises the source', () => {
		const labels = { postType: 'Event', sourceType: 'Typesense', schedule: 'Once Hourly' };

		expect(describeSource(settings(), labels, t)).toEqual(['Typesense', 'example.com › Event', 'Once Hourly', 'no filter rules']);
		expect(describeSource(settings({ rules: [{ property_path: 'a', operator: 'EQUALS', value: 'b' }] }), labels, t)[3]).toBe('1 filter rule');
		expect(
			describeSource(settings({ rules: Array(3).fill({ property_path: 'a', operator: 'EQUALS', value: 'b' }) }), labels, t)[3],
		).toBe('3 filter rules (match all)');
	});

	it('formats numbers in the language of the page', () => {
		document.documentElement.lang = 'sv-SE';
		expect(formatNumber(1637)).toBe((1637).toLocaleString('sv-SE'));
		document.documentElement.lang = 'not a locale';
		expect(formatNumber(1637)).toBe((1637).toLocaleString());
	});
});
