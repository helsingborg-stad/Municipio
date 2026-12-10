import { SourceLabels, SourceRule, SourceSettings } from './types';

const FIELD_NAMES = [
	'post_type',
	'source_type',
	'automatic_import_schedule',
	'source_json_file_path',
	'source_typesense_protocol',
	'source_typesense_host',
	'source_typesense_port',
	'source_typesense_collection',
	'source_typesense_api_key',
	'rules_relation',
] as const;

type Control = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

/**
 * Find the control of a sub field that belongs directly to this row, not to a nested repeater.
 */
const findControl = (scope: Element, name: string): Control | null => {
	const field = Array.from(scope.querySelectorAll<HTMLElement>(`.acf-field[data-name="${name}"]`)).find(
		(element) => element.parentElement === scope,
	);
	return field?.querySelector<Control>('.acf-input input, .acf-input select, .acf-input textarea') ?? null;
};

const valueOf = (scope: Element, name: string): string => findControl(scope, name)?.value.trim() ?? '';

const selectedLabelOf = (scope: Element, name: string): string => {
	const control = findControl(scope, name);
	if (control instanceof HTMLSelectElement) {
		return control.selectedOptions[0]?.textContent?.trim() ?? '';
	}
	return control?.value.trim() ?? '';
};

/**
 * Get the fields container (td.acf-fields) of a repeater row in block or row layout.
 * Rows in table layout have no container: their fields are the row's own cells.
 */
export const getFieldsContainer = (row: Element): HTMLElement | null =>
	(Array.from(row.children).find((child) => child.classList.contains('acf-fields')) as HTMLElement | undefined) ?? null;

/**
 * Get the element whose direct children are the fields of a repeater row, in any layout.
 */
const getFieldsScope = (row: Element): Element => getFieldsContainer(row) ?? row;

/**
 * Read the rules of the nested rules repeater.
 */
const readRules = (fields: Element): SourceRule[] => {
	const rulesField = Array.from(fields.querySelectorAll('.acf-field[data-name="rules"]')).find(
		(element) => element.parentElement === fields,
	);

	if (!rulesField) {
		return [];
	}

	return Array.from(rulesField.querySelectorAll('.acf-row:not(.acf-clone)'))
		.map(getFieldsScope)
		.map((ruleFields) => ({
			property_path: valueOf(ruleFields, 'property_path'),
			operator: valueOf(ruleFields, 'operator') || 'EQUALS',
			value: valueOf(ruleFields, 'value'),
		}))
		.filter((rule) => rule.property_path !== '' || rule.value !== '');
};

/**
 * Read the current, possibly unsaved, settings of a source row.
 */
export const readSourceSettings = (row: Element): SourceSettings => {
	const fields = getFieldsScope(row);
	const settings = Object.fromEntries(FIELD_NAMES.map((name) => [name, valueOf(fields, name)]));

	return { ...settings, rules: readRules(fields) } as SourceSettings;
};

/**
 * Read the labels of the select fields, as shown to the user.
 */
export const readSourceLabels = (row: Element): SourceLabels => {
	const fields = getFieldsScope(row);

	return {
		postType: selectedLabelOf(fields, 'post_type'),
		sourceType: selectedLabelOf(fields, 'source_type'),
		schedule: selectedLabelOf(fields, 'automatic_import_schedule'),
	};
};
