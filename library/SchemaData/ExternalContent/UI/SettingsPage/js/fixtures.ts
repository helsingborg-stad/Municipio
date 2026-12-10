const field = (name: string, control: string) =>
	`<div class="acf-field" data-name="${name}"><div class="acf-label"></div><div class="acf-input">${control}</div></div>`;

const select = (options: Record<string, string>, selected: string) =>
	`<select>${Object.entries(options)
		.map(([value, label]) => `<option value="${value}"${value === selected ? ' selected' : ''}>${label}</option>`)
		.join('')}</select>`;

const text = (value: string) => `<input type="text" value="${value}">`;

const cell = (name: string, control: string) =>
	`<td class="acf-field" data-name="${name}"><div class="acf-input">${control}</div></td>`;

/**
 * A rule row as rendered by the rules repeater, which uses table layout: each field is a cell.
 */
const ruleRow = (path: string, operator: string, value: string, clone = false) =>
	`<tr class="acf-row${clone ? ' acf-clone' : ''}"><td class="acf-row-handle order"></td>${cell('property_path', text(path))}${cell(
		'operator',
		select({ EQUALS: 'equals', NOT_EQUALS: 'not equals', CONTAINS: 'contains', NOT_CONTAINS: 'not contains' }, operator),
	)}${cell('value', text(value))}<td class="acf-row-handle remove"></td></tr>`;

export interface RowFixture {
	postType?: string;
	sourceType?: string;
	rules?: Array<[string, string, string]>;
	relation?: string;
}

/**
 * A source row as rendered by the ACF repeater, in block layout.
 */
export const sourceRowHtml = ({ postType = 'event', sourceType = 'typesense', rules = [], relation = 'OR' }: RowFixture = {}) =>
	`<tr class="acf-row"><td class="acf-row-handle order"></td><td class="acf-fields">${[
		field('post_type', select({ '': 'Choose', event: 'Event', jobb: 'Jobb' }, postType)),
		field('source_type', select({ json: 'json', typesense: 'typesense' }, sourceType)),
		field('automatic_import_schedule', select({ 0: 'Never', hourly: 'Once Hourly' }, 'hourly')),
		field('source_json_file_path', text('/tmp/events.json')),
		field('source_typesense_protocol', select({ https: 'https' }, 'https')),
		field('source_typesense_host', text('example.com')),
		field('source_typesense_port', text('443')),
		field('source_typesense_collection', text('Event')),
		field('source_typesense_api_key', text('secret')),
		field(
			'rules',
			`<div class="acf-repeater"><table><tbody>${rules.map((rule) => ruleRow(...rule)).join('')}${ruleRow('', 'EQUALS', '', true)}</tbody></table></div>`,
		),
		field('rules_relation', select({ OR: 'any', AND: 'all' }, relation)),
	].join('')}</td></tr>`;

export const mountRow = (fixture: RowFixture = {}): HTMLElement => {
	const table = document.createElement('table');
	table.innerHTML = `<tbody>${sourceRowHtml(fixture)}</tbody>`;
	document.body.append(table);
	return table.querySelector('tr.acf-row') as HTMLElement;
};
